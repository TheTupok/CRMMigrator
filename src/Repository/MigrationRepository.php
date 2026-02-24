<?php

namespace App\Repository;

use App\Entity\Migration;
use App\Entity\MigrationProgress;
use Doctrine\DBAL\Connection;

class MigrationRepository
{
	public function __construct(
		private readonly Connection $db
	) {
	}

	public function findById(int $id): ?Migration
	{
		$row = $this->db->createQueryBuilder()
			->select('*')
			->from('migration')
			->where('id = :id')
			->setParameter('id', $id)
			->fetchAssociative()
		;

		return $row ? $this->hydrateMigration($row) : null;
	}

	public function findActiveMigration(): ?Migration
	{
		$row = $this->db->createQueryBuilder()
			->select('*')
			->from('migration')
			->where('status = :status')
			->setParameter('status', 'exporting')
			->orderBy('id', 'ASC')
			->setMaxResults(1)
			->fetchAssociative()
		;

		return $row ? $this->hydrateMigration($row) : null;
	}

	public function findByMigrationKey(string $migrationKey): ?Migration
	{
		$row = $this->db->createQueryBuilder()
			->select('*')
			->from('migration')
			->where('migration_key = :migrationKey')
			->setParameter('migrationKey', $migrationKey)
			->orderBy('id', 'ASC')
			->setMaxResults(1)
			->fetchAssociative()
		;

		return $row ? $this->hydrateMigration($row) : null;
	}

	public function findActiveMigrationByDomain(string $domain): ?Migration
	{
		$row = $this->db->createQueryBuilder()
			->select('*')
			->from('migration')
			->where('source_domain = :domain')
			->andWhere('status = :status')
			->setParameters([
				'domain' => $domain,
				'status' => 'exporting'
			])
			->orderBy('id', 'DESC')
			->setMaxResults(1)
			->fetchAssociative()
		;

		return $row ? $this->hydrateMigration($row) : null;
	}

	public function findByDomain(string $domain): array
	{
		$qb = $this->db->createQueryBuilder();

		return $qb
			->select("
				m.*,
				(
					SELECT mp.entity_type
					FROM migration_progress mp
					WHERE mp.migration_id = m.id
					  AND mp.exported < mp.total
					ORDER BY FIELD(mp.entity_type,
						'lead','contact','company','deal',
						'timeline_lead','timeline_contact','timeline_company','timeline_deal'
					)
					LIMIT 1
				) AS current_entity
			")
			->from('migration', 'm')
			->where('m.source_domain = :domain')
			->setParameter('domain', $domain)
			->orderBy('m.id', 'DESC')
			->fetchAllAssociative()
		;
	}

	public function createMigration(string $migrationKey, string $sourceDomain, int $totalEntities): int
	{
		$this->db->insert('migration', [
			'migration_key'     => $migrationKey,
			'source_domain'     => $sourceDomain,
			'status'            => 'exporting',
			'total_entities'    => $totalEntities,
			'exported_entities' => 0,
			'created_at'        => date('Y-m-d H:i:s'),
		]);

		return (int)$this->db->lastInsertId();
	}

	public function markMigrationCompleted(Migration $migration): void
	{
		$this->db->update('migration', [
			'status'      => 'completed',
			'finished_at' => date('Y-m-d H:i:s'),
		], [
			'id' => $migration->getId()
		]);
	}

	public function updateMigrationTotals(int $migrationId): void
	{
		$sum = $this->db->createQueryBuilder()
			->select('SUM(total) AS total_entities', 'SUM(exported) AS exported_entities')
			->from('migration_progress')
			->where('migration_id = :mid')
			->setParameter('mid', $migrationId)
			->fetchAssociative()
		;

		$this->db->update('migration', [
			'total_entities'    => $sum['total_entities'] ?? 0,
			'exported_entities' => $sum['exported_entities'] ?? 0,
		], [
			'id' => $migrationId
		]);
	}

	public function createProgressRow(int $migrationId, string $entityType, int $total): void
	{
		$this->db->insert('migration_progress', [
			'migration_id' => $migrationId,
			'entity_type'  => $entityType,
			'total'        => $total,
			'exported'     => 0,
			'created_at'   => date('Y-m-d H:i:s'),
		]);
	}

	public function findNextProgressForMigration(Migration $migration): ?MigrationProgress
	{
		$row = $this->db->createQueryBuilder()
			->select('*')
			->from('migration_progress')
			->where('migration_id = :mid')
			->andWhere('exported < total')
			->setParameter('mid', $migration->getId())
			->orderBy("FIELD(entity_type,
                'lead','contact','company','deal',
                'timeline_lead','timeline_contact','timeline_company','timeline_deal'
            )")
			->setMaxResults(1)
			->fetchAssociative()
		;

		return $row ? $this->hydrateProgress($row) : null;
	}

	public function updateProgressExported(int $progressId, int $exported): void
	{
		$this->db->update('migration_progress', [
			'exported' => $exported
		], [
			'id' => $progressId
		]);
	}

	public function insertEntityRow(int $migrationId, string $entityType, int $entityId, array $data): void
	{
		$this->db->insert('migration_entity', [
			'migration_id' => $migrationId,
			'entity_type'  => $entityType,
			'entity_id'    => $entityId,
			'data'         => json_encode($data, JSON_UNESCAPED_UNICODE),
			'created_at'   => date('Y-m-d H:i:s'),
		]);
	}

	public function insertTimelineRow(
		int    $migrationId,
		string $entityType,
		int    $entityId,
		int    $timelineId,
		array  $data
	): void {
		$this->db->insert('migration_timeline', [
			'migration_id' => $migrationId,
			'entity_type'  => $entityType,
			'entity_id'    => $entityId,
			'timeline_id'  => $timelineId,
			'data'         => json_encode($data, JSON_UNESCAPED_UNICODE),
			'created_at'   => date('Y-m-d H:i:s'),
		]);
	}

	public function findEntityIdsForTimeline(
		int    $migrationId,
		string $entityType,
		int    $offset,
		int    $limit
	): array {
		$qb = $this->db->createQueryBuilder();

		$rows = $qb
			->select('entity_id')
			->from('migration_entity')
			->where('migration_id = :mid')
			->andWhere('entity_type = :type')
			->setParameters([
				'mid'  => $migrationId,
				'type' => $entityType,
			])
			->orderBy('entity_id', 'ASC')
			->setFirstResult($offset)
			->setMaxResults($limit)
			->fetchAllAssociative()
		;

		return array_map(fn($row) => (int)$row['entity_id'], $rows);
	}
	
	public function addTargetDomain(int $migrationId, string $domain): void
	{
		$row = $this->db->createQueryBuilder()
			->select('target_domains')
			->from('migration')
			->where('id = :id')
			->setParameter('id', $migrationId)
			->fetchAssociative()
		;

		$domains = $row['target_domains']
			? json_decode($row['target_domains'], true)
			: [];

		if (!in_array($domain, $domains, true)) {
			$domains[] = $domain;
		}

		$this->db->update('migration', [
			'target_domains' => json_encode($domains, JSON_UNESCAPED_UNICODE)
		], [
			'id' => $migrationId
		]);
	}

	public function removeTargetDomain(int $migrationId, string $domain): void
	{
		$row = $this->db->createQueryBuilder()
			->select('target_domains')
			->from('migration')
			->where('id = :id')
			->setParameter('id', $migrationId)
			->fetchAssociative()
		;

		$domains = $row['target_domains']
			? json_decode($row['target_domains'], true)
			: [];

		$domains = array_values(array_filter($domains, fn($d) => $d !== $domain));

		$this->db->update('migration', [
			'target_domains' => json_encode($domains, JSON_UNESCAPED_UNICODE)
		], [
			'id' => $migrationId
		]);
	}

	public function deleteProgressByMigration(int $migrationId): void
	{
		$this->db->delete('migration_progress', ['migration_id' => $migrationId]);
	}

	public function deleteEntitiesByMigration(int $migrationId): void
	{
		$this->db->delete('migration_entity', ['migration_id' => $migrationId]);
	}

	public function deleteTimelineByMigration(int $migrationId): void
	{
		$this->db->delete('migration_timeline', ['migration_id' => $migrationId]);
	}

	public function deleteMigration(int $migrationId): void
	{
		$this->db->delete('migration', ['id' => $migrationId]);
	}


	private function hydrateMigration(array $row): Migration
	{
		return new Migration(
			id              : (int)$row['id'],
			migrationKey    : $row['migration_key'],
			sourceDomain    : $row['source_domain'],
			targetDomains   : $row['target_domains'],
			status          : $row['status'],
			totalEntities   : (int)$row['total_entities'],
			exportedEntities: (int)$row['exported_entities'],
		);
	}

	private function hydrateProgress(array $row): MigrationProgress
	{
		return new MigrationProgress(
			id         : (int)$row['id'],
			migrationId: (int)$row['migration_id'],
			entityType : $row['entity_type'],
			total      : (int)$row['total'],
			exported   : (int)$row['exported'],
		);
	}
}
