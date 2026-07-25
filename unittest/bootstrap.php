<?php

define('__ROOT__', realpath(__DIR__ . '/../'));
define('__WWW__', realpath(__DIR__ . '/../htdocs'));

// two layouts: a standalone clone carries its own vendor/ directory; a clone
// developed in place inside an application's vendor tree finds its siblings
// two directories up (vendor/orange/*)
$frameworkSrc = is_dir(__DIR__ . '/../vendor')
    ? __DIR__ . '/../vendor/orange/framework/src'
    : __DIR__ . '/../../framework/src';

// the tests build a real framework Data service, which calls logMsg()/
// isLogEnabled() - those helpers are normally loaded at runtime by
// Application::preContainer() via dynamic include_once, not composer autoload.
require $frameworkSrc . '/helpers/helpers.php';
require $frameworkSrc . '/helpers/errors.php';
require $frameworkSrc . '/helpers/wrappers.php';

