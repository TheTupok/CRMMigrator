<?php

namespace App\Entity;

class MigrationProgress
{
	public function __construct(
		private readonly int    $id,
		private readonly int    $migrationId,
		private readonly string $entityType,
		private readonly int    $total,
		private readonly int    $exported,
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

	public function getEntityType(): string
	{
		return $this->entityType;
	}

	public function getTotal(): int
	{
		return $this->total;
	}

	public function getExported(): int
	{
		return $this->exported;
	}
}
