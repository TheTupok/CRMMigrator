<?php

use DI\ContainerBuilder;
use Slim\App;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$containerBuilder =
	(new ContainerBuilder())
		->useAutowiring(true)
		->useAnnotations(false)
;

(require __DIR__ . '/../app/dependencies.php')($containerBuilder);
(require __DIR__ . '/../app/settings.php')($containerBuilder);

$container = $containerBuilder->build();

$app =
	(new App(AppFactory::determineResponseFactory(), $container))
;

(require __DIR__ . '/../app/routes.php')($app);
(require __DIR__ . '/../app/middleware.php')($app);

$app->run();