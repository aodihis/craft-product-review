<?php

/**
 * Product Review translations.
 *
 * The file name must match the translation category used by Craft::t() and |t() — the plugin
 * handle, `product-review`. Every string the plugin can display is listed here so other locales
 * can copy this file and translate the values.
 *
 * @author aodihis
 */

return [
    // Control panel
    'Product Review' => 'Product Review',
    'View product reviews' => 'View product reviews',
    'Rating' => 'Rating',
    'Removed product' => 'Removed product',
    'Deleted user' => 'Deleted user',
    'No feedback' => 'No feedback',
    'No rating' => 'No rating',
    'Reviewer' => 'Reviewer',
    'Product' => 'Product',
    'Comment' => 'Comment',
    'Status' => 'Status',
    'Date' => 'Date',
    'Actions' => 'Actions',
    'Any' => 'Any',
    'Choose a customer' => 'Choose a customer',
    'Choose a product' => 'Choose a product',
    'Pending' => 'Pending',
    'Live' => 'Live',
    'Expired' => 'Expired',

    // Field layout review panels
    'Product Reviews' => 'Product Reviews',
    'Order Reviews' => 'Order Reviews',
    'Customer Reviews' => 'Customer Reviews',
    'No one has reviewed this product yet.' => 'No one has reviewed this product yet.',
    'This order has not asked for any reviews.' => 'This order has not asked for any reviews.',
    'This customer has not been asked for any reviews.' => 'This customer has not been asked for any reviews.',
    'Show more' => 'Show more',
    'Show less' => 'Show less',
    'Previous' => 'Previous',
    'Next' => 'Next',
    'Page {page} of {totalPages}' => 'Page {page} of {totalPages}',
    'Couldn’t load reviews.' => 'Couldn’t load reviews.',

    // Settings
    'Order Status to review' => 'Order Status to review',
    'Purchased products can be reviewed once the order reaches the following status.' => 'Purchased products can be reviewed once the order reaches the following status.',
    'Maximum days to review (put 0 if you want infinite.)' => 'Maximum days to review (put 0 if you want infinite.)',
    'Maximum days for customer to allow review the product after the order status changed to desired one.' => 'Maximum days for customer to allow review the product after the order status changed to desired one.',
    'Maximum characters per review' => 'Maximum characters per review',
    'Maximum characters a customer can write in a review comment, counted as they type it. Put 0 for no limit.' => 'Maximum characters a customer can write in a review comment, counted as they type it. Put 0 for no limit.',
    'Rating algorithm' => 'Rating algorithm',
    'How the average rating for a product is worked out from its reviews.' => 'How the average rating for a product is worked out from its reviews.',
    'Average' => 'Average',
    'Bayesian average' => 'Bayesian average',
    'Bayesian prior weight' => 'Bayesian prior weight',
    'Only used by the Bayesian average. How many reviews a product needs before its own rating outweighs the site-wide average. Put 0 to turn the adjustment off.' => 'Only used by the Bayesian average. How many reviews a product needs before its own rating outweighs the site-wide average. Put 0 to turn the adjustment off.',

    // Saving a review
    'Review saved.' => 'Review saved.',
    'Unable to save review.' => 'Unable to save review.',
    'You are not permitted to update this review.' => 'You are not permitted to update this review.',
    'This item can no longer be reviewed.' => 'This item can no longer be reviewed.',
    'This review has already been edited the maximum number of times.' => 'This review has already been edited the maximum number of times.',
    'Unable to find a review with the ID “{id}”' => 'Unable to find a review with the ID “{id}”',
    'No review exists with the ID “{id}”' => 'No review exists with the ID “{id}”',
];
