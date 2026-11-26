<?php

declare(strict_types=1);

namespace Variabel\Download\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Variabel\Download\DownloadStatistics;

#[AsCommand(
    name: 'download:export',
    description: 'Exports the download statistics of a date range as CSV (semicolon, UTF-8).',
)]
final class ExportCommand extends Command
{
    public function __construct(
        private readonly DownloadStatistics $downloadStatistics,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('from', null, InputOption::VALUE_REQUIRED, 'First day, YYYY-MM-DD');
        $this->addOption('to', null, InputOption::VALUE_REQUIRED, 'Last day (included), YYYY-MM-DD');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $from = DownloadStatistics::parseDay((string)$input->getOption('from'));
        $to = DownloadStatistics::parseDay((string)$input->getOption('to'));
        if ($from === null || $to === null) {
            $output->writeln('<error>Pass --from and --to as YYYY-MM-DD.</error>');
            return Command::FAILURE;
        }

        $stream = fopen('php://output', 'w') ?: throw new \RuntimeException('Cannot write to stdout', 1795700000);
        $this->downloadStatistics->writeCsv($stream, $from, $to);
        fclose($stream);
        return Command::SUCCESS;
    }
}
