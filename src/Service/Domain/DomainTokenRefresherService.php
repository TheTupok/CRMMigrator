<?php

namespace App\Service\Domain;

use App\Repository\DomainRepository;
use App\Service\Bitrix\BitrixClientFactory;
use Throwable;

class DomainTokenRefresherService
{
	public function __construct(
		private readonly DomainRepository    $domainRepository,
		private readonly BitrixClientFactory $clientFactory,
	) {}

	public function refreshToken(string $domain): bool
	{
		$domainEntity = $this->domainRepository->findByDomain($domain);

		if (!$domainEntity) {
			return false;
		}

		$bx24 = $this->clientFactory->createClientForDomain($domain);

		try {
			$response = $bx24->core->call('oauth.token', [
				'grant_type'    => 'refresh_token',
				'client_id'     => getenv('BITRIX_CLIENT_ID'),
				'client_secret' => getenv('BITRIX_CLIENT_SECRET'),
				'refresh_token' => $domainEntity->getRefreshToken(),
			]);

			$result = $response->getResponseData()->getResultData();

			if (!$result) {
				return false;
			}

			$accessToken  = $result['access_token'] ?? null;
			$refreshToken = $result['refresh_token'] ?? null;

			if (!$accessToken || !$refreshToken) {
				return false;
			}

			$this->domainRepository->updateTokens(
				domain:       $domain,
				accessToken:  $accessToken,
				refreshToken: $refreshToken
			);

			return true;

		} catch (Throwable) {
			return false;
		}
	}
}
