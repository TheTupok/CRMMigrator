<?php

namespace App\Entity;

class Domain
{
	public function __construct(
		private readonly int     $id,
		private readonly string  $domain,
		private readonly string  $accessToken,
		private readonly ?string $refreshToken = null,
	) {}

	public function getId(): int
	{
		return $this->id;
	}

	public function getDomain(): string
	{
		return $this->domain;
	}

	public function getAccessToken(): string
	{
		return $this->accessToken;
	}

	public function getRefreshToken(): ?string
	{
		return $this->refreshToken;
	}
}
