<?php

declare(strict_types=1);

use App\Application\Settings\SettingsInterface;
use Bitrix24\SDK\Core\Credentials\ApplicationProfile;
use Bitrix24\SDK\Core\Credentials\AuthToken;
use Bitrix24\SDK\Core\Credentials\Scope;
use Bitrix24\SDK\Events\AuthTokenRenewedEvent;
use Bitrix24\SDK\Services\ServiceBuilder;
use Bitrix24\SDK\Services\ServiceBuilderFactory;
use App\Service\Bitrix\BitrixClientFactory;
use DI\ContainerBuilder;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Monolog\Handler\StreamHandler;
use Psr\Container\ContainerInterface;
use App\Controller\MainController;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Slim\Views\Twig;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use App\EventListener\AuthTokenRenewed;
use App\Controller\ExportController;
use App\Controller\ImportController;
use App\Service\Export\ExportService;
use App\Service\Export\EntityExporter;
use App\Service\Export\TimelineExporter;
use App\Service\Export\MigrationCreatorService;
use App\Service\Export\MigrationDeletionService;
use App\Service\Export\EntityCounterService;
use App\Service\Import\ImportCreatorService;
use App\Service\Domain\DomainTokenRefresherService;
use App\Service\Domain\DomainTokenHealthService;
use App\Repository\DomainRepository;
use App\Repository\MigrationRepository;
use App\Repository\ImportRepository;


return function (ContainerBuilder $containerBuilder)
{
	$containerBuilder->addDefinitions([
		LoggerInterface::class          => function (ContainerInterface $c)
		{
			$settings = $c->get(SettingsInterface::class);
			$loggerSettings = $settings->get('logger');

			$logger = new Monolog\Logger($loggerSettings['name']);

			$logger
				->pushHandler(
					new StreamHandler(
						$loggerSettings['path'],
						$loggerSettings['level']
					)
				)
			;

			return $logger;
		},
		Twig::class                     => function ()
		{
			return Twig::create(__DIR__ . '/../templates', ['cache' => false]);
		},
		EventDispatcherInterface::class => function (ContainerInterface $c)
		{
			$eventDispatcher = new EventDispatcher();
			$eventDispatcher
				->addListener(AuthTokenRenewedEvent::class, $c->get(AuthTokenRenewed::class))
			;
			return $eventDispatcher;
		},
		ApplicationProfile::class       => function (ContainerInterface $c)
		{
			$settings = $c->get(SettingsInterface::class);
			$applicationSetting = $settings->get('applicationProfile');

			return new ApplicationProfile(
				$applicationSetting['clientId'],
				$applicationSetting['clientSecret'],
				new Scope($applicationSetting['scope'])
			);
		},
		ServiceBuilder::class           => function (ContainerInterface $c)
		{
			$request = Request::createFromGlobals();

			if (!in_array('DOMAIN', $request->query->keys(), true)) {
				throw new InvalidArgumentException('key «DOMAIN» not found in GET request arguments');
			}

			$rawDomainUrl = trim((string)$request->query->get('DOMAIN'));
			if ($rawDomainUrl === '') {
				throw new InvalidArgumentException('DOMAIN key cannot be empty in request');
			}

			return (new ServiceBuilderFactory($c->get(EventDispatcherInterface::class), $c->get(LoggerInterface::class)))
				->init(
					$c->get(ApplicationProfile::class),
					AuthToken::initFromPlacementRequest($request),
					$rawDomainUrl
				)
			;
		},

		Connection::class           => function (ContainerInterface $c)
		{
			$settings = $c->get(SettingsInterface::class);
			return DriverManager::getConnection($settings->get('database'));
		},

		//eventListeners
		AuthTokenRenewed::class     => DI\autowire(),

		//controllers
		MainController::class       => DI\autowire(),
		InstallController::class    => DI\autowire(),
		ExportController::class     => DI\autowire(),
		ImportController::class     => DI\autowire(),

		//services
		BitrixClientFactory:: class => DI\autowire(),

		ExportService:: class            => DI\autowire(),
		EntityExporter:: class           => DI\autowire(),
		TimelineExporter:: class         => DI\autowire(),
		MigrationCreatorService:: class  => DI\autowire(),
		MigrationDeletionService:: class => DI\autowire(),
		EntityCounterService:: class     => DI\autowire(),

		ImportCreatorService:: class     => DI\autowire(),

		DomainTokenRefresherService:: class => DI\autowire(),
		DomainTokenHealthService:: class    => DI\autowire(),

		//repository
		DomainRepository::class             => DI\autowire(),
		MigrationRepository::class          => DI\autowire(),
		ImportRepository::class          => DI\autowire(),
	]);
};
