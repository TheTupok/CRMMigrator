<?php

namespace App\Controller;

use App\Service\Import\ImportCreatorService;
use App\Service\Import\ImportDeletionService;
use App\Repository\ImportRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class ImportController extends BaseController
{
	public function __construct(
		private readonly ImportCreatorService  $creatorService,
		private readonly ImportRepository      $importRepository,
		private readonly ImportDeletionService $importDeletionService,
	) {
	}

	public
	function start(
		ServerRequestInterface $request, ResponseInterface $response
	): ResponseInterface {
		$body = json_decode($request->getBody()->getContents(), true);
		if (!$body['migration_key'] || !$body['domain']) {
			return $this->error($response, 'No args domain or migration_key');
		}

		try {
			$this->creatorService->create($body['migration_key'], $body['domain']);
			return $this->ok($response, ['message' => 'Импорт запущен']);
		} catch (\Throwable $e) {
			return $this->error($response, $e->getMessage());
		}
	}

	public
	function list(
		ServerRequestInterface $request, ResponseInterface $response
	): ResponseInterface {
		$domain = $request->getQueryParams()['domain'] ?? null;

		if (!$domain) {
			return $this->error($response, 'Param "domain" is required');
		}

		$list = $this->importRepository->findByDomain($domain);

		return $this->ok($response, ['items' => $list]);
	}

	public function remove(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
	{
		$id = (int)$args['id'];

		$import = $this->importRepository->findById($id);

		if (!$import) {
			return $this->error($response, 'Import not found');
		}

		$this->importRepository->deleteImport($id);

		return $this->ok($response);
	}
}
