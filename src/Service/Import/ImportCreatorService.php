<?php

namespace App\Service\Import;

use App\Repository\ImportRepository;
use App\Repository\MigrationRepository;
use App\Entity\Import;

class ImportCreatorService
{
	public function __construct(
		private readonly ImportRepository $importRepository,
		private readonly MigrationRepository $migrationRepository,
	) {
	}

	public function create(string $migrationKey, string $domain): int
	{
		$migration = $this->migrationRepository->findByMigrationKey($migrationKey);

		if (!$migration) {
			throw new \Exception('Миграция с таким ключом не найдена');
		}

		$targetDomains = $migration->getTargetDomains();
		if(!in_array($domain, $targetDomains)) {
			throw new \Exception('Нет доступа к миграции');
		}

		return $this->importRepository->createImport([
			'migration_id'      => $migration->getId(),
			'target_domain'     => $migration->getSourceDomain(),
			'source_domain'     => $domain,
			'status'            => 'new',
			'total_entities'    => $migration->getTotalEntities(),
			'imported_entities' => 0,
			'created_at'        => date('Y-m-d H:i:s'),
			'finished_at'       => null
		]);
	}
}
