<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/app/Helpers/functions.php';

Core\Env::load(dirname(__DIR__) . '/.env.testing', true);
if (!Core\Env::isLoaded()) {
    Core\Env::load(dirname(__DIR__) . '/.env', false);
}
date_default_timezone_set('UTC');
