<?php

namespace App\Service\Export;

use App\Service\Bitrix\BitrixClientFactory;
use Bitrix24\SDK\Services\ServiceBuilder;

class EntityCounterService
{
	public function __construct(
		private readonly BitrixClientFactory $clientFactory,
	) {
	}

	public function count(string $domain, int $entityTypeId): int
	{
		/**
		 * @var $bx24 ServiceBuilder
		 */
		$bx24 = $this->clientFactory->createClientForDomain($domain);
		return $bx24->getCRMScope()->item()->countByFilter($entityTypeId);
	}

	public function countMany(string $domain, array $entityMap): array
	{
		$result = [];

		foreach ($entityMap as $type => $entityTypeId) {
			$result[$type] = $this->count($domain, $entityTypeId);
		}

		return $result;
	}
}
