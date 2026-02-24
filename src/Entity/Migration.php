<?php

namespace App\Entity;

class Migration
{
	public function __construct(
		private readonly int    $id,
		private readonly string $migrationKey,
		private readonly string $sourceDomain,
		private readonly string $targetDomains,
		private readonly string $status,
		private readonly int    $totalEntities,
		private readonly int    $exportedEntities,
	) {
	}

	public function getId(): int
	{
		return $this->id;
	}

	public function getMigrationKey(): string
	{
		return $this->migrationKey;
	}

	public function getSourceDomain(): string
	{
		return $this->sourceDomain;
	}

	public function getTargetDomains(): array|null
	{
		return json_decode($this->targetDomains);
	}

	public function getStatus(): string
	{
		return $this->status;
	}

	public function getTotalEntities(): int
	{
		return $this->totalEntities;
	}

	public function getExportedEntities(): int
	{
		return $this->exportedEntities;
	}
}
