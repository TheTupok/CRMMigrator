<?php

namespace App\Service\Bitrix;

use App\Repository\DomainRepository;
use Bitrix24\Bitrix24;
use Bitrix24\SDK\Core\Credentials\ApplicationProfile;
use Bitrix24\SDK\Core\Credentials\AuthToken;
use Bitrix24\SDK\Services\ServiceBuilder;
use Bitrix24\SDK\Services\ServiceBuilderFactory;
use InvalidArgumentException;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

class BitrixClientFactory
{
	public function __construct(
		private readonly DomainRepository         $domainRepository,
		private readonly EventDispatcherInterface $eventDispatcher,
		private readonly LoggerInterface          $logger,
		private readonly ApplicationProfile       $applicationProfile,
	) {
	}

	public function createClientForDomain(string $domain): ServiceBuilder
	{
		$domainRow = $this->domainRepository->findByDomain($domain);

		if (!$domainRow) {
			throw new \RuntimeException("Domain not found: $domain");
		}

		$accessToken = $domainRow->getAccessToken();
		$refreshToken = $domainRow->getRefreshToken();

		if (!$accessToken || !$refreshToken) {
			throw new \RuntimeException("No access/refresh token for domain: $domain");
		}

		return (new ServiceBuilderFactory($this->eventDispatcher, $this->logger))
			->init(
				$this->applicationProfile,
				new AuthToken($accessToken, $refreshToken, 3600),
				$domainRow->getDomain()
			)
		;
	}

	public function createClientForRequest(): ServiceBuilder
	{
		$request = Request::createFromGlobals();

		if (!in_array('DOMAIN', $request->query->keys(), true)) {
			throw new InvalidArgumentException('key «DOMAIN» not found in GET request arguments');
		}

		$rawDomainUrl = trim((string)$request->query->get('DOMAIN'));
		if ($rawDomainUrl === '') {
			throw new InvalidArgumentException('DOMAIN key cannot be empty in request');
		}

		return (new ServiceBuilderFactory($this->eventDispatcher, $this->logger))
			->init(
				$this->applicationProfile,
				AuthToken::initFromPlacementRequest($request),
				$rawDomainUrl
			)
		;
	}
}
