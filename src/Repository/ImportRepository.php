<?php

namespace App\Repository;

use Doctrine\DBAL\Connection;
use App\Entity\Import;

class ImportRepository
{
	public function __construct(
		private readonly Connection $db
	) {
	}

	public function findById(int $id): ?Import
	{
		$row = $this->db->createQueryBuilder()
			->select('*')
			->from('import')
			->where('id = :id')
			->setParameter('id', $id)
			->fetchAssociative()
		;

		return $row ? $this->hydrateImport($row) : null;
	}

	public function createImport(array $data): int
	{
		$this->db->insert('import', $data);
		return (int)$this->db->lastInsertId();
	}

	public function findByDomain(string $domain): array
	{
		return $this->db->createQueryBuilder()
			->select('*')
			->from('import')
			->where('target_domain = :domain')
			->setParameters([
				'domain' => $domain,
			])
			->orderBy('id', 'DESC')
			->fetchAllAssociative()
		;
	}

	private function hydrateImport(array $row): Import
	{
		return new Import(
			id              : (int)$row['id'],
			migrationId     : $row['migration_id'],
			sourceDomain    : $row['source_domain'],
			targetDomain    : $row['target_domain'],
			status          : $row['status'],
			totalEntities   : (int)$row['total_entities'],
			importedEntities: (int)$row['imported_entities'],
		);
	}
}
