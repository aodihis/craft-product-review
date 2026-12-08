<?php

namespace aodihis\productreview\behaviors;

use aodihis\productreview\db\Table;
use aodihis\productreview\enums\RatingAlgorithm;
use aodihis\productreview\Plugin;
use craft\commerce\elements\db\ProductQuery;
use craft\db\Query;
use craft\elements\db\ElementQuery;
use yii\base\Behavior;
use yii\db\Expression;

class ProductQueryBehavior extends Behavior
{
    public function events(): array
    {
        return [
            ElementQuery::EVENT_AFTER_PREPARE => 'afterPrepare',
        ];
    }

    /**
     * `COALESCE` scores unrated products 0, since PostgreSQL would sort their NULL first.
     */
    public function afterPrepare(): void
    {
        /** @var ProductQuery $productQuery */
        $productQuery = $this->owner;

        $reviewAverageQuery = (new Query())->select([
            'averageRating' => new Expression($this->averageRatingExpression()),
            'productId' => 'productId',
        ])->from([Table::PRODUCT_REVIEW_REVIEWS . ' reviews'])->groupBy(['reviews.productId']);

        $productQuery->subQuery->leftJoin([
            'reviews' => $reviewAverageQuery,
        ], '[[reviews.productId]] = [[commerce_products.id]]');
        $productQuery->subQuery->addSelect([
            'averageRating' => new Expression('COALESCE([[reviews.averageRating]], 0)'),
        ]);
        $productQuery->query->addSelect('subquery.averageRating as averageRating');
    }

    /**
     * Builds the aggregate that produces `averageRating`, for whichever algorithm the site has
     * configured.
     */
    private function averageRatingExpression(): string
    {
        $settings = Plugin::getInstance()->getSettings();

        return match ($settings->resolveRatingAlgorithm()) {
            RatingAlgorithm::Bayesian => $this->bayesianExpression($settings->bayesianPriorWeight),
            RatingAlgorithm::Average => 'Coalesce(CAST(AVG(rating) as decimal(10,2)),0)',
        };
    }

    /**
     * Builds `(sum + m * C) / (count + m)`, with `C` the cached catalogue average. Unrated products
     * score 0. The plugin's own numbers are interpolated, avoiding parameters bound through a
     * joined subquery. `SUM` is cast for exact division, and `%F` ignores locale.
     */
    private function bayesianExpression(int $priorWeight): string
    {
        $priorWeight = max(0, $priorWeight);
        $catalogueAverage = Plugin::getInstance()->getReviews()->getCatalogueAverageRating();

        return sprintf(
            'CASE WHEN COUNT(reviews.rating) = 0 THEN 0 ELSE CAST((CAST(SUM(reviews.rating) as decimal(20,4)) + (%1$d * %2$s)) / (COUNT(reviews.rating) + %1$d) as decimal(10,2)) END',
            $priorWeight,
            sprintf('%.4F', $catalogueAverage),
        );
    }
}
