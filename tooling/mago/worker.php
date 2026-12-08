<?php

/**
 * Mago extension worker. Standard output carries the protocol, so PHP messages go to standard error.
 */

declare(strict_types=1);

use Mago\Sdk\Extension;
use Mago\Sdk\Worker;
use ProductReview\Mago\Rules\MaxDocblockWords;
use ProductReview\Mago\Rules\NoArrayFilterMap;
use ProductReview\Mago\Rules\NoChainedCasts;
use ProductReview\Mago\Rules\NoConditionalEmptyArraySpread;
use ProductReview\Mago\Rules\NoImplicitState;
use ProductReview\Mago\Rules\NoInlineComments;
use ProductReview\Mago\Rules\NoVariableComments;

// @mago-expect lint:no-ini-set
ini_set('display_errors', 'stderr');

require dirname(__DIR__, 2) . '/vendor/autoload.php';

(new Worker(new Extension(
    identifier: 'aodihis/product-review-rules',
    name: 'Product Review rules',
    version: '1.0.0',
    linterRules: [
        new MaxDocblockWords(),
        new NoArrayFilterMap(),
        new NoChainedCasts(),
        new NoConditionalEmptyArraySpread(),
        new NoImplicitState(),
        new NoInlineComments(),
        new NoVariableComments(),
    ],
)))->run();
