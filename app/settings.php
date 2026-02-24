<?php

declare(strict_types=1);

use App\Application\Settings\Settings;
use App\Application\Settings\SettingsInterface;
use DI\ContainerBuilder;
use Monolog\Logger;

return function (ContainerBuilder $containerBuilder)
{
	// Global Settings Object
	$containerBuilder->addDefinitions([
		SettingsInterface::class => function ()
		{
			return new Settings([
				'displayErrorDetails' => true, // Should be set to false in production
				'logError'            => false,
				'logErrorDetails'     => false,
				'logger'              => [
					'name'  => 'app',
					'path'  => __DIR__ . '/../logs/app.log',
					'level' => Logger::ERROR,
				],
				'applicationProfile'  => [
					'clientId'     => 'local.6996ff63b331d5.17872390',
					'clientSecret' => 'PcTfuCxCyMtXpX8qqSxW6iEbeqbzQRgaP8zXPUJ0Cutq6TDA0g',
					'scope'        => ['crm'],
				],
				'database'            => [
					'dbname'   => 'migrator_b24_app',
					'user'     => 'user_migrator_b24_app',
					'password' => 'ttFPGaxxw4vD9BIQ',
					'host'     => 'localhost',
					'driver'   => 'pdo_mysql',
					'charset'  => 'utf8'
				],
			]);
		}
	]);
};
