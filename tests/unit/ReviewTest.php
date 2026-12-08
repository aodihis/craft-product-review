<?php

declare(strict_types=1);

namespace aodihis\productreview\tests\unit;

use aodihis\productreview\models\Review;
use aodihis\productreview\models\Settings;
use aodihis\productreview\Plugin;
use DateTime;
use PHPUnit\Framework\TestCase;
use Yii;

/**
 * Covers the derived status of a review, with the plugin settings stubbed.
 */
final class ReviewTest extends TestCase
{
    private Settings $settings;

    protected function setUp(): void
    {
        $this->settings = new Settings();

        $plugin = $this->createStub(Plugin::class);
        $plugin->method('getSettings')->willReturn($this->settings);
        Yii::$app = new class() {
            /** @var array<class-string, object> */
            public array $loadedModules = [];
        };
        Yii::$app->loadedModules[Plugin::class] = $plugin;
    }

    protected function tearDown(): void
    {
        Yii::$app = null;
    }

    public function testNewReviewIsPending(): void
    {
        $review = $this->review(daysOld: 0, updateCount: 0);

        self::assertSame('pending', $review->getStatus());
        self::assertFalse($review->getHasReachedEditLimit());
    }

    public function testUnsubmittedReviewExpiresAfterTheWindow(): void
    {
        self::assertSame('pending', $this->review(daysOld: 29, updateCount: 0)->getStatus());
        self::assertSame('expired', $this->review(daysOld: 31, updateCount: 0)->getStatus());
    }

    public function testZeroDaysMeansTheWindowNeverCloses(): void
    {
        $this->settings->maxDaysToReview = 0;

        self::assertSame('pending', $this->review(daysOld: 1000, updateCount: 0)->getStatus());
    }

    public function testSubmittedReviewIsLiveAndLocked(): void
    {
        $review = $this->review(daysOld: 100, updateCount: 1);

        self::assertSame('live', $review->getStatus());
        self::assertTrue($review->getHasReachedEditLimit());
    }

    public function testReadingTheStatusDoesNotMoveTheCreationDate(): void
    {
        $review = $this->review(daysOld: 5, updateCount: 0);
        $before = $review->dateCreated?->format(DateTime::ATOM);

        $review->getStatus();
        $review->getStatus();

        self::assertSame($before, $review->dateCreated?->format(DateTime::ATOM));
    }

    private function review(int $daysOld, int $updateCount): Review
    {
        $review = new Review();
        $review->updateCount = $updateCount;
        $review->dateCreated = new DateTime("-{$daysOld} days");

        return $review;
    }
}
