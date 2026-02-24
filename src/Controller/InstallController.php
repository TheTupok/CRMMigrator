<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Views\Twig;

class InstallController
{
	public function __construct(
		private readonly Twig $view,
		private readonly Connection $connection
	) {
	}

	public function index(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
	{
		$domainId =
			$this->connection->createQueryBuilder()
				->select('d.id')
				->from('domain', 'd')
				->where('d.domain = :domainName')
				->setParameter('domainName', $request->getQueryParams()['DOMAIN'])
				->fetchOne()
		;

		$domainFields = [
			'domain'        => $request->getQueryParams()['DOMAIN'],
			'access_token'  => $request->getParsedBody()['AUTH_ID'],
			'refresh_token' => $request->getParsedBody()['REFRESH_ID']
		];

		if ($domainId) {
			$this->connection->update('domain', $domainFields, ['id' => $domainId]);
		} else {
			$this->connection->insert('domain', $domainFields);
		}

		return $this->view->render($response, 'install.html.twig');
	}
}