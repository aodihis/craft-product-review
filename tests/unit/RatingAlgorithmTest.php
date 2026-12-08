<?php

declare(strict_types=1);

namespace aodihis\productreview\tests\unit;

use aodihis\productreview\enums\RatingAlgorithm;
use aodihis\productreview\models\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RatingAlgorithmTest extends TestCase
{
    /**
     * @return array<string, array{?string, RatingAlgorithm}>
     */
    public static function settingValues(): array
    {
        return [
            'unset' => [null, RatingAlgorithm::Average],
            'empty' => ['', RatingAlgorithm::Average],
            'blank' => ['   ', RatingAlgorithm::Average],
            'typo' => ['bayes', RatingAlgorithm::Average],
            'wrong case' => ['Bayesian', RatingAlgorithm::Average],
            'average' => ['average', RatingAlgorithm::Average],
            'bayesian' => ['bayesian', RatingAlgorithm::Bayesian],
            'padded' => [' bayesian ', RatingAlgorithm::Bayesian],
        ];
    }

    #[DataProvider('settingValues')]
    public function testResolvesSettingValue(?string $value, RatingAlgorithm $expected): void
    {
        $settings = new Settings();
        $settings->ratingAlgorithm = $value;

        self::assertSame($expected, $settings->resolveRatingAlgorithm());
    }

    public function testDefaultsDoNotChangeAnExistingSite(): void
    {
        $settings = new Settings();

        self::assertSame(RatingAlgorithm::Average, $settings->resolveRatingAlgorithm());
        self::assertSame(10, $settings->bayesianPriorWeight);
        self::assertSame(0, $settings->maxCharactersPerReview);
        self::assertSame(30, $settings->maxDaysToReview);
    }
}
