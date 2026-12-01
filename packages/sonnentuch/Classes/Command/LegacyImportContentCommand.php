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
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Takes the texts and images of the old content pages over; their downloads came with sonnentuch:legacy:import-downloads.
 *
 * Per new page: a page head with the first banner image of the old page, then per old page its text and gallery
 * (one image goes next to the text), above the downloads. Google Maps iframes stay HTML elements, each after its address.
 */
#[AsCommand(
    name: 'sonnentuch:legacy:import-content',
    description: 'Creates text, image and page head elements from the content of the old website.',
)]
final class LegacyImportContentCommand extends Command
{
    /** New page => old pages, in the order they appear on it. Same mapping as the downloads. */
    private const PAGES = [
        41 => [39], 42 => [40], 43 => [41], 49 => [125], 59 => [124], 61 => [86, 147, 88], 62 => [89], 63 => [91],
        73 => [10], 74 => [117], 75 => [119], 92 => [60, 62, 24],
    ];
    /** Pages whose placeholder elements (text, text with image, gallery) the old content replaces. */
    private const PLACEHOLDER_PAGES = [62];
    private const PLACEHOLDER_TYPES = ['variabel_text', 'variabel_textimage', 'variabel_gallery'];
    /** New pages whose texts get all images of their gallery beside them instead of a gallery below. */
    private const IMAGES_BESIDE_TEXT = [92];
    /** Old page => new page, for links in the texts. */
    private const LINKED_PAGES = [7 => 45];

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
        $this->addOption('page', null, InputOption::VALUE_REQUIRED, 'Only import this new page, e.g. one added after the first run');
        $this->addOption('old-page', null, InputOption::VALUE_REQUIRED, 'Only append this old page to its new page, e.g. one added to a page already imported');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        $connection = (string)$input->getOption('connection');
        $pages = self::PAGES;
        if ($input->getOption('page') !== null) {
            $page = (int)$input->getOption('page');
            if (!isset(self::PAGES[$page])) {
                $io->error(sprintf('Page %d is not in the mapping.', $page));
                return Command::FAILURE;
            }
            $pages = [$page => self::PAGES[$page]];
        }
        $append = null;
        if ($input->getOption('old-page') !== null) {
            $oldPage = (int)$input->getOption('old-page');
            $newPage = array_find_key(self::PAGES, static fn(array $oldPages): bool => in_array($oldPage, $oldPages, true));
            if ($newPage === null) {
                $io->error(sprintf('Old page %d is not in the mapping.', $oldPage));
                return Command::FAILURE;
            }
            $section = $this->oldPageTitle($connection, $oldPage);
            if ($this->elementWithHeader($newPage, $section) !== null) {
                $io->error(sprintf('Page %d already has a section «%s», the import only runs once.', $newPage, $section));
                return Command::FAILURE;
            }
            $pages = [$newPage => [$oldPage]];
            $append = $this->lastElement($newPage);
        }

        $blocking = $append === null ? $this->blockingElements(array_keys($pages)) : [];
        if ($blocking !== []) {
            $io->error(['The target pages already have content besides downloads, the import only runs once:', ...$blocking]);
            return Command::FAILURE;
        }

        $dataMap = [];
        $commandMap = [];
        $report = [];
        $missingFiles = [];
        foreach ($pages as $newPage => $oldPages) {
            $previous = $append;
            $add = function (string $id, array $record, string $line) use (&$dataMap, &$previous, &$report, $newPage): void {
                // The first element goes to the top of the page, above the downloads; the others follow it.
                $dataMap['tt_content'][$id] = ['pid' => $previous === null ? $newPage : '-' . $previous, 'colPos' => 0, ...$record];
                $previous = $id;
                $report[] = [(string)$newPage, $line];
            };
            $references = function (array $files, string $prefix) use (&$dataMap, &$missingFiles, $newPage): string {
                $ids = [];
                foreach ($files as $index => $reference) {
                    $storage = $this->storageRepository->getDefaultStorage();
                    $identifier = (string)$reference['identifier'];
                    $file = $storage?->hasFile($identifier) ? $storage->getFile($identifier) : null;
                    if (!$file instanceof File) {
                        $missingFiles[] = (string)$reference['identifier'];
                        continue;
                    }
                    // No underscore: the relation list reads «NEWabc_1» as table «NEWabc», uid 1.
                    $id = $prefix . 'n' . $index;
                    $dataMap['sys_file_reference'][$id] = [
                        'pid' => $newPage,
                        'uid_local' => $file->getUid(),
                        'alternative' => (string)$reference['alternative'],
                        'title' => (string)$reference['title'],
                        'description' => (string)$reference['description'],
                    ];
                    $ids[] = $id;
                }
                return implode(',', $ids);
            };

            if ($append === null) {
                $banner = $this->images($connection, $oldPages[0], 'dce_dceuid6');
                if ($banner === []) {
                    $io->error(sprintf('Old page %d has no banner image for the page head.', $oldPages[0]));
                    return Command::FAILURE;
                }
                $add('NEWhead' . $newPage, [
                    'CType' => 'variabel_pagehead',
                    'header' => $this->pageTitle($newPage),
                    'image' => $references([$banner[0]], 'NEWheadimage' . $newPage),
                ], sprintf('Seitenkopf mit Bild %s', $banner[0]['identifier']));
            }

            foreach ($oldPages as $oldPage) {
                $texts = $this->texts($connection, $oldPage);
                $maps = $this->elements($connection, $oldPage, ['html']);
                $gallery = $this->images($connection, $oldPage, 'dce_dceuid8');
                $imagesBesideText = count($gallery) === 1 || ($gallery !== [] && in_array($newPage, self::IMAGES_BESIDE_TEXT, true));
                // The addresses are separated by rules; each map belongs to the address before it.
                $parts = $maps === [] ? $texts : (preg_split('#\s*<hr />\s*#', implode('', $texts)) ?: []);
                $header = count(self::PAGES[$newPage]) > 1 ? $this->oldPageTitle($connection, $oldPage) : '';
                foreach ($parts as $index => $bodytext) {
                    $id = sprintf('NEWtext%d_%d', $oldPage, $index);
                    $record = ['CType' => 'variabel_text', 'header' => $index === 0 ? $header : '', 'bodytext' => $bodytext];
                    $line = sprintf('Text aus alter Seite %d', $oldPage);
                    if ($index === 0 && count($gallery) === 1) {
                        $record = [...$record, 'CType' => 'variabel_textimage', 'image' => $references($gallery, 'NEWimage' . $oldPage)];
                        $line = sprintf('Text mit Bild %s aus alter Seite %d', $gallery[0]['identifier'], $oldPage);
                    } elseif ($index === 0 && $imagesBesideText) {
                        // Narrow column with lightbox, as for several images beside a text on «Über uns».
                        $record = [
                            ...$record,
                            'CType' => 'variabel_textimage',
                            'image' => $references($gallery, 'NEWimage' . $oldPage),
                            'variabel_textimage_lightbox' => 1,
                            'variabel_textimage_image_width' => '33',
                        ];
                        $line = sprintf('Text mit %d Bildern aus alter Seite %d', count($gallery), $oldPage);
                    }
                    $add($id, $record, $line);
                    if (isset($maps[$index])) {
                        $iframe = (string)$maps[$index]['bodytext'];
                        if (!preg_match('#<iframe\b[^>]*\bsrc="([^"]+)"#i', $iframe, $src)) {
                            $io->error(sprintf('Old map %d is no iframe: %s', $maps[$index]['uid'], $iframe));
                            return Command::FAILURE;
                        }
                        preg_match('#\bheight="(\d+)"#i', $iframe, $height);
                        $add('NEWmap' . $maps[$index]['uid'], [
                            'CType' => 'variabel_iframe',
                            'header' => 'Karte ' . strip_tags(explode('<br', $bodytext)[0]),
                            'variabel_iframe_url' => html_entity_decode($src[1]),
                            'variabel_iframe_height' => (int)($height[1] ?? 350),
                        ], sprintf('Karte (Iframe) aus alter Seite %d', $oldPage));
                    }
                }
                if (!$imagesBesideText && count($gallery) > 1) {
                    $add('NEWgallery' . $oldPage, [
                        'CType' => 'variabel_gallery',
                        'image' => $references($gallery, 'NEWgalleryimage' . $oldPage),
                    ], sprintf('Galerie mit %d Bildern aus alter Seite %d', count($gallery), $oldPage));
                }
            }
        }

        foreach ($this->placeholders(array_keys($pages)) as $placeholder) {
            $commandMap['tt_content'][$placeholder['uid']]['delete'] = 1;
            $report[] = [(string)$placeholder['pid'], sprintf('Platzhalter gelöscht: %d «%s»', $placeholder['uid'], $placeholder['header'])];
        }

        $io->table(['Neue Seite', 'Element'], $report);
        if ($missingFiles !== []) {
            $io->error(['These files are missing in fileadmin, copy them from the old website first:', ...array_unique($missingFiles)]);
            return Command::FAILURE;
        }
        if ($dryRun) {
            $io->note('Dry run, nothing was created.');
            return Command::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($dataMap, $commandMap);
        $dataHandler->process_datamap();
        $dataHandler->process_cmdmap();
        if ($dataHandler->errorLog !== []) {
            $io->error(['DataHandler reported errors:', ...$dataHandler->errorLog]);
            return Command::FAILURE;
        }
        $io->success(sprintf('Created %d elements, deleted %d placeholders.', count($dataMap['tt_content']), count($commandMap['tt_content'] ?? [])));
        return Command::SUCCESS;
    }

    /**
     * Elements on the target pages other than downloads and the placeholders to replace.
     *
     * @param list<int> $pages
     * @return list<string>
     */
    private function blockingElements(array $pages): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $rows = $queryBuilder
            ->select('uid', 'pid', 'CType')
            ->from('tt_content')
            ->where(
                $queryBuilder->expr()->in('pid', $pages),
                $queryBuilder->expr()->neq('CType', $queryBuilder->createNamedParameter('variabel_downloads')),
            )
            ->executeQuery()
            ->fetchAllAssociative();
        $placeholderUids = array_column($this->placeholders($pages), 'uid');
        return array_values(array_map(
            static fn(array $row): string => sprintf('page %d, element %d (%s)', $row['pid'], $row['uid'], $row['CType']),
            array_filter($rows, static fn(array $row): bool => !in_array($row['uid'], $placeholderUids, true))
        ));
    }

    /**
     * @param list<int> $pages
     * @return list<array<string, mixed>>
     */
    private function placeholders(array $pages): array
    {
        $placeholderPages = array_values(array_intersect(self::PLACEHOLDER_PAGES, $pages));
        if ($placeholderPages === []) {
            return [];
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tt_content');
        return $queryBuilder
            ->select('uid', 'pid', 'header')
            ->from('tt_content')
            ->where(
                $queryBuilder->expr()->in('pid', $placeholderPages),
                $queryBuilder->expr()->in('CType', $queryBuilder->createNamedParameter(self::PLACEHOLDER_TYPES, Connection::PARAM_STR_ARRAY)),
            )
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();
    }

    /**
     * The non-empty texts of an old page, cleaned for the new RTE.
     *
     * @return list<string>
     */
    private function texts(string $connection, int $oldPage): array
    {
        $texts = [];
        foreach ($this->elements($connection, $oldPage, ['text', 'textpic']) as $element) {
            $text = $this->cleanText((string)$element['bodytext']);
            if ($text !== '') {
                $texts[] = $text;
            }
        }
        return $texts;
    }

    private function cleanText(string $html): string
    {
        $html = trim(str_replace(["\r\n", '<b>', '</b>'], ["\n", '<strong>', '</strong>'], $html));
        // Fertigung has no paragraphs, only lines with a bold title after a line break.
        if (!str_starts_with($html, '<')) {
            $html = '<p>' . preg_replace('#\s*<br />\s*<strong>(.*?)(<br />)?</strong>\s*#', '</p><p><strong>$1</strong><br />', $html) . '</p>';
        }
        $replacements = [
            // Empty lines between blocks become paragraphs.
            '#<br />(\s|&nbsp;)*<br />\s*#' => '</p><p>',
            '#(\s*<br />)?(\s|&nbsp;)*&nbsp;\s*(</p>|</li>|</strong>)#' => '$3',
            '#&nbsp;(\s|&nbsp;)*#' => ' ',
            '#\s*title="Opens internal link in current window"#' => '',
            '#<a class="[^"]*"#' => '<a',
            // The page head is the only h1.
            '#<(/?)h1>#' => '<$1h2>',
            '#<p>\s*</p>\s*#' => '',
        ];
        $html = preg_replace(array_keys($replacements), array_values($replacements), $html) ?? $html;
        return trim(preg_replace_callback(
            '#t3://page\?uid=(\d+)#',
            static fn(array $match): string => 't3://page?uid=' . (self::LINKED_PAGES[(int)$match[1]] ?? throw new \RuntimeException('No new page for link to old page ' . $match[1], 1795700001)),
            $html
        ) ?? $html);
    }

    /**
     * Visible images of the first visible element of this type on an old page.
     *
     * @return list<array<string, mixed>>
     */
    private function images(string $connection, int $oldPage, string $cType): array
    {
        $element = $this->elements($connection, $oldPage, [$cType])[0] ?? null;
        if ($element === null) {
            return [];
        }
        $queryBuilder = $this->connectionPool->getConnectionByName($connection)->createQueryBuilder();
        $queryBuilder->getRestrictions()->removeAll();
        return $queryBuilder
            ->select('f.identifier', 'r.alternative', 'r.title', 'r.description')
            ->from('sys_file_reference', 'r')
            ->join('r', 'sys_file', 'f', 'f.uid = r.uid_local')
            ->where(
                $queryBuilder->expr()->eq('r.tablenames', $queryBuilder->createNamedParameter('tt_content')),
                $queryBuilder->expr()->eq('r.uid_foreign', (int)$element['uid']),
                $queryBuilder->expr()->eq('r.deleted', 0),
                $queryBuilder->expr()->eq('r.hidden', 0),
            )
            ->orderBy('r.sorting_foreign')
            ->executeQuery()
            ->fetchAllAssociative();
    }

    /**
     * Visible elements of the default language on an old page.
     *
     * @param list<string> $cTypes
     * @return list<array<string, mixed>>
     */
    private function elements(string $connection, int $oldPage, array $cTypes): array
    {
        $queryBuilder = $this->connectionPool->getConnectionByName($connection)->createQueryBuilder();
        $queryBuilder->getRestrictions()->removeAll();
        return $queryBuilder
            ->select('uid', 'bodytext')
            ->from('tt_content')
            ->where(
                $queryBuilder->expr()->eq('pid', $oldPage),
                $queryBuilder->expr()->in('CType', $queryBuilder->createNamedParameter($cTypes, Connection::PARAM_STR_ARRAY)),
                $queryBuilder->expr()->eq('deleted', 0),
                $queryBuilder->expr()->eq('hidden', 0),
                $queryBuilder->expr()->eq('sys_language_uid', 0),
            )
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();
    }

    private function elementWithHeader(int $page, string $header): ?int
    {
        $uid = $this->connectionPool->getConnectionForTable('tt_content')->select(
            ['uid'],
            'tt_content',
            ['pid' => $page, 'header' => $header, 'colPos' => 0, 'deleted' => 0, 'sys_language_uid' => 0]
        )->fetchOne();
        return $uid === false ? null : (int)$uid;
    }

    private function lastElement(int $page): string
    {
        $uid = $this->connectionPool->getConnectionForTable('tt_content')->select(
            ['uid'],
            'tt_content',
            ['pid' => $page, 'colPos' => 0, 'deleted' => 0, 'sys_language_uid' => 0],
            [],
            ['sorting' => 'DESC'],
            1
        )->fetchOne();
        return $uid === false ? throw new \RuntimeException(sprintf('Page %d has no elements to append to.', $page), 1795700002) : (string)$uid;
    }

    private function oldPageTitle(string $connection, int $oldPage): string
    {
        return (string)$this->connectionPool->getConnectionByName($connection)
            ->select(['title'], 'pages', ['uid' => $oldPage])->fetchOne();
    }

    private function pageTitle(int $page): string
    {
        return (string)$this->connectionPool->getConnectionForTable('pages')
            ->select(['title'], 'pages', ['uid' => $page])->fetchOne();
    }
}
