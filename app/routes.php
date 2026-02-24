<?php

declare(strict_types=1);

use Slim\App;
use App\Controller\MainController;
use App\Controller\InstallController;
use App\Controller\ExportController;
use App\Controller\ImportController;
use Slim\Routing\RouteCollectorProxy;


return function (App $app)
{
	$app->map(['GET', 'POST'], '/', [MainController::class, 'index']);
	$app->map(['GET', 'POST'], '/install', [InstallController::class, 'index']);

	$app->group('/export', function (RouteCollectorProxy $group) {
		$group->map(['GET', 'POST'], '/active', [ExportController::class, 'active']);
		$group->map(['GET', 'POST'], '/list', [ExportController::class, 'list']);
		$group->map(['GET', 'POST'], '/create', [ExportController::class, 'create']);
		$group->map(['GET', 'POST'], '/{id}/remove', [ExportController::class, 'remove']);
		$group->map(['GET', 'POST'], '/{id}/add-domain', [ExportController::class, 'addDomain']);
		$group->map(['GET', 'POST'], '/{id}/remove-domain', [ExportController::class, 'removeDomain']);
	});

	$app->group('/import', function (RouteCollectorProxy $group) {
		$group->map(['GET', 'POST'], '/active', [ImportController::class, 'active']);
		$group->map(['GET', 'POST'], '/list', [ImportController::class, 'list']);
		$group->map(['GET', 'POST'], '/start', [ImportController::class, 'start']);
		$group->map(['GET', 'POST'], '/{id}/remove', [ImportController::class, 'remove']);
	});
};
