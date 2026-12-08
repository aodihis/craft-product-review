<?php

/**
 * Loads Yii and Craft's base classes without an application or a database.
 */

declare(strict_types=1);

$vendor = dirname(__DIR__) . '/vendor';

require $vendor . '/autoload.php';
require $vendor . '/yiisoft/yii2/Yii.php';
require $vendor . '/craftcms/cms/src/Craft.php';
