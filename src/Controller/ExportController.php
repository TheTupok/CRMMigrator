<?php

namespace App\Controller;

use App\Repository\DomainRepository;
use App\Repository\MigrationRepository;
use App\Service\Export\MigrationCreatorService;
use App\Service\Export\MigrationDeletionService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class ExportController extends BaseController
{
	public function __construct(
		private readonly MigrationRepository      $migrationRepository,
		private readonly DomainRepository         $domainRepository,
		private readonly MigrationCreatorService  $migrationCreator,
		private readonly MigrationDeletionService $migrationDeletion,
	) {}

	public function active(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
	{
		$domain = $request->getQueryParams()['domain'] ?? null;

		if (!$domain) {
			return $this->error($response, 'Param "domain" is required');
		}

		$active = $this->migrationRepository->findActiveMigrationByDomain($domain);

		return $this->ok($response, ['active' => (bool)$active]);
	}

	public function list(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
	{
		$domain = $request->getQueryParams()['domain'] ?? null;

		if (!$domain) {
			return $this->error($response, 'Param "domain" is required');
		}

		$list = $this->migrationRepository->findByDomain($domain);

		return $this->ok($response, ['items' => $list]);
	}

	public function create(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
	{
		$domainName = $request->getQueryParams()['domain'] ?? null;

		if (!$domainName) {
			return $this->error($response, 'Param "domain" is required');
		}

		$domain = $this->domainRepository->findByDomain($domainName);

		if (!$domain) {
			return $this->error($response, 'Domain not found');
		}

		$this->migrationCreator->createMigration($domain);

		return $this->ok($response);
	}

	public function remove(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
	{
		$id = (int)$args['id'];

		$migration = $this->migrationRepository->findById($id);

		if (!$migration) {
			return $this->error($response, 'Migration not found');
		}

		$this->migrationDeletion->deleteMigration($id);

		return $this->ok($response);
	}

	public function addDomain(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
	{
		$body = json_decode($request->getBody()->getContents(), true);
		$domain = $body['domain'] ?? null;

		if (!$domain) {
			return $this->error($response, 'Param "domain" is required');
		}

		$this->migrationRepository->addTargetDomain((int)$args['id'], $domain);

		return $this->ok($response);
	}

	public function removeDomain(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
	{
		$body = json_decode($request->getBody()->getContents(), true);
		$domain = $body['domain'] ?? null;

		if (!$domain) {
			return $this->error($response, 'Param "domain" is required');
		}

		$this->migrationRepository->removeTargetDomain((int)$args['id'], $domain);

		return $this->ok($response);
	}
}
