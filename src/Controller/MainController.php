<?php

namespace App\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Views\Twig;
use App\Service\Bitrix\BitrixClientFactory;

class MainController
{
	public function __construct(
		private readonly Twig            $view,
		private readonly BitrixClientFactory $bitrixClientFactory
	) {
	}

	public function index(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
	{
		return $this->view->render($response, 'index.html.twig');
	}
}