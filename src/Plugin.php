<?php

namespace aodihis\productreview;

use aodihis\productreview\behaviors\ProductBehavior;
use aodihis\productreview\behaviors\ProductQueryBehavior;
use aodihis\productreview\behaviors\UserBehavior;
use aodihis\productreview\fieldlayoutelements\BaseReviewsUiElement;
use aodihis\productreview\models\Settings;
use aodihis\productreview\plugin\Services;
use aodihis\productreview\services\FrontEnd;
use Craft;
use craft\base\Element;
use craft\base\Event;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\commerce\elements\db\ProductQuery;
use craft\commerce\elements\Order;
use craft\commerce\elements\Product;
use craft\commerce\events\OrderStatusEvent;
use craft\commerce\services\OrderHistories;
use craft\elements\User;
use craft\events\DefineBehaviorsEvent;
use craft\events\DefineFieldLayoutElementsEvent;
use craft\events\RegisterElementSortOptionsEvent;
use craft\events\RegisterElementTableAttributesEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\events\RegisterUserPermissionsEvent;
use craft\models\FieldLayout;
use craft\services\UserPermissions;
use craft\web\twig\variables\CraftVariable;
use craft\web\UrlManager;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use yii\base\Event as YiiEvent;
use yii\base\Exception;
use yii\base\InvalidConfigException;

/**
 * Product Review plugin
 *
 * @method static Plugin getInstance()
 * @method Settings getSettings()
 * @author aodihis <aodihis@gmail.com>
 * @copyright aodihis
 * @license https://craftcms.github.io/license/ Craft License
 */
class Plugin extends BasePlugin
{
    use Services;

    public const PERMISSION_VIEW_REVIEWS = 'productReview-viewReviews';

    public string $schemaVersion = '1.0.1';
    public bool $hasCpSettings = true;
    public bool $hasCpSection = true;

    public function init(): void
    {
        parent::init();
        $this->_registerComponents();

        Craft::$app->onInit(function() {
            $this->attachEventHandlers();
        });
    }

    /**
     * @throws InvalidConfigException
     */
    protected function createSettingsModel(): ?Model
    {
        return Craft::createObject(Settings::class);
    }

    /**
     * @throws SyntaxError
     * @throws Exception
     * @throws RuntimeError
     * @throws LoaderError
     */
    protected function settingsHtml(): ?string
    {
        return Craft::$app->view->renderTemplate('product-review/_settings.twig', [
            'plugin' => $this,
            'settings' => $this->getSettings(),
        ]);
    }

    private function attachEventHandlers(): void
    {
        $this->registerUserBehavior();
        $this->registerProductBehavior();
        $this->registerOnOrderStatusChange();
        $this->registerCpRules();
        $this->registerCraftVariable();
        $this->registerPermissions();
        $this->registerFieldLayoutUiElements();
    }

    /**
     * Offers each review panel to its own layout type only: product, order or user.
     */
    private function registerFieldLayoutUiElements(): void
    {
        Event::on(
            FieldLayout::class,
            FieldLayout::EVENT_DEFINE_UI_ELEMENTS,
            static function(DefineFieldLayoutElementsEvent $event) {
                /** @var FieldLayout $layout */
                $layout = $event->sender;

                foreach (BaseReviewsUiElement::SOURCES as $class) {
                    if ($layout->type !== $class::elementType()) {
                        continue;
                    }

                    $event->elements[] = $class;

                    return;
                }
            },
        );
    }

    private function registerPermissions(): void
    {
        Event::on(
            UserPermissions::class,
            UserPermissions::EVENT_REGISTER_PERMISSIONS,
            static function(RegisterUserPermissionsEvent $event) {
                $event->permissions[] = [
                    'heading' => Craft::t('product-review', 'Product Review'),
                    'permissions' => [
                        self::PERMISSION_VIEW_REVIEWS => [
                            'label' => Craft::t('product-review', 'View product reviews'),
                        ],
                    ],
                ];
            },
        );
    }

    private function registerCraftVariable(): void
    {
        Event::on(CraftVariable::class, CraftVariable::EVENT_INIT, static function(YiiEvent $e) {
            /** @var CraftVariable $variable */
            $variable = $e->sender;

            $variable->set('productReview', FrontEnd::class);
        });
    }

    private function registerCpRules(): void
    {
        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            static function(RegisterUrlRulesEvent $event) {
                $event->rules['product-review'] = 'product-review/review-cp/index';
                $event->rules['product-review/index'] = 'product-review/review-cp/index';
                $event->rules['product-review/review/<id:\d+>'] = 'product-review/review-cp/view';
            },
        );
    }

    private function registerUserBehavior(): void
    {
        Event::on(User::class, Model::EVENT_DEFINE_BEHAVIORS, static function(DefineBehaviorsEvent $event) {
            $event->behaviors['product-review:user'] = UserBehavior::class;
        });
    }

    private function registerProductBehavior(): void
    {
        Event::on(Product::class, Model::EVENT_DEFINE_BEHAVIORS, static function(DefineBehaviorsEvent $event) {
            $event->behaviors['product-review:product'] = ProductBehavior::class;
        });

        Event::on(ProductQuery::class, Model::EVENT_DEFINE_BEHAVIORS, static function(DefineBehaviorsEvent $event) {
            $event->behaviors['product-review:product-query'] = ProductQueryBehavior::class;
        });

        Event::on(
            Product::class,
            Element::EVENT_REGISTER_TABLE_ATTRIBUTES,
            static function(RegisterElementTableAttributesEvent $event) {
                $event->tableAttributes['averageRating'] = ['label' => Craft::t('product-review', 'Rating')];
            },
        );

        Event::on(
            Product::class,
            Element::EVENT_REGISTER_SORT_OPTIONS,
            static function(RegisterElementSortOptionsEvent $event) {
                $event->sortOptions['averageRating'] = Craft::t('product-review', 'Rating');
            },
        );
    }

    private function registerOnOrderStatusChange(): void
    {
        Event::on(OrderHistories::class, OrderHistories::EVENT_ORDER_STATUS_CHANGE, function(OrderStatusEvent $event) {
            $orderHistory = $event->orderHistory;
            /** @var Order $order */
            $order = $event->order;

            if ($orderHistory->getNewStatus()->handle === $this->getSettings()->orderStatusToReview) {
                $this->getReviews()->createReviewForOrder($order);
            }
        });
    }
}
