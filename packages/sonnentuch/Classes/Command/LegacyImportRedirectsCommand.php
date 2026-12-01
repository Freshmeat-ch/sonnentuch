<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Creates the redirects from the URLs of the old website to the new pages (README, Go-live › Redirects).
 *
 * Old URLs that are already 404 on the live site get none. Sections are found by their header, so the
 * anchors stay right when the content is imported again. Redirects whose source exists are skipped.
 */
#[AsCommand(
    name: 'sonnentuch:legacy:import-redirects',
    description: 'Creates the redirects from the old URLs to the new pages.',
)]
final class LegacyImportRedirectsCommand extends Command
{
    /** Old path => [new page, header of the section on it]. Collected against the live site on 2026-12-01. */
    private const REDIRECTS = [
        '/ausschreibungstexte' => [50],
        '/fachhaendlersuche' => [45],
        '/firma' => [61],
        '/firma/sonnentuch-ag' => [61],
        '/firma/sonnentuch-ag/chronik' => [63],
        '/firma/sonnentuch-ag/fertigung' => [62],
        '/firma/sonnentuch-ag/kontakt-und-anfahrt' => [61, 'Kontakt und Anfahrt'],
        '/firma/sonnentuch-ag/made-in-stgallen' => [61, 'Made in St.Gallen'],
        '/firma/sonnentuch-ag/ueber-uns' => [61, 'Über uns'],
        '/kontakt' => [61, 'Kontakt und Anfahrt'],
        '/offene-stellen' => [59],
        '/offene-stellen/news/getrieberoller' => [31],
        '/offene-stellen/news/matic-impulsschweissanlage' => [64],
        '/offene-stellen/news/motorroller' => [32],
        '/offene-stellen/news/neue-kollektion' => [92, 'Sonnacryl'],
        '/offene-stellen/news/releva' => [15],
        '/offene-stellen/news/rocca-300400' => [64],
        '/offene-stellen/stelleninserate' => [59],
        '/offene-stellen/stelleninserate/produktionsmitarbeiter' => [59],
        '/produkte-und-informationen' => [2],
        '/produkte-und-informationen/antriebe-und-steuerungen' => [40],
        '/produkte-und-informationen/antriebe-und-steuerungen/elero' => [43],
        '/produkte-und-informationen/antriebe-und-steuerungen/somfy' => [41],
        '/produkte-und-informationen/antriebe-und-steuerungen/somfy-io-homecontrolr' => [42],
        '/produkte-und-informationen/endverbraucher/bedienungsanleitung-fuer-endverbraucher' => [49],
        '/produkte-und-informationen/fassadenmarkisen' => [22],
        '/produkte-und-informationen/fassadenmarkisen/fara' => [23],
        '/produkte-und-informationen/fassadenmarkisen/lero' => [24],
        '/produkte-und-informationen/fassadenmarkisen/lero-zip-130-ii' => [25],
        '/produkte-und-informationen/fassadenmarkisen/lerotec' => [26],
        '/produkte-und-informationen/fassadenmarkisen/typ-f' => [28],
        '/produkte-und-informationen/fassadenmarkisen/typ-s' => [27],
        '/produkte-und-informationen/gelenkarmmarkisen' => [4],
        '/produkte-und-informationen/gelenkarmmarkisen/comfort' => [7],
        '/produkte-und-informationen/gelenkarmmarkisen/comfort-duo-sitzplatz' => [8],
        '/produkte-und-informationen/gelenkarmmarkisen/normara' => [5],
        '/produkte-und-informationen/gelenkarmmarkisen/varietta' => [9],
        '/produkte-und-informationen/gelenkarmmarkisen/wandara' => [6],
        '/produkte-und-informationen/innenbeschattungen' => [49],
        '/produkte-und-informationen/kassettenmarkisen' => [4],
        '/produkte-und-informationen/kassettenmarkisen/calmina-250' => [11],
        '/produkte-und-informationen/kassettenmarkisen/excellino' => [14],
        '/produkte-und-informationen/kassettenmarkisen/releva' => [15],
        '/produkte-und-informationen/kassettenmarkisen/rocca-300' => [12],
        '/produkte-und-informationen/kassettenmarkisen/rocca-400' => [13],
        '/produkte-und-informationen/spezialprodukte' => [34],
        '/produkte-und-informationen/spezialprodukte/alu-springrollo' => [30],
        '/produkte-und-informationen/spezialprodukte/getrieberoller' => [31],
        '/produkte-und-informationen/spezialprodukte/korbmarkisen' => [85],
        '/produkte-und-informationen/spezialprodukte/motorroller' => [32],
        '/produkte-und-informationen/spezialprodukte/sonn-roll' => [89],
        '/produkte-und-informationen/spezialprodukte/sonnenschirme' => [90],
        '/produkte-und-informationen/spezialprodukte/wandklappschirm' => [91],
        '/produkte-und-informationen/stoffe-und-dessins' => [92],
        '/produkte-und-informationen/stoffe-und-dessins/beschriftungen' => [92, 'Beschriftungen'],
        '/produkte-und-informationen/stoffe-und-dessins/sonnacryl' => [92, 'Sonnacryl'],
        '/produkte-und-informationen/stoffe-und-dessins/sonnplus' => [92, 'Sonnplus'],
        '/produkte-und-informationen/stoffe-und-dessins/stoffgenerator' => [46],
        '/produkte-und-informationen/wintergaerten-und-terrassen' => [16],
        '/produkte-und-informationen/wintergaerten-und-terrassen/sonnara-2000' => [17],
        '/produkte-und-informationen/wintergaerten-und-terrassen/sonnara-2600' => [18],
        '/rechtlichesagb' => [75],
        '/rechtlichesagb/agb' => [75],
        '/rechtlichesagb/datenschutz' => [74],
        '/rechtlichesagb/impressum' => [73],
        '/sitemap' => [1],
        '/firma/sonnentuch-ag/ueber-uns-1' => [61, 'Made in St.Gallen'],
        '/news-und-stellen' => [59],
        '/news-und-stellen/stelleninserate' => [59],
        '/news-und-stellen/stelleninserate/produktionsmitarbeiter' => [59],
        '/news-und-stellen/news/getrieberoller' => [31],
        '/news-und-stellen/news/motorroller' => [32],
        '/news-und-stellen/news/releva' => [15],
        '/news-und-stellen/news/neue-kollektion' => [92, 'Sonnacryl'],
        '/news-und-stellen/news/matic-impulsschweissanlage' => [64],
        '/news-und-stellen/news/rocca-300400' => [64],
        '/produkte-und-informationen/bedienungsanleitung-fuer-endverbraucher' => [49],
        '/produkte-und-informationen/kassettenmarkisen/rocca-300-1' => [11],
        '/produkte/stoffe-und-dessins/stoffgenerator/' => [46],
    ];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only list what would be created');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');

        $dataMap = [];
        $report = [];
        $errors = [];
        foreach (self::REDIRECTS as $path => $target) {
            $page = $target[0];
            $section = $target[1] ?? null;
            if ($this->redirectExists($path)) {
                $report[] = [$path, 'übersprungen: Redirect besteht schon'];
                continue;
            }
            if (!$this->pageExists($page)) {
                $errors[] = sprintf('%s: page %d does not exist', $path, $page);
                continue;
            }
            $link = 't3://page?uid=' . $page;
            if ($section !== null) {
                $element = $this->sectionElement($page, $section);
                if ($element === null) {
                    $errors[] = sprintf('%s: page %d has no section «%s»', $path, $page, $section);
                    continue;
                }
                $link .= '#c' . $element;
            }
            $dataMap['sys_redirect']['NEW' . count($report)] = [
                'pid' => 0,
                'source_host' => '*',
                'source_path' => $path,
                'target' => $link,
                'target_statuscode' => 301,
            ];
            $report[] = [$path, $link];
        }

        $io->table(['Alte URL', 'Ziel'], $report);
        if ($errors !== []) {
            $io->error(['Some targets are missing, nothing was created:', ...$errors]);
            return Command::FAILURE;
        }
        if ($dryRun) {
            $io->note('Dry run, nothing was created.');
            return Command::SUCCESS;
        }
        if ($dataMap === []) {
            $io->success('All redirects exist already.');
            return Command::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($dataMap, []);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            $io->error(['DataHandler reported errors:', ...$dataHandler->errorLog]);
            return Command::FAILURE;
        }
        $io->success(sprintf('Created %d redirects.', count($dataMap['sys_redirect'])));
        return Command::SUCCESS;
    }

    private function redirectExists(string $path): bool
    {
        return $this->connectionPool->getConnectionForTable('sys_redirect')
            ->count('uid', 'sys_redirect', ['source_path' => $path, 'deleted' => 0]) > 0;
    }

    private function pageExists(int $page): bool
    {
        return $this->connectionPool->getConnectionForTable('pages')
            ->count('uid', 'pages', ['uid' => $page, 'deleted' => 0]) > 0;
    }

    private function sectionElement(int $page, string $header): ?int
    {
        $uid = $this->connectionPool->getConnectionForTable('tt_content')->select(
            ['uid'],
            'tt_content',
            ['pid' => $page, 'header' => $header, 'colPos' => 0, 'deleted' => 0, 'sys_language_uid' => 0]
        )->fetchOne();
        return $uid === false ? null : (int)$uid;
    }
}
