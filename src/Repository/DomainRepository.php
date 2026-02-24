<?php

namespace App\Repository;

use App\Entity\Domain;
use Doctrine\DBAL\Connection;

class DomainRepository
{
	public function __construct(
		private readonly Connection $db
	) {}

	public function findByDomain(string $domain): ?Domain
	{
		$qb = $this->db->createQueryBuilder();

		$qb->select('id', 'domain', 'access_token', 'refresh_token')
			->from('domain')
			->where('domain = :domain')
			->setParameter('domain', $domain)
			->setMaxResults(1);

		$row = $qb->executeQuery()->fetchAssociative();

		if (!$row) {
			return null;
		}

		return $this->hydrate($row);
	}

	public function updateTokens(string $domain, string $accessToken, ?string $refreshToken = null): void
	{
		$qb = $this->db->createQueryBuilder();

		$qb->update('domain')
			->set('access_token', ':access')
			->set('refresh_token', ':refresh')
			->where('domain = :domain')
			->setParameters([
				'access'  => $accessToken,
				'refresh' => $refreshToken,
				'domain'  => $domain,
			]);

		$qb->executeStatement();
	}

	public function findAllDomains(): array
	{
		$rows = $this->db->createQueryBuilder()
			->select('*')
			->from('domain')
			->fetchAllAssociative();

		return array_map(fn($row) => $this->hydrate($row), $rows);
	}

	private function hydrate(array $row): Domain
	{
		return new Domain(
			id:            (int)$row['id'],
			domain:        $row['domain'],
			accessToken:   $row['access_token'],
			refreshToken:  $row['refresh_token'] ?? null,
		);
	}
}
