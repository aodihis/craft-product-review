<?php

namespace aodihis\productreview\controllers;

use aodihis\productreview\fieldlayoutelements\BaseReviewsUiElement;
use aodihis\productreview\models\Review;
use aodihis\productreview\Plugin;
use Craft;
use craft\helpers\AdminTable;
use craft\web\Controller;
use Throwable;
use yii\base\InvalidConfigException;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

class ReviewCpController extends Controller
{
    /**
     * Every action reads review data, so all of them need the view permission.
     *
     * @throws ForbiddenHttpException
     */
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        $this->requirePermission(Plugin::PERMISSION_VIEW_REVIEWS);

        return true;
    }

    public function actionIndex(): Response
    {
        $maxRating = Plugin::getInstance()->getSettings()->getMaxRating();

        return $this->renderTemplate('product-review/index', compact('maxRating'));
    }

    /**
     * @throws InvalidConfigException
     */
    public function actionView(int $id): Response
    {
        $review = Plugin::getInstance()->getReviews()->getReviewById($id);

        return $this->renderTemplate('product-review/_view', compact('review'));
    }

    /**
     * Returns one page of review cards as markup. The client names a panel and an element ID only,
     * never query criteria. The total is recounted, and a page past the end returns the last one.
     *
     * @throws BadRequestHttpException if the request is not for JSON, or names no known source
     * @throws Throwable if the cards cannot be rendered
     */
    public function actionGetElementReviews(): Response
    {
        $this->requireAcceptsJson();

        $source = (string)$this->request->getRequiredParam('source');
        $elementId = (int)$this->request->getRequiredParam('elementId');
        $page = max(1, (int)$this->request->getParam('page', 1));

        $uiElement = BaseReviewsUiElement::fromSourceKey($source);

        if ($uiElement === null) {
            throw new BadRequestHttpException("Unknown review source: {$source}");
        }

        $total = $uiElement->totalReviews($elementId);
        $totalPages = (int)ceil($total / BaseReviewsUiElement::PAGE_SIZE);

        $page = $totalPages > 0 ? min($page, $totalPages) : 1;

        return $this->asJson([
            'html' => $total > 0 ? $uiElement->cardsHtml($elementId, $page) : '',
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    /**
     * Products and reviewers can be null when soft-deleted. Comments are stripped of tags because
     * the table truncates and uses `innerHTML`. Guests are named by email.
     *
     * @throws InvalidConfigException
     * @throws BadRequestHttpException
     */
    public function actionGetTableData(): Response
    {
        $this->requireAcceptsJson();

        $limit = 10;
        $currentPage = $this->request->getParam('page', 1);
        $offset = ($currentPage - 1) * $limit;

        $filterProductId = (int)$this->request->getParam('productId') ?: null;
        $filterReviewerId = (int)$this->request->getParam('reviewerId') ?: null;
        $filterRating = $this->request->getParam('rating') ?: null;
        $criteria = ['status' => 'live'];
        if ($filterProductId) {
            $criteria['productId'] = $filterProductId;
        }

        if ($filterReviewerId) {
            $criteria['reviewerId'] = $filterReviewerId;
        }

        if ($filterRating) {
            $criteria['rating'] = $filterRating;
        }

        /** @var Review[] $reviews */
        $reviews = Plugin::getInstance()->getReviews()->getReviews($criteria, 'dateCreated DESC', 10, $offset);
        $total = Plugin::getInstance()->getReviews()->getTotalReviews($criteria);

        $rows = [];
        foreach ($reviews as $review) {
            $product = $review->getProduct();
            $reviewer = $review->getReviewer();

            $rows[] = [
                'id' => $review->id,
                'product' => [
                    'title' => $product?->title ?: Craft::t('product-review', 'Removed product'),
                    'cpEditUrl' => $product?->getCpEditUrl() ?: '',
                ],
                'rating' => $review->rating,
                'comment' => strip_tags((string)$review->comment) ?: Craft::t('product-review', 'No feedback'),
                'reviewer' => [
                    'name' => $reviewer
                        ? ($reviewer->fullName ?: ($reviewer->username ?: $reviewer->email))
                        : Craft::t('product-review', 'Deleted user'),
                    'cpEditUrl' => $reviewer?->getCpEditUrl() ?: '',
                ],
                'url' => $review->getCpViewUrl(),
            ];
        }

        return $this->asJson([
            'pagination' => AdminTable::paginationLinks($currentPage, $total, $limit),
            'data' => $rows,
        ]);
    }
}
