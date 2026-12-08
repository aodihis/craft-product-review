<?php

namespace aodihis\productreview\fieldlayoutelements;

use aodihis\productreview\Plugin;
use Craft;
use craft\base\ElementInterface;
use craft\fieldlayoutelements\BaseUiElement;
use craft\helpers\Html;
use craft\web\View;
use Throwable;

/**
 * A read-only, paged review list for a field layout. A UI element, not a field, because there is
 * nothing to fill in or store. `SOURCES` is the allow-list for the paging endpoint.
 */
abstract class BaseReviewsUiElement extends BaseUiElement
{
    public const PAGE_SIZE = 10;

    public const COMMENT_MAX_LENGTH = 300;

    /** @var array<string, class-string<self>> */
    public const SOURCES = [
        'product' => ProductReviews::class,
        'order' => OrderReviews::class,
        'user' => UserReviews::class,
    ];

    /**
     * Returns the UI element for a source key, or null if the key is not one of self::SOURCES.
     */
    public static function fromSourceKey(string $key): ?self
    {
        $class = self::SOURCES[$key] ?? null;

        return $class !== null ? new $class() : null;
    }

    /**
     * The element class this UI element belongs to.
     *
     * @return class-string<ElementInterface>
     */
    abstract public static function elementType(): string;

    /**
     * The key identifying this UI element in self::SOURCES.
     */
    abstract public static function sourceKey(): string;

    /**
     * Returns the criteria that selects the reviews for the given element ID.
     *
     * Takes an ID so paging builds the same criteria as the first render, even when the element
     * being edited is a provisional draft.
     *
     * @return array in the shape accepted by services\Reviews::getReviews()
     */
    abstract protected function criteria(int $elementId): array;

    /**
     * Returns the parts of a review to render, from: product, reviewer, rating, comment, status,
     * date.
     *
     * @return string[]
     */
    abstract protected function columns(): array;

    /**
     * Returns the message shown when the element has no reviews.
     */
    abstract protected function emptyMessage(): string;

    /**
     * @inheritdoc
     *
     * Listing the same reviews twice in one layout says nothing the first list did not.
     */
    public function isMultiInstance(): bool
    {
        return false;
    }

    /**
     * @inheritdoc
     */
    public function hasCustomWidth(): bool
    {
        return true;
    }

    /**
     * @inheritdoc
     */
    protected function selectorIcon(): ?string
    {
        return 'comment-lines';
    }

    /**
     * Returns how many reviews the panel for the given element ID has to page through.
     */
    public function totalReviews(int $elementId): int
    {
        return Plugin::getInstance()->getReviews()->getTotalReviews($this->criteria($elementId));
    }

    /**
     * Renders one page of review cards.
     *
     * Public because the paging endpoint returns this markup directly, so the cards keep a single
     * definition rather than being rebuilt in JavaScript from JSON.
     *
     * @param int $page 1-based
     * @throws Throwable if the template cannot be rendered
     */
    public function cardsHtml(int $elementId, int $page): string
    {
        $reviews = Plugin::getInstance()
            ->getReviews()
            ->getReviews(
                $this->criteria($elementId),
                'dateCreated DESC',
                self::PAGE_SIZE,
                (max($page, 1) - 1) * self::PAGE_SIZE,
            );

        return Craft::$app
            ->getView()
            ->renderTemplate(
                'product-review/_fieldlayoutelements/_review-cards.twig',
                [
                    'reviews' => $reviews,
                    'columns' => $this->columns(),
                    'maxCommentLength' => self::COMMENT_MAX_LENGTH,
                ],
                View::TEMPLATE_MODE_CP,
            );
    }

    /**
     * Renders nothing for unsaved elements, mismatched types (Commerce shares product layouts with
     * variants), or users without the view permission.
     *
     * @throws Throwable if the template cannot be rendered
     */
    public function formHtml(?ElementInterface $element = null, bool $static = false): ?string
    {
        if ($element === null || $element->id === null) {
            return null;
        }

        $elementType = static::elementType();

        if (!$element instanceof $elementType) {
            return null;
        }

        if (!Craft::$app->getUser()->checkPermission(Plugin::PERMISSION_VIEW_REVIEWS)) {
            return null;
        }

        $total = $this->totalReviews($element->id);

        $html = Craft::$app
            ->getView()
            ->renderTemplate(
                'product-review/_fieldlayoutelements/reviews.twig',
                [
                    'heading' => $this->selectorLabel(),
                    'source' => static::sourceKey(),
                    'elementId' => $element->id,
                    'cards' => $total > 0 ? $this->cardsHtml($element->id, 1) : '',
                    'total' => $total,
                    'totalPages' => (int)ceil($total / self::PAGE_SIZE),
                    'emptyMessage' => $this->emptyMessage(),
                ],
                View::TEMPLATE_MODE_CP,
            );

        return Html::tag('div', $html, $this->containerAttributes($element, $static));
    }
}
