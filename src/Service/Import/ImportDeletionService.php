<?php

namespace App\Service\Export;

use App\Repository\ImportRepository;

class ImportDeletionService
{
	public function __construct(
		private readonly ImportRepository $importRepository,
	) {}

	public function deleteImport(int $importId): void
	{
		$this->importRepository->deleteProgressByMigration($importId);
		$this->importRepository->deleteEntitiesByMigration($importId);
		$this->importRepository->deleteTimelineByMigration($importId);
		$this->importRepository->deleteImport($importId);
	}
}
