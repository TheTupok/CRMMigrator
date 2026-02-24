<?php

namespace App\Entity;

class Import
{
	public function __construct(
		private readonly int    $id,
		private readonly int    $migrationId,
		private readonly string $targetDomain,
		private readonly string $sourceDomain,
		private readonly string $status,
		private readonly int    $totalEntities,
		private readonly int    $importedEntities,
	) {
	}

	public function getId(): int
	{
		return $this->id;
	}

	public function getMigrationId(): int
	{
		return $this->migrationId;
	}

	public function getTargetDomain(): string
	{
		return $this->targetDomain;
	}

	public function getSourceDomain(): string
	{
		return $this->sourceDomain;
	}

	public function getStatus(): string
	{
		return $this->status;
	}

	public function getTotalEntities(): int
	{
		return $this->totalEntities;
	}

	public function getImportedEntities(): int
	{
		return $this->importedEntities;
	}
}
