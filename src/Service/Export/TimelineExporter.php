<?php

namespace App\Service\Export;

use App\Entity\Migration;
use App\Entity\MigrationProgress;
use App\Repository\MigrationRepository;
use App\Service\Bitrix\BitrixClientFactory;
use App\Service\Export\Result\ExportResult;
use Bitrix24\SDK\Core\Batch;
use Bitrix24\SDK\Services\ServiceBuilder;
use Psr\Log\LoggerInterface;

class TimelineExporter
{
	private const BATCH_LIMIT = 50;

	private const ENTITY_TYPE_MAP = [
		'timeline_lead'    => ['type' => 'lead', 'id' => 1],
		'timeline_deal'    => ['type' => 'deal', 'id' => 2],
		'timeline_contact' => ['type' => 'contact', 'id' => 3],
		'timeline_company' => ['type' => 'company', 'id' => 4],
	];

	public function __construct(
		private readonly MigrationRepository $migrationRepository,
		private readonly BitrixClientFactory $clientFactory,
		private readonly LoggerInterface     $logger,
	) {
	}

	public function exportTimelineStep(Migration $migration, MigrationProgress $progress): ExportResult
	{
		$entityTypeKey = $progress->getEntityType();

		if (!isset(self::ENTITY_TYPE_MAP[$entityTypeKey])) {
			return ExportResult::error("Unknown timeline type: $entityTypeKey");
		}

		$map = self::ENTITY_TYPE_MAP[$entityTypeKey];
		$baseTypeId = $map['id'];
		$baseType = $map['type'];

		$alreadyExported = $progress->getExported();
		$limit = self::BATCH_LIMIT;

		$entityIds = $this->migrationRepository->findEntityIdsForTimeline(
			migrationId: $migration->getId(),
			entityType : $baseType,
			offset     : $alreadyExported,
			limit      : $limit
		);

		if (!$entityIds) {
			return ExportResult::info("No more entities for $entityTypeKey");
		}

		$bx24 = $this->clientFactory->createClientForDomain($migration->getSourceDomain());

		$processedEntities = 0;

		foreach ($entityIds as $entityId) {
			$this->exportTimelineItemsForEntity(
				$bx24,
				$migration,
				$entityTypeKey,
				$baseTypeId,
				$entityId
			);

			$this->exportTimelineCommentsForEntity(
				$bx24,
				$migration,
				$entityTypeKey,
				strtoupper($baseType),
				$entityId
			);

			$processedEntities++;

			if ($processedEntities >= $limit) {
				break;
			}
		}

		$newExported = $alreadyExported + $processedEntities;

		$this->migrationRepository->updateProgressExported(
			progressId: $progress->getId(),
			exported  : $newExported
		);

		$this->migrationRepository->updateMigrationTotals($migration->getId());

		return ExportResult::info("Exported timeline for $processedEntities $entityTypeKey entities");
	}

	private function exportTimelineItemsForEntity(
		ServiceBuilder $bx24,
		Migration      $migration,
		string         $entityTypeKey,
		int            $entityTypeId,
		int            $entityId
	): void {
		$batch = new Batch($bx24->core, $this->logger);

		$iterator = $batch->getTraversableList(
			'crm.activity.list',
			[],
			[
				'OWNER_TYPE_ID' => $entityTypeId,
				'OWNER_ID'      => $entityId,
			]
		);

		foreach ($iterator as $item) {
			$this->migrationRepository->insertTimelineRow(
				migrationId: $migration->getId(),
				entityType : $entityTypeKey,
				entityId   : $entityId,
				timelineId : $item['ID'],
				data       : $item
			);
		}
	}

	private function exportTimelineCommentsForEntity(
		ServiceBuilder $bx24,
		Migration $migration,
		string $entityTypeKey,
		string $entityType,
		int $entityId
	): void {
		$start = 0;

		while (true) {
			$response = $bx24->core->call('crm.timeline.comment.list', [
				'filter' => [
					'ENTITY_TYPE' => $entityType,
					'ENTITY_ID'   => $entityId,
				],
				'start'  => $start,
			]);

			$data = $response->getResponseData();
			$result = $data->getResult() ?? [];

			foreach ($result as $comment) {
				$this->migrationRepository->insertTimelineRow(
					migrationId: $migration->getId(),
					entityType : $entityTypeKey,
					entityId   : $entityId,
					timelineId : $comment['ID'],
					data       : $comment
				);
			}

			$next = $data->getPagination()->getNextItem();
			if (!$next) {
				break;
			}

			$start = $next;
		}
	}
}
