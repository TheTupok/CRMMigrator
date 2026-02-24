<?php

namespace App\Service\Export\Result;

class ExportResult
{
	public function __construct(
		private readonly string $message,
		private readonly bool   $error = false,
	) {
	}

	public static function info(string $message): self
	{
		return new self($message, false);
	}

	public static function done(string $message): self
	{
		return new self($message, false);
	}

	public static function error(string $message): self
	{
		return new self($message, true);
	}

	public function getMessage(): string
	{
		return $this->message;
	}

	public function isError(): bool
	{
		return $this->error;
	}

	public static function fromArray(array $data): self
	{
		return new self(
			$data['message'] ?? null,
			$data['error'],
		);
	}
}
