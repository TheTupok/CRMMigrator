<?php

namespace App\Service\Domain;

use App\Repository\DomainRepository;
use App\Service\Bitrix\BitrixClientFactory;

class DomainTokenHealthService
{
	public function __construct(
		private readonly DomainRepository            $domainRepository,
		private readonly BitrixClientFactory         $clientFactory,
		private readonly DomainTokenRefresherService $refresher,
	) {
	}

	public function check(string $domain): array
	{
		$domainEntity = $this->domainRepository->findByDomain($domain);

		if (!$domainEntity) {
			return [
				'domain'  => $domain,
				'status'  => 'not_found',
				'message' => 'Domain not found',
			];
		}

		$bx24 = $this->clientFactory->createClientForDomain($domain);

		try {
			$bx24->call('app.info');

			return [
				'domain'  => $domain,
				'status'  => 'ok',
				'message' => 'Token is valid',
			];

		} catch (\Throwable $e) {
			$msg = $e->getMessage() ?? '';

			if (str_contains($msg, 'expired') || str_contains($msg, 'invalid token')) {
				$refreshed = $this->refresher->refreshToken($domain);

				return [
					'domain'  => $domain,
					'status'  => $refreshed ? 'refreshed' : 'expired',
					'message' => $refreshed ? 'Token refreshed' : 'Token expired and refresh failed',
				];
			}

			return [
				'domain'  => $domain,
				'status'  => 'error',
				'message' => $msg,
			];
		}
	}

	public function checkAll(): array
	{
		$domains = $this->domainRepository->findAllDomains();
		$result = [];

		foreach ($domains as $domain) {
			$result[] = $this->check($domain->getDomain());
		}

		return $result;
	}
}
