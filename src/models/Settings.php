<?php

namespace aodihis\productreview\models;

use aodihis\productreview\enums\RatingAlgorithm;
use craft\base\Model;

/**
 * Product Review settings. `maxDaysToReview` and `maxCharactersPerReview` treat 0 as no limit.
 *
 * @property-read int $maxReviewLimit
 * @property-read int $maxRating
 */
class Settings extends Model
{
    /** @mago-expect lint:prorev/no-implicit-state */
    public static int $defaultMaxRating = 5;

    /** @mago-expect lint:prorev/no-implicit-state */
    public static int $defaultMaxReviewLimit = 1;

    public int $maxDaysToReview = 30;

    public int $maxCharactersPerReview = 0;

    public ?string $orderStatusToReview = null;

    public ?string $ratingAlgorithm = null;

    public int $bayesianPriorWeight = 10;

    /**
     * Returns the algorithm to use, resolving the unset and unrecognised cases.
     *
     * Named so it does not shadow the `$ratingAlgorithm` property, which stays a plain string
     * because that is what project config stores.
     */
    public function resolveRatingAlgorithm(): RatingAlgorithm
    {
        return RatingAlgorithm::fromSetting($this->ratingAlgorithm);
    }

    public function getMaxRating(): int
    {
        return Settings::$defaultMaxRating;
    }

    public function getMaxReviewLimit(): int
    {
        return self::$defaultMaxReviewLimit;
    }

    /**
     * Negative values are rejected: a negative window expires reviews at once, and a negative prior
     * weight skews ratings. An empty `ratingAlgorithm` is allowed.
     */
    protected function defineRules(): array
    {
        $rules = parent::defineRules();
        $rules[] = [['maxDaysToReview', 'orderStatusToReview'], 'required'];
        $rules[] = [['maxDaysToReview'], 'number', 'min' => 0];
        $rules[] = [['maxCharactersPerReview'], 'integer', 'min' => 0];
        $rules[] = [
            ['ratingAlgorithm'],
            'in',
            'range' => array_column(RatingAlgorithm::cases(), 'value'),
        ];
        $rules[] = [['bayesianPriorWeight'], 'integer', 'min' => 0];

        return $rules;
    }
}
