<?php

/**
 * Exercises the review flow inside a real Craft site, then rolls the database back.
 *
 * Run from a development site with Commerce and this plugin installed:
 * `php path/to/product-review/tests/integration/run.php`
 */

declare(strict_types=1);

use aodihis\productreview\Plugin;
use craft\commerce\elements\Order;
use craft\commerce\elements\Product;
use craft\commerce\elements\Variant;
use craft\commerce\models\OrderStatus;
use craft\commerce\models\ProductType;
use craft\commerce\models\ProductTypeSite;
use craft\commerce\Plugin as Commerce;
use craft\elements\User;
use craft\enums\CmsEdition;

$root = $argv[1] ?? getcwd();

require $root . '/bootstrap.php';
require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/console.php';

if (Craft::$app->env !== 'dev') {
    fwrite(STDERR, "Refusing to run outside a dev environment.\n");
    exit(2);
}

$failures = 0;

// @mago-expect lint:no-boolean-flag-parameter
$check = static function(string $label, bool $passed) use (&$failures): void {
    $failures += $passed ? 0 : 1;
    echo ($passed ? 'PASS ' : 'FAIL ') . $label . "\n";
};

$save = static function($element): void {
    if (!Craft::$app->getElements()->saveElement($element)) {
        throw new RuntimeException($element::class . ': ' . json_encode($element->getErrors()));
    }
};

$transaction = Craft::$app->getDb()->beginTransaction();
$plugin = Plugin::getInstance();
$reviews = $plugin->getReviews();
$settings = $plugin->getSettings();

try {
    Craft::$app->setEdition(CmsEdition::Pro);
    $commerce = Commerce::getInstance();
    $suffix = 'prorevtest' . bin2hex(random_bytes(3));

    $status = new OrderStatus([
        'name' => $suffix,
        'handle' => $suffix,
        'color' => 'green',
        'storeId' => $commerce->getStores()->getPrimaryStore()->id,
    ]);
    $check('order status saved', $commerce->getOrderStatuses()->saveOrderStatus($status, []));

    $type = new ProductType([
        'name' => $suffix,
        'handle' => $suffix,
        'variantTitleFormat' => '{sku}',
        'hasVariantTitleField' => false,
    ]);
    $site = Craft::$app->getSites()->getPrimarySite()->id;
    $type->setSiteSettings([$site => new ProductTypeSite(['siteId' => $site, 'hasUrls' => false])]);
    $check('product type saved', $commerce->getProductTypes()->saveProductType($type));

    $settings->orderStatusToReview = $suffix;
    $settings->maxDaysToReview = 30;
    $settings->maxCharactersPerReview = 0;

    $customer = new User(['username' => $suffix, 'email' => "{$suffix}@example.test", 'active' => true]);
    $save($customer);

    $products = [];
    $variants = [];

    foreach (['reviewed' => 2, 'unreviewed' => 1] as $name => $variantCount) {
        $product = new Product(['typeId' => $type->id, 'title' => "{$name} {$suffix}", 'enabled' => true]);
        $save($product);

        for ($i = 0; $i < $variantCount; $i++) {
            $variant = new Variant(['sku' => "{$name}-{$i}-{$suffix}", 'basePrice' => 10, 'inventoryTracked' => false]);
            $variant->setPrimaryOwner($product);
            $variant->setOwner($product);
            $save($variant);
            $variants[$name][] = $variant;
        }

        $products[$name] = $product;
    }

    $order = new Order(['number' => $commerce->getCarts()->generateCartNumber()]);
    $order->setCustomer($customer);
    $save($order);
    $items = [];

    foreach ($variants['reviewed'] as $variant) {
        $items[] = $commerce->getLineItems()->create($order, ['purchasableId' => $variant->id, 'qty' => 1]);
    }

    $order->setLineItems($items);
    $save($order);
    $order->markAsComplete();

    $slots = static fn(): array => $reviews->getReviews(['orderId' => $order->id, 'status' => null]);
    $check('no review before the order reaches the status', count($slots()) === 0);

    $order->orderStatusId = $status->id;
    $save($order);
    $check('one review for two variants of a product', count($slots()) === 1);

    $reviews->createReviewForOrder($order);
    $check('processing the order again adds nothing', count($slots()) === 1);

    $review = $slots()[0];
    $check('new review is pending', $review->getStatus() === 'pending');
    $review->updateCount = 1;
    $review->rating = 4;
    $review->comment = 'Good <b>one</b> <script>alert(1)</script>';
    $check('review saves', $reviews->saveReview($review));

    $stored = $reviews->getReviewById($review->id);
    $check('submitted review is live', $stored?->getStatus() === 'live');
    $check('script is removed from the comment', !str_contains((string)$stored?->comment, '<script'));

    $find = static fn(Product $product): Product => Product::find()->id($product->id)->status(null)->one();

    foreach (['average' => 4.0, 'bayesian' => null] as $algorithm => $expected) {
        $settings->ratingAlgorithm = $algorithm;
        $reviews->invalidateCatalogueAverageRating();
        $rating = $find($products['reviewed'])->averageRating;

        if ($expected === null) {
            $mean = $reviews->getCatalogueAverageRating();
            $expected = round((4 + ($settings->bayesianPriorWeight * $mean)) / (1 + $settings->bayesianPriorWeight), 2);
        }

        $check("{$algorithm}: rating matches", abs($rating - $expected) < 0.006);
        $check("{$algorithm}: unreviewed product is 0", $find($products['unreviewed'])->averageRating === 0.0);

        $sorted = Product::find()->typeId($type->id)->status(null)->orderBy('averageRating DESC')->ids();
        $check("{$algorithm}: reviewed product sorts first", (int)$sorted[0] === $products['reviewed']->id);
    }

    $settings->maxCharactersPerReview = 5;
    $fresh = $reviews->getReviewById($review->id);
    $fresh->comment = 'far too long';
    $check('comment over the limit fails validation', !$fresh->validate());
} finally {
    $transaction->rollBack();
    $reviews->invalidateCatalogueAverageRating();
}

echo $failures === 0 ? "All integration checks passed.\n" : "{$failures} check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
