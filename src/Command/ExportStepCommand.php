<?php

namespace App\Command;

use App\Service\Export\ExportService;
use App\Service\Export\Result\ExportResult;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

class ExportStepCommand extends Command
{
	public function __construct(
		private readonly ExportService $exportService,
		private readonly LoggerInterface $logger
	) {
		parent::__construct();
	}

	protected function configure()
	{
		$this
			->setName('export:step')
			->setDescription('Executes one step of the export worker')
		;
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$result = $this->exportService->runStep();

		if (!$result->getMessage()) {
			return Command::SUCCESS;
		}

		$output->writeln($result->getMessage());

		return $result->isError() ? Command::FAILURE : Command::SUCCESS;
	}
}
