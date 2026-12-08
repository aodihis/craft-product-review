<?php

namespace aodihis\productreview\services;

use aodihis\productreview\db\Table;
use aodihis\productreview\models\Review as ModelsReview;
use aodihis\productreview\Plugin;
use aodihis\productreview\records\Review;
use aodihis\productreview\records\ReviewVariant;
use Craft;
use craft\base\Component;
use craft\commerce\elements\Order;
use craft\commerce\elements\Variant;
use craft\db\Query;
use craft\helpers\DateTimeHelper;
use craft\helpers\Db;
use craft\helpers\HtmlPurifier;
use DateTime;
use Exception;
use RuntimeException;
use yii\base\InvalidArgumentException;
use yii\base\InvalidConfigException;

class Reviews extends Component
{
    public const CATALOGUE_AVERAGE_CACHE_DURATION = 3600;

    private const CATALOGUE_AVERAGE_CACHE_KEY = 'product-review:catalogue-average-rating';

    /**
     *  possible criteria param = [
     *          'status' => 'live' | 'pending' | 'expired' | null (default live;
     *                      null applies no filter, anything else throws)
     *          'id' => 'ID'
     *          'productId' => 'ID'
     *          'reviewerId' => 'ID'
     *          'rating' => int 1 to 5 ]
     * @param array $criteria
     * @param string $sort
     * @param int|null $limit
     * @param int $offset
     * @return array
     * @throws InvalidConfigException
     * @throws InvalidArgumentException if the status criterion is not recognised
     */
    public function getReviews(
        array $criteria = [],
        string $sort = 'dateCreated DESC',
        int $limit = null,
        int $offset = 0,
    ): array {
        $query = $this->_buildReviewQuery($criteria, $sort, $limit, $offset);

        return $this->_buildReviewModels($query->all());
    }

    /**
     * @throws InvalidConfigException
     */
    public function getReviewById(int $id, ?string $status = ModelsReview::STATUS_LIVE): ?ModelsReview
    {
        $criteria = ['id' => $id, 'status' => $status];
        $query = $this->_buildReviewQuery($criteria);
        $record = $query->one();
        if (!$record) {
            return null;
        }

        return $this->_buildReviewModels([$record])[0];
    }

    public function getTotalReviews(array $criteria): int
    {
        $query = $this->_buildReviewQuery($criteria);

        return $query->count();
    }

    /**
     * Returns submitted reviews only, leaving out the empty ones created for each purchase.
     *
     * @returns ModelsReview[]
     * @throws InvalidConfigException
     */
    public function getProductReviews(int $productId, int $rating = null, string $sort = 'dateCreated DESC'): array
    {
        $criteria = [
            'status' => ModelsReview::STATUS_LIVE,
            'productId' => $productId,
        ];
        if ($rating) {
            $criteria['rating'] = $rating;
        }

        return $this->getReviews($criteria, $sort);
    }

    public function getRatingCountInList(int $productId): array
    {
        $query = (new Query())
            ->select([
                'COUNT(id) as total',
                'rating',
            ])
            ->from([Table::PRODUCT_REVIEW_REVIEWS . ' reviews'])
            ->where(['productId' => $productId])
            ->andWhere(['not', ['rating' => null]])
            ->orderBy('reviews.rating DESC')
            ->groupBy(['reviews.rating']);

        $this->_applyStatusCondition($query, ModelsReview::STATUS_LIVE);

        $reviewCount = $query->all();

        return array_map(static fn($rows) => [
            'total' => $rows['total'],
            'rating' => $rows['rating'],
        ], $reviewCount);
    }

    /**
     * @returns ModelsReview[]
     * @throws InvalidConfigException
     */
    public function getReviewHistoryForUser(int $reviewerId, string $sort = 'dateCreated DESC'): array
    {
        $criteria = ['status' => ModelsReview::STATUS_LIVE, 'reviewerId' => $reviewerId];

        return $this->getReviews($criteria, $sort);
    }

    /**
     * @return ModelsReview[]
     * @throws InvalidConfigException
     */
    public function getItemToReviewForUser(int $userId): array
    {
        return $this->getReviews([
            'status' => ModelsReview::STATUS_PENDING,
            'reviewerId' => $userId,
        ]);
    }

    /**
     * Validates before sanitizing, so the length limit counts what the reviewer typed. The cached
     * catalogue average is cleared after the commit, and only when the rating changed.
     *
     * @throws \yii\db\Exception
     * @throws Exception
     */
    public function saveReview(ModelsReview $model, $runValidation = true): bool
    {
        $isNew = !$model->id;

        $record = $isNew ? new Review() : Review::findOne($model->id);

        if (!$record) {
            throw new RuntimeException(Craft::t('product-review', 'No review exists with the ID “{id}”', [
                'id' => $model->id,
            ]));
        }

        if ($runValidation && !$model->validate()) {
            Craft::info('Review not saved due to validation error.', __METHOD__);

            return false;
        }

        $model->comment = $this->sanitizeComment($model->comment);

        $ratingChanged = $record->rating !== $model->rating;

        $fields = [
            'productId',
            'orderId',
            'reviewerId',
            'updateCount',
            'rating',
            'comment',
        ];
        foreach ($fields as $field) {
            $record->$field = $model->$field;
        }

        $db = Craft::$app->getDb();
        $transaction = $db->beginTransaction();

        try {
            $record->save(false);
            $model->id = $record->id;
            $model->dateCreated = DateTimeHelper::toDateTime($record->dateCreated);
            $model->dateUpdated = DateTimeHelper::toDateTime($record->dateUpdated);

            if ($isNew) {
                foreach ($model->variantIds as $variantId) {
                    $reviewVariant = new ReviewVariant();
                    $reviewVariant->reviewId = $model->id;
                    $reviewVariant->variantId = $variantId;
                    $reviewVariant->save(false);
                }
            }

            $transaction->commit();
        } catch (Exception $e) {
            $transaction->rollBack();
            throw $e;
        }

        if ($ratingChanged) {
            $this->invalidateCatalogueAverageRating();
        }

        return true;
    }

    /**
     * Returns the mean rating across all submitted reviews, or `0.0` if there are none.
     *
     * Cached for {@see CATALOGUE_AVERAGE_CACHE_DURATION} seconds, because the Bayesian algorithm
     * reads it on every product query. Changes made outside this service wait for the cache to expire.
     */
    public function getCatalogueAverageRating(): float
    {
        $average = Craft::$app
            ->getCache()
            ->getOrSet(
                self::CATALOGUE_AVERAGE_CACHE_KEY,
                static function() {
                    $value = (new Query())
                        ->from([Table::PRODUCT_REVIEW_REVIEWS])
                        ->where(['not', ['rating' => null]])
                        ->average('rating');

                    return (float)($value ?? 0);
                },
                self::CATALOGUE_AVERAGE_CACHE_DURATION,
            );

        return (float)$average;
    }

    /**
     * Clears the cached catalogue average, so the next product query recomputes it.
     */
    public function invalidateCatalogueAverageRating(): void
    {
        Craft::$app->getCache()->delete(self::CATALOGUE_AVERAGE_CACHE_KEY);
    }

    /**
     * Strips anything executable out of a reviewer-supplied comment.
     *
     * Uses the same HTML Purifier configuration as Twig's `|purify` filter, so sanitizing on save
     * and sanitizing on output agree, and running both is harmless.
     */
    public function sanitizeComment(?string $comment): ?string
    {
        if ($comment === null || trim($comment) === '') {
            return $comment;
        }

        return HtmlPurifier::process($comment);
    }

    public function isOrderAlreadyReviewed(int $orderId): bool
    {
        $totalCount = Review::find()->where(['orderId' => $orderId])->count();

        return $totalCount > 0;
    }

    /**
     * Creates one review per product, covering all its variants in the order. Guest orders are
     * included, and orders without a customer or already reviewed are skipped.
     *
     * @throws \yii\db\Exception
     * @throws InvalidConfigException
     */
    public function createReviewForOrder(Order $order): void
    {
        $customer = $order->getCustomer();
        if (!$customer) {
            return;
        }

        if ($this->isOrderAlreadyReviewed($order->id)) {
            return;
        }

        $variantIdsByProduct = [];

        foreach ($order->getLineItems() as $lineItem) {
            $purchasable = $lineItem->getPurchasable();

            if (!$purchasable instanceof Variant) {
                continue;
            }

            $variantIdsByProduct[$purchasable->getOwnerId()][] = $lineItem->purchasableId;
        }

        foreach ($variantIdsByProduct as $productId => $variantIds) {
            $review = new ModelsReview();
            $review->productId = $productId;
            $review->orderId = $order->id;
            $review->reviewerId = $customer->id;
            $review->updateCount = 0;
            $review->variantIds = array_values(array_unique($variantIds));

            $this->saveReview($review, false);
        }
    }

    private function _buildQuery(): Query
    {
        return (new Query())
            ->select(['reviews.*'])
            ->orderBy('reviews.id')
            ->from([Table::PRODUCT_REVIEW_REVIEWS . ' reviews']);
    }

    /**
     * Builds review models from raw rows, resolving every row's variant IDs in one query.
     *
     * @param array[] $records
     * @return ModelsReview[]
     * @throws InvalidConfigException
     */
    private function _buildReviewModels(array $records): array
    {
        $variantIds = $this->_variantIdsByReviewId(array_column($records, 'id'));

        return array_map(fn(array $record): ModelsReview => $this->_buildReviewModel(
            $record,
            $variantIds[(int)$record['id']] ?? [],
        ), $records);
    }

    /**
     * Returns variant IDs for the given reviews, indexed by review ID.
     *
     * @param int[]|string[] $reviewIds
     * @return array<int, int[]>
     */
    private function _variantIdsByReviewId(array $reviewIds): array
    {
        if (!$reviewIds) {
            return [];
        }

        $rows = (new Query())
            ->select(['reviewId', 'variantId'])
            ->from([Table::PRODUCT_REVIEW_VARIANTS])
            ->where(['reviewId' => $reviewIds])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        $variantIds = [];
        foreach ($rows as $row) {
            $variantIds[(int)$row['reviewId']][] = (int)$row['variantId'];
        }

        return $variantIds;
    }

    /**
     * @param int[] $variantIds
     * @throws InvalidConfigException
     */
    private function _buildReviewModel(array $record, array $variantIds): ModelsReview
    {
        $record['variantIds'] = $variantIds;

        return Craft::createObject(ModelsReview::class, ['config' => ['attributes' => $record]]);
    }

    /**
     * Narrows a review query by status. `null` applies no filter. Status is derived, not a column,
     * so unknown values are rejected.
     *
     * @throws InvalidArgumentException if $status is not a recognised status
     */
    private function _applyStatusCondition(Query $query, ?string $status): void
    {
        if ($status === null) {
            return;
        }

        $maxDaysToReview = Plugin::getInstance()->getSettings()->maxDaysToReview;

        switch ($status) {
            case ModelsReview::STATUS_LIVE:
                $query->andWhere(['>', 'updateCount', 0]);
                break;

            case ModelsReview::STATUS_PENDING:
                $query->andWhere(['updateCount' => 0]);
                if ($maxDaysToReview) {
                    $query->andWhere(['>', 'reviews.dateCreated', $this->_reviewWindowCutoff($maxDaysToReview)]);
                }

                break;

            case ModelsReview::STATUS_EXPIRED:
                $query->andWhere(['updateCount' => 0]);
                $query->andWhere(
                    $maxDaysToReview
                        ? ['<=', 'reviews.dateCreated', $this->_reviewWindowCutoff($maxDaysToReview)]
                        : '1=0',
                );
                break;

            default:
                throw new InvalidArgumentException("Invalid review status: \"{$status}\"");
        }
    }

    /**
     * Returns the oldest creation date still inside the review window. Computed in PHP to stay
     * portable, and because Craft stores dates in UTC while the database clock may not.
     */
    private function _reviewWindowCutoff(int $maxDaysToReview): string
    {
        return Db::prepareDateForDb((new DateTime('now'))->modify("- {$maxDaysToReview} day"));
    }

    /**
     * Every sort ends on the ID: reviews from one order share a timestamp, so paging would
     * otherwise repeat or skip rows.
     */
    private function _buildReviewQuery(array $criteria, string $sort = null, int $limit = null, int $offset = 0): Query
    {
        $query = $this->_buildQuery();

        foreach ($criteria as $key => $value) {
            if ($key === 'status') {
                $this->_applyStatusCondition($query, $value);
                continue;
            }

            if ($key === 'id') {
                $key = 'reviews.id';
            }

            $query->andWhere([$key => $value]);
        }

        if ($limit) {
            $query->limit($limit);
        }

        if ($offset) {
            $query->offset($offset);
        }

        if ($sort) {
            $query->orderBy($sort);
            $query->addOrderBy('reviews.id DESC');
        }

        return $query;
    }
}
