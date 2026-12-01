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
use TYPO3\CMS\Core\Resource\Exception\FolderDoesNotExistException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Takes the download plugins of the old website over (DOWNLOADCENTER-PLAN.md, step 10) and lists for
 * every old plugin what became of it.
 *
 * Product pages get one element «Downloads» with the groups of Figma: the PDFs of the product folder,
 * the technical drawings and the tender text. Other pages get one element «Downloads» per old plugin,
 * with the folder as a group without an entry of its own. The page mapping and what is left out were decided with the client (2026-11-26).
 */
#[AsCommand(
    name: 'sonnentuch:legacy:import-downloads',
    description: 'Creates the download elements from the download plugins of the old website.',
)]
final class LegacyImportDownloadsCommand extends Command
{
    /** Old product page => new product page. */
    private const PRODUCT_PAGES = [
        26 => 7, 28 => 9, 32 => 14, 42 => 23, 43 => 24, 44 => 25, 45 => 26, 46 => 27, 47 => 28, 49 => 17,
        50 => 18, 52 => 89, 54 => 85, 55 => 90, 56 => 91, 57 => 30, 58 => 31, 59 => 32, 78 => 5, 79 => 8,
        97 => 12, 98 => 13, 122 => 15, 131 => 6, 143 => 11,
    ];
    /** Old page => new page, one «Downloads» with a flat folder group per plugin. */
    private const FOLDER_PAGES = [
        39 => 41, 40 => 42, 41 => 43, 86 => 61, 88 => 61, 89 => 62, 91 => 63, 119 => 75, 124 => 59, 125 => 49,
        24 => 92, 60 => 92, 62 => 92,
    ];
    /** New pages with a section per old page: each «Downloads» goes below the section of its old page. */
    private const SECTION_PAGES = [92];
    /** Old page => why its plugins are not taken over. */
    private const LEFT_OUT = [
        5 => 'schon vorhanden: Downloadcenter auf Fachhändlerbereich (65)',
        104 => 'schon vorhanden: Ausschreibungstexte auf Service › Infocenter › Downloads (50)',
        147 => 'gleicher Ordner wie «Über uns», schon auf Sonnentuch AG (61)',
    ];
    private const DRAWINGS_FOLDER = '/downloads/5_DRAWS/';
    private const DRAWING_FORMATS = ['pdf', 'dwg', 'dxf', 'html'];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly StorageRepository $storageRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('connection', null, InputOption::VALUE_REQUIRED, 'TYPO3 database connection of the old website', 'Legacy');
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only list what would be created');
        $this->addOption('page', null, InputOption::VALUE_REQUIRED, 'Only import the plugins of this new page, e.g. one added after the first run');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        $plugins = $this->fetchPlugins((string)$input->getOption('connection'));
        $existingWhere = ['CType' => 'variabel_downloads', 'deleted' => 0];
        if ($input->getOption('page') !== null) {
            $page = (int)$input->getOption('page');
            $plugins = array_values(array_filter(
                $plugins,
                static fn(array $plugin): bool => (self::PRODUCT_PAGES[(int)$plugin['pid']] ?? self::FOLDER_PAGES[(int)$plugin['pid']] ?? null) === $page
            ));
            if ($plugins === []) {
                $io->error(sprintf('No old plugin is mapped to page %d.', $page));
                return Command::FAILURE;
            }
            $existingWhere['pid'] = $page;
        }

        $existing = (int)$this->connectionPool->getConnectionForTable('tt_content')->count('*', 'tt_content', $existingWhere);
        if ($existing > 0 && !$dryRun) {
            $io->error('There are already elements «Downloads». The import only runs once.');
            return Command::FAILURE;
        }

        $report = [];
        $products = [];
        $dataMap = [];
        // Several elements for one page go below each other, in the order of the old pages.
        $lastOnPage = [];
        foreach ($plugins as $plugin) {
            $oldPage = (int)$plugin['pid'];
            $label = sprintf('%d · %s · %s', $plugin['uid'], $plugin['page_title'], $plugin['header']);
            if ((int)$plugin['hidden'] === 1 || (int)$plugin['page_hidden'] === 1) {
                $report[] = [$label, 'gestrichen: auf der alten Seite versteckt'];
            } elseif (isset(self::LEFT_OUT[$oldPage])) {
                $report[] = [$label, self::LEFT_OUT[$oldPage]];
            } elseif ($plugin['identifier'] === null) {
                $report[] = [$label, 'gestrichen: keine Datei gewählt'];
            } elseif (isset(self::PRODUCT_PAGES[$oldPage])) {
                $products[self::PRODUCT_PAGES[$oldPage]][] = $plugin;
            } elseif (isset(self::FOLDER_PAGES[$oldPage])) {
                $newPage = self::FOLDER_PAGES[$oldPage];
                $folder = dirname((string)$plugin['identifier']) . '/';
                $id = 'NEW' . $plugin['uid'];
                $header = $this->header((string)$plugin['header']);
                $position = isset($lastOnPage[$newPage]) ? '-' . $lastOnPage[$newPage] : $this->positionAtEnd($newPage);
                if (in_array($newPage, self::SECTION_PAGES, true)) {
                    $header .= ' ' . $plugin['page_title'];
                    $position = $this->positionAfterSection($newPage, (string)$plugin['page_title']);
                }
                $dataMap['tt_content'][$id] = [
                    'pid' => $position,
                    'CType' => 'variabel_downloads',
                    'colPos' => 0,
                    'header' => $header,
                    'variabel_downloads_groups' => 'NEWflat' . $plugin['uid'],
                ];
                $dataMap['variabel_downloads_groups']['NEWflat' . $plugin['uid']] = [
                    'pid' => $newPage,
                    'title' => $header,
                    'flat' => 1,
                    'source' => 'folder',
                    'folder' => '1:' . $folder,
                    'display' => 'list',
                    'file_types' => 'pdf',
                ];
                $lastOnPage[$newPage] = $id;
                $report[] = [$label, sprintf('«%s» (Ordner ohne eigenen Eintrag) auf Seite %d: %s', $header, $newPage, $folder)];
            } else {
                $report[] = [$label, 'NICHT ZUGEORDNET'];
            }
        }

        foreach ($products as $newPage => $pagePlugins) {
            [$element, $groups, $lines] = $this->productElement($newPage, $pagePlugins);
            $dataMap['tt_content']['NEWproduct' . $newPage] = $element;
            foreach ($groups as $id => $group) {
                $dataMap['variabel_downloads_groups'][$id] = $group['record'];
                if (isset($group['reference'])) {
                    $dataMap['sys_file_reference'][$group['reference']['id']] = $group['reference']['record'];
                }
            }
            $report = [...$report, ...$lines];
        }

        $io->table(['Alt (uid · Seite · Titel)', 'Neu'], $report);
        if (in_array('NICHT ZUGEORDNET', array_column($report, 1), true)) {
            $io->error('Some plugins have no mapping, nothing was created.');
            return Command::FAILURE;
        }
        if ($dryRun) {
            $io->note('Dry run, nothing was created.');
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
        $io->success(sprintf('Created %d elements.', count($dataMap['tt_content'] ?? [])));
        return Command::SUCCESS;
    }

    /**
     * @param list<array<string, mixed>> $plugins
     * @return array{array<string, mixed>, array<string, array{record: array<string, mixed>, reference?: array{id: string, record: array<string, mixed>}}>, list<array{string, string}>}
     */
    private function productElement(int $newPage, array $plugins): array
    {
        $title = $this->pageTitle($newPage);
        $groups = [];
        $lines = [];
        $shown = [];
        // Figma order: product documents, drawings, tender text.
        usort($plugins, static fn(array $a, array $b): int => self::kind($a) <=> self::kind($b));
        foreach ($plugins as $plugin) {
            $label = sprintf('%d · %s · %s', $plugin['uid'], $plugin['page_title'], $plugin['header']);
            $identifier = (string)$plugin['identifier'];
            $id = 'NEWgroup' . $plugin['uid'];
            switch (self::kind($plugin)) {
                case 0:
                    $folder = dirname($identifier) . '/';
                    $pdfs = $this->fileNames($folder, false, ['pdf']);
                    $groupTitle = $this->documentsTitle($pdfs);
                    $groups[$id] = ['record' => ['pid' => $newPage, 'title' => $groupTitle, 'source' => 'folder', 'folder' => '1:' . $folder, 'display' => 'list', 'file_types' => 'pdf']];
                    $lines[] = [$label, sprintf('Downloads auf Seite %d, Gruppe «%s»: %s%s', $newPage, $groupTitle, $folder, $pdfs === [] ? ' (zurzeit leer, ausgeblendet)' : '')];
                    if ($pdfs !== []) {
                        $shown[] = $groupTitle;
                    }
                    break;
                case 1:
                    // As on the old site: the drawings of the product folder below 5_DRAWS, its subfolders as accordion.
                    $folder = self::DRAWINGS_FOLDER . explode('/', substr($identifier, strlen(self::DRAWINGS_FOLDER)))[0] . '/';
                    $drawings = array_filter(
                        $this->fileNames($folder, true, self::DRAWING_FORMATS),
                        static fn(string $name): bool => str_contains($name, '_')
                    );
                    $groups[$id] = ['record' => ['pid' => $newPage, 'title' => 'Technische Zeichnungen', 'source' => 'folder', 'folder' => '1:' . $folder, 'display' => 'drawings', 'file_types' => '']];
                    $lines[] = [$label, sprintf('Downloads auf Seite %d, Gruppe «Technische Zeichnungen»: %s%s', $newPage, $folder, $drawings === [] ? ' (zurzeit leer, ausgeblendet)' : '')];
                    if ($drawings !== []) {
                        $shown[] = 'technische Zeichnungen';
                    }
                    break;
                default:
                    $file = $this->storageRepository->getDefaultStorage()?->getFile($identifier);
                    if (!$file instanceof File) {
                        $lines[] = [$label, sprintf('gestrichen: Datei %s fehlt', $identifier)];
                        break;
                    }
                    $referenceId = 'NEWref' . $plugin['uid'];
                    $groups[$id] = [
                        'record' => ['pid' => $newPage, 'title' => 'Ausschreibungstext', 'source' => 'files', 'files' => $referenceId],
                        // Written as in the folder lists, where «_» stands for a space.
                        'reference' => ['id' => $referenceId, 'record' => ['pid' => $newPage, 'uid_local' => $file->getUid(), 'title' => str_replace('_', ' ', $file->getNameWithoutExtension())]],
                    ];
                    $lines[] = [$label, sprintf('Downloads auf Seite %d, Gruppe «Ausschreibungstext»: %s', $newPage, $identifier)];
                    $shown[] = 'Ausschreibungstext';
            }
        }

        $element = [
            'pid' => $this->positionAfterTechnicalData($newPage),
            'CType' => 'variabel_downloads',
            'colPos' => 0,
            'header' => 'Downloads',
            'bodytext' => $shown === [] ? '' : sprintf('%s zu %s.', $this->enumerate($shown), $title),
            'variabel_downloads_groups' => implode(',', array_keys($groups)),
        ];
        return [$element, $groups, $lines];
    }

    /**
     * 0 product documents, 1 technical drawings, 2 tender text (single file).
     *
     * @param array<string, mixed> $plugin
     */
    private static function kind(array $plugin): int
    {
        if ($plugin['select_key'] === 'datei') {
            return 2;
        }
        return str_starts_with((string)$plugin['identifier'], self::DRAWINGS_FOLDER) ? 1 : 0;
    }

    /**
     * @param list<string> $pdfs
     */
    private function documentsTitle(array $pdfs): string
    {
        $onlyBrochures = $pdfs !== [] && array_filter($pdfs, static fn(string $name): bool => !str_contains($name, 'Prospekt')) === [];
        if (!$onlyBrochures) {
            return 'Dokumente';
        }
        return count($pdfs) > 1 ? 'Prospekte' : 'Prospekt';
    }

    /**
     * @param list<string> $extensions
     * @return list<string>
     */
    private function fileNames(string $folderIdentifier, bool $recursive, array $extensions): array
    {
        try {
            $folder = $this->storageRepository->getDefaultStorage()?->getFolder($folderIdentifier);
        } catch (FolderDoesNotExistException) {
            return [];
        }
        if (!$folder instanceof Folder) {
            return [];
        }
        $names = [];
        foreach ($folder->getFiles(0, 0, Folder::FILTER_MODE_USE_OWN_AND_STORAGE_FILTERS, $recursive) as $file) {
            if (in_array(strtolower($file->getExtension()), $extensions, true)) {
                $names[] = $file->getName();
            }
        }
        return $names;
    }

    /**
     * @param list<string> $parts
     */
    private function enumerate(array $parts): string
    {
        $last = (string)array_pop($parts);
        $text = $parts === [] ? $last : implode(', ', $parts) . ' und ' . $last;
        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }

    private function header(string $header): string
    {
        return $header === 'DOWNLOADS' ? 'Downloads' : $header;
    }

    private function pageTitle(int $page): string
    {
        return (string)$this->connectionPool->getConnectionForTable('pages')
            ->select(['title'], 'pages', ['uid' => $page])->fetchOne();
    }

    /**
     * After «Technical data» as in Figma, at the top if the page has none.
     */
    private function positionAfterTechnicalData(int $page): int
    {
        $uid = $this->connectionPool->getConnectionForTable('tt_content')->select(
            ['uid'],
            'tt_content',
            ['pid' => $page, 'CType' => 'variabel_technicaldata', 'colPos' => 0, 'deleted' => 0, 'sys_language_uid' => 0]
        )->fetchOne();
        return $uid === false ? $page : -(int)$uid;
    }

    private function positionAfterSection(int $page, string $section): int
    {
        $uid = $this->connectionPool->getConnectionForTable('tt_content')->select(
            ['uid'],
            'tt_content',
            ['pid' => $page, 'header' => $section, 'colPos' => 0, 'deleted' => 0, 'sys_language_uid' => 0]
        )->fetchOne();
        return $uid === false ? throw new \RuntimeException(sprintf('Page %d has no section «%s».', $page, $section), 1795700003) : -(int)$uid;
    }

    private function positionAtEnd(int $page): int
    {
        $uid = $this->connectionPool->getConnectionForTable('tt_content')->select(
            ['uid'],
            'tt_content',
            ['pid' => $page, 'colPos' => 0, 'deleted' => 0, 'sys_language_uid' => 0],
            [],
            ['sorting' => 'DESC'],
            1
        )->fetchOne();
        return $uid === false ? $page : -(int)$uid;
    }

    /**
     * The download plugins of the default language, as listed in DOWNLOADCENTER-PLAN.md (appendix).
     *
     * @return list<array<string, mixed>>
     */
    private function fetchPlugins(string $connectionName): array
    {
        $queryBuilder = $this->connectionPool->getConnectionByName($connectionName)->createQueryBuilder();
        $queryBuilder->getRestrictions()->removeAll();
        return $queryBuilder
            ->select('c.uid', 'c.pid', 'c.header', 'c.select_key', 'c.hidden', 'f.identifier')
            ->addSelect('p.title AS page_title', 'p.hidden AS page_hidden')
            ->from('tt_content', 'c')
            ->join('c', 'pages', 'p', 'p.uid = c.pid AND p.deleted = 0')
            ->leftJoin('c', 'sys_file_reference', 'r', 'r.uid = ExtractValue(c.pi_flexform, \'//field[@index="settings.directory"]/value\')')
            ->leftJoin('r', 'sys_file', 'f', 'f.uid = r.uid_local')
            ->where(
                $queryBuilder->expr()->like('c.list_type', $queryBuilder->createNamedParameter('sonnentuchdownloads%')),
                $queryBuilder->expr()->eq('c.deleted', 0),
                $queryBuilder->expr()->eq('c.sys_language_uid', 0),
            )
            ->orderBy('c.pid')
            ->addOrderBy('c.sorting')
            ->executeQuery()
            ->fetchAllAssociative();
    }
}
