<?php

namespace App\Service\Export;

use App\Repository\MigrationRepository;
use App\Service\Export\EntityExporter;
use App\Service\Export\TimelineExporter;
use App\Service\Export\Result\ExportResult;
use DateTime;
use Psr\Log\LoggerInterface;

class ExportService
{
	public function __construct(
		private readonly MigrationRepository $migrationRepository,
		private readonly EntityExporter      $entityExporter,
		private readonly TimelineExporter    $timelineExporter,
		private readonly LoggerInterface     $logger,
	) {}

	public function runStep(): ExportResult
	{
		$migration = $this->migrationRepository->findActiveMigration();

		if ($migration === null) {
			return ExportResult::info('');
		}

		$progress = $this->migrationRepository->findNextProgressForMigration($migration);

		if ($progress === null) {
			$this->migrationRepository->markMigrationCompleted($migration);

			return $this->wrap(
				ExportResult::done(sprintf('Migration %d completed', $migration->getId())),
				$migration->getId()
			);
		}

		$entityType = $progress->getEntityType();

		if ($this->isTimelineType($entityType)) {
			$result = $this->timelineExporter->exportTimelineStep($migration, $progress);
		} else {
			$result = $this->entityExporter->exportEntityBatch($migration, $progress);
		}

		if ($result->isError()) {
			$this->logger->error(sprintf(
				'ExportService: error on step for migration %d, entity_type=%s: %s',
				$migration->getId(),
				$entityType,
				$result->getMessage()
			));
		}

		return $this->wrap($result, $migration->getId());
	}

	private function isTimelineType(string $entityType): bool
	{
		return str_starts_with($entityType, 'timeline_');
	}

	private function wrap(ExportResult $result, ?int $migrationId): ExportResult
	{
		$time = (new DateTime())->format('d.m.Y H:i:s');

		$prefix = $migrationId
			? sprintf('[%s] [%d] ', $time, $migrationId)
			: sprintf('[%s] ', $time);

		return ExportResult::fromArray([
			'message' => $prefix . $result->getMessage(),
			'error' => $result->isError(),
		]);
	}
}
