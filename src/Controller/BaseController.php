<?php

namespace App\Controller;

use Psr\Http\Message\ResponseInterface;

abstract class BaseController
{
	protected function ok(ResponseInterface $response, array $data = [], int $status = 200): ResponseInterface
	{
		return $this->json($response, ['success' => true] + $data, $status);
	}

	protected function error(ResponseInterface $response, string $message, int $status = 500): ResponseInterface
	{
		return $this->json($response, [
			'success' => false,
			'message' => $message
		], $status);
	}

	protected function json(ResponseInterface $response, array $data, int $status = 200): ResponseInterface
	{
		$payload = json_encode($data, JSON_UNESCAPED_UNICODE);

		$response->getBody()->write($payload);

		return $response
			->withHeader('Content-Type', 'application/json')
			->withStatus($status)
		;
	}
}
