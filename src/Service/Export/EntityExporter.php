<?php

namespace App\Service\Export;

use App\Entity\Migration;
use App\Entity\MigrationProgress;
use App\Repository\MigrationRepository;
use App\Service\Bitrix\BitrixClientFactory;
use App\Service\Export\Result\ExportResult;
use Bitrix24\SDK\Core\Batch;
use Psr\Log\LoggerInterface;

class EntityExporter
{
	private const BATCH_LIMIT = 50;

	private const ENTITY_TYPE_MAP = [
		'lead'    => 1,
		'deal'    => 2,
		'contact' => 3,
		'company' => 4,
	];

	public function __construct(
		private readonly MigrationRepository $migrationRepository,
		private readonly BitrixClientFactory $clientFactory,
		private readonly LoggerInterface     $logger
	) {
	}

	public function exportEntityBatch(Migration $migration, MigrationProgress $progress): ExportResult
	{
		$entityType = $progress->getEntityType();
		$alreadyExported = $progress->getExported();
		$batchLimit = self::BATCH_LIMIT;

		if (!isset(self::ENTITY_TYPE_MAP[$entityType])) {
			return ExportResult::error("Unknown entity type: $entityType");
		}

		$entityTypeId = self::ENTITY_TYPE_MAP[$entityType];

		$bx24 = $this->clientFactory->createClientForDomain($migration->getSourceDomain());
		$batch = new Batch($bx24->core, $this->logger);

		$iterator = $batch->getTraversableList(
			'crm.item.list',
			[], [], ['*'], null, ['entityTypeId' => $entityTypeId]
		);

		$skipped = 0;
		foreach ($iterator as $ignored) {
			if ($skipped < $alreadyExported) {
				$skipped++;
				continue;
			}
			break;
		}

		$exportedNow = 0;

		foreach ($iterator as $item) {

			$this->migrationRepository->insertEntityRow(
				migrationId: $migration->getId(),
				entityType : $entityType,
				entityId   : $item['id'],
				data       : $item
			);

			$exportedNow++;

			if ($exportedNow >= $batchLimit) {
				break;
			}
		}

		$newExported = $alreadyExported + $exportedNow;

		$this->migrationRepository->updateProgressExported(
			progressId: $progress->getId(),
			exported  : $newExported
		);

		$this->migrationRepository->updateMigrationTotals($migration->getId());

		$msg = sprintf(
			'Exported %d %s(s): %d / %d',
			$exportedNow,
			$entityType,
			$newExported,
			$progress->getTotal()
		);

		return ExportResult::info($msg);
	}
}
