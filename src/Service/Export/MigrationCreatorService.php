<?php

namespace App\Service\Export;

use App\Entity\Domain;
use App\Repository\MigrationRepository;
use App\Service\Bitrix\BitrixClientFactory;

class MigrationCreatorService
{
	private const ENTITY_TYPES = [
		'lead'    => 1,
		'deal'    => 2,
		'contact' => 3,
		'company' => 4,
	];

	public function __construct(
		private readonly MigrationRepository  $migrationRepository,
		private readonly EntityCounterService $entityCounter,
	) {}

	public function createMigration(Domain $domain): int
	{
		$domainName = $domain->getDomain();

		$entityCounts = $this->entityCounter->countMany(
			$domainName,
			self::ENTITY_TYPES
		);

		$totalEntities = array_sum($entityCounts);

		$migrationId = $this->migrationRepository->createMigration(
			migrationKey: bin2hex(random_bytes(16)),
			sourceDomain: $domainName,
			totalEntities: $totalEntities * 2 // сущности + таймлайн
		);

		foreach ($entityCounts as $type => $count) {
			$this->migrationRepository->createProgressRow(
				migrationId: $migrationId,
				entityType:  $type,
				total:       $count
			);

			$this->migrationRepository->createProgressRow(
				migrationId: $migrationId,
				entityType:  'timeline_' . $type,
				total:       $count
			);
		}

		return $migrationId;
	}
}
