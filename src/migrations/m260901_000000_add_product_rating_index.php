<?php

namespace aodihis\productreview\migrations;

use aodihis\productreview\db\Table;
use craft\db\Migration;

/**
 * Adds a covering index for the average-rating aggregate that every product query joins.
 *
 * @author aodihis
 * @since 5.3
 * @mago-expect lint:class-name
 */
class m260901_000000_add_product_rating_index extends Migration
{
    /**
     * @inheritdoc
     */
    public function safeUp(): bool
    {
        $this->createIndexIfMissing(Table::PRODUCT_REVIEW_REVIEWS, ['productId', 'rating']);

        return true;
    }

    /**
     * @inheritdoc
     */
    public function safeDown(): bool
    {
        $this->dropIndexIfExists(Table::PRODUCT_REVIEW_REVIEWS, ['productId', 'rating']);

        return true;
    }
}
