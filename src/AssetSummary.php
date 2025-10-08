<?php

namespace simplygoodwork\assetsummary;

use Craft;
use craft\base\Plugin;
use craft\events\RegisterComponentTypesEvent;
use craft\services\Utilities;
use simplygoodwork\assetsummary\utilities\AssetsSummaryUtility;
use yii\base\Event;

/**
 * Asset Summary plugin
 *
 * @method static AssetSummary getInstance()
 * @author Good Work
 * @copyright Good Work
 * @license MIT
 */
class AssetSummary extends Plugin
{
    public string $schemaVersion = '1.0.0';

    public static function config(): array
    {
        return [
            'components' => [
                // Define component configs here...
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        $this->attachEventHandlers();

        // Any code that creates an element query or loads Twig should be deferred until
        // after Craft is fully initialized, to avoid conflicts with other plugins/modules
        Craft::$app->onInit(function() {
            // ...
        });
    }

    private function attachEventHandlers(): void
    {
        // Register the utility
        Event::on(
            Utilities::class,
            Utilities::EVENT_REGISTER_UTILITY_TYPES,
            function(RegisterComponentTypesEvent $event) {
                $event->types[] = AssetsSummaryUtility::class;
            }
        );
    }
}
