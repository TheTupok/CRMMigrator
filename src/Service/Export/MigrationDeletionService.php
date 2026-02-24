<?php

namespace App\Service\Export;

use App\Repository\MigrationRepository;

class MigrationDeletionService
{
	public function __construct(
		private readonly MigrationRepository $migrationRepository,
	) {}

	public function deleteMigration(int $migrationId): void
	{
		$this->migrationRepository->deleteProgressByMigration($migrationId);
		$this->migrationRepository->deleteEntitiesByMigration($migrationId);
		$this->migrationRepository->deleteTimelineByMigration($migrationId);
		$this->migrationRepository->deleteMigration($migrationId);
	}
}
