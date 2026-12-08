<?php

namespace aodihis\productreview\models;

use aodihis\productreview\Plugin;
use Craft;
use craft\base\Model;
use craft\commerce\base\Purchasable;
use craft\commerce\elements\Product;
use craft\commerce\elements\Variant;
use craft\elements\User;
use craft\helpers\HtmlPurifier;
use craft\helpers\Template;
use craft\helpers\UrlHelper;
use DateTime;
use Twig\Markup;

/**
 * @property-read User|null $reviewer
 * @property-read Product|null $product
 * @property-read string $status
 * @property-read boolean $isEditable
 * @property-read boolean $isPastReviewWindow
 * @property-read boolean $hasReachedEditLimit
 * @method Markup|null renderComment()
 */
class Review extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_LIVE = 'live';
    public const STATUS_EXPIRED = 'expired';

    public ?int $id = null;
    public ?int $productId = null;
    public ?int $orderId = null;
    /** @var int[] */
    public ?array $variantIds = [];

    public int $updateCount = 0;
    public ?int $reviewerId = null;
    public ?int $rating = null;
    public ?string $comment = null;
    public ?DateTIme $dateCreated = null;
    public ?DateTime $dateUpdated = null;
    public ?string $uid = null;

    private ?Product $_product = null;
    private ?User $_reviewer = null;

    private ?Markup $_rendered = null;
    private ?string $_renderedFor = null;

    /** @var Purchasable[]|Variant[] */
    private array $_variants = [];

    public function getProduct(): ?Product
    {
        if ($this->_product) {
            return $this->_product;
        }

        if ($this->productId) {
            $this->_product = Product::find()->id($this->productId)->one();

            return $this->_product;
        }

        return null;
    }

    public function getReviewer(): ?User
    {
        if ($this->_reviewer) {
            return $this->_reviewer;
        }

        if ($this->reviewerId) {
            $this->_reviewer = User::find()->id($this->reviewerId)->one();

            return $this->_reviewer;
        }

        return null;
    }

    /**
     * @params Variant[] $variants
     */
    public function setVariants(array $variants): void
    {
        $this->_variants = $variants;
        $this->variantIds = array_map(static fn($variant) => $variant->id, $variants);
    }

    public function addVariant(Variant $variant): void
    {
        $this->_variants[] = $variant;
        $this->variantIds[] = $variant->id;
    }

    /**
     * @return Purchasable[]|Variant[]
     */
    public function getVariants(): array
    {
        if ($this->_variants) {
            return $this->_variants;
        }

        if ($this->variantIds) {
            $this->_variants = Variant::find()->id($this->variantIds)->all();

            return $this->_variants;
        }

        return [];
    }

    public function getIsEditable(): bool
    {
        return !$this->getIsPastReviewWindow() && !$this->getHasReachedEditLimit();
    }

    /**
     * A review locks once submitted. `updateCount` includes the first save, and `maxReviewLimit`
     * is deliberately ignored. The comment is optional, so it cannot be the signal.
     */
    public function getHasReachedEditLimit(): bool
    {
        return $this->updateCount > 0;
    }

    public function getStatus(): string
    {
        if ($this->updateCount > 0) {
            return self::STATUS_LIVE;
        }

        if ($this->getIsPastReviewWindow()) {
            return self::STATUS_EXPIRED;
        }

        return self::STATUS_PENDING;
    }

    /**
     * Whether the review window has closed. Must match the status conditions in the Reviews
     * service. The date is cloned because `modify()` mutates it.
     */
    public function getIsPastReviewWindow(): bool
    {
        $maxDaysToReview = Plugin::getInstance()->getSettings()->maxDaysToReview;

        if ($maxDaysToReview === 0) {
            return false;
        }

        if ($this->dateCreated === null) {
            return false;
        }

        $deadline = (clone $this->dateCreated)->modify("+ {$maxDaysToReview} day");

        return $deadline <= new DateTime('now');
    }

    /**
     * Fails like any validation error when the window has closed. The edit limit is not checked
     * here, because the controller increments `updateCount` before validating.
     */
    public function validateReviewWindow(string $attribute): void
    {
        if ($this->getIsPastReviewWindow()) {
            $this->addError($attribute, Craft::t('product-review', 'This item can no longer be reviewed.'));
        }
    }

    /**
     * Returns the comment as safe HTML, so templates need no `|raw`. Purifies again because older
     * rows were stored unsanitized, and memoizes the result per comment.
     */
    public function renderComment(): ?Markup
    {
        if ($this->comment === null || trim($this->comment) === '') {
            return null;
        }

        if ($this->_renderedFor !== $this->comment) {
            $this->_rendered = Template::raw(HtmlPurifier::process($this->comment));
            $this->_renderedFor = $this->comment;
        }

        return $this->_rendered;
    }

    public function getCpViewUrl(): string
    {
        return UrlHelper::cpUrl("product-review/review/{$this->id}");
    }

    /**
     * The length limit is omitted when 0. It measures the comment before sanitizing, which can
     * lengthen it.
     */
    protected function defineRules(): array
    {
        $settings = Plugin::getInstance()->getSettings();
        $maxRating = $settings->maxRating;
        $rules = parent::defineRules();
        $rules[] = [
            [
                'id',
                'productId',
                'orderId',
                'reviewerId',
                'rating',
                'comment',
                'updateCount',
                'dateCreated',
                'dateUpdated',
            ],
            'safe',
        ];
        $rules[] = [['productId', 'orderId', 'variantIds', 'reviewerId'], 'required'];
        $rules[] = [
            'rating',
            'integer',
            'min' => 1,
            'max' => $maxRating,
            'when' => static fn($model) => $model->updateCount > 0,
        ];

        if ($settings->maxCharactersPerReview > 0) {
            $rules[] = ['comment', 'string', 'max' => $settings->maxCharactersPerReview];
        }

        $rules[] = ['updateCount', 'validateReviewWindow'];

        return $rules;
    }
}
