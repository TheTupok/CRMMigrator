<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Repository\DomainRepository;
use Bitrix24\SDK\Events\AuthTokenRenewedEvent;

final readonly class AuthTokenRenewed
{
	public function __construct(
		private DomainRepository $domainRepository,
	) {
	}

	public function __invoke(AuthTokenRenewedEvent $event): void
	{
		$renewedToken = $event->getRenewedToken();
		$authToken = $renewedToken->authToken;

		$domainUrl = $renewedToken->clientEndpoint;

		if (!preg_match('/https?:\/\/([^\/]+)/', $domainUrl, $matches)) {
			return;
		}

		$domain = $matches[1];

		$this->domainRepository->updateTokens(
			domain      : $domain,
			accessToken : $authToken->accessToken,
			refreshToken: $authToken->refreshToken
		);
	}
}
