<?php

declare(strict_types=1);

namespace Variabel\Download\ViewHelpers;

use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Cache\CacheDataCollector;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;
use Variabel\Download\DownloadName;

/**
 * Reads a folder below fileadmin/downloads/ as a tree for the folder groups of «Downloads»: the files of
 * the folder and its subfolders, each with its files and subfolders. Editors maintain the downloads
 * through the folder structure, so the tree mirrors it. Folders without matching files are left out.
 *
 * With drawings, the files of one drawing («Z 9201-00046_Lero IV.pdf/.dwg/.dxf/.png», «… 3d.html»)
 * become one entry with the PNG as preview, as in fileadmin/downloads/5_DRAWS/.
 *
 * <dl:folderDownloads folder="{group.folder}" fileTypes="{group.file_types}" drawings="0" as="tree">…</dl:folderDownloads>
 *
 * @phpstan-type Entry array{file: File, title: string, extension: string}
 * @phpstan-type Drawing array{title: string, preview: File|null, formats: array<string, File>}
 * @phpstan-type Node array{key: string, title: string, files: list<Entry>, drawings: list<Drawing>, folders: list<array<string, mixed>>}
 */
#[Autoconfigure(public: true)]
final class FolderDownloadsViewHelper extends AbstractViewHelper
{
    /** Extension => button label, in button order; other files of a drawing (.sldasm …) have no button. */
    private const DRAWING_FORMATS = ['pdf' => 'pdf', 'dwg' => 'dwg', 'dxf' => 'dxf', 'html' => '3d'];
    private const DRAWING_PREVIEW = 'png';
    /**
     * Files uploaded by SFTP appear once the page cache runs out; the same rhythm as the scheduler task
     * that indexes fileadmin.
     */
    private const CACHE_LIFETIME = 900;

    protected $escapeOutput = false;

    public function initializeArguments(): void
    {
        $this->registerArgument('folder', Folder::class, 'Folder whose content is shown', false, null);
        $this->registerArgument('fileTypes', 'string', 'Comma-separated file extensions to show, empty for all', false, '');
        $this->registerArgument('drawings', 'bool', 'Group the files into technical drawings, file types are ignored', false, false);
        $this->registerArgument('as', 'string', 'Variable name for the tree', false, 'tree');
    }

    public function render(): string
    {
        $folder = $this->arguments['folder'];
        $fileTypes = GeneralUtility::trimExplode(',', strtolower((string)$this->arguments['fileTypes']), true);
        $tree = $folder instanceof Folder ? $this->readFolder($folder, $fileTypes, (bool)$this->arguments['drawings']) : null;

        // Fluid sets the context before render(), the property is only nullable for construction.
        assert($this->renderingContext !== null);
        $request = $this->renderingContext->getAttribute(ServerRequestInterface::class);
        $cacheCollector = $request->getAttribute('frontend.cache.collector');
        if ($cacheCollector instanceof CacheDataCollector) {
            $cacheCollector->restrictMaximumLifetime(self::CACHE_LIFETIME);
        }
        $variables = $this->renderingContext->getVariableProvider();
        $variables->add($this->arguments['as'], $tree);
        $content = (string)$this->renderChildren();
        $variables->remove($this->arguments['as']);
        return $content;
    }

    /**
     * @param list<string> $fileTypes
     * @return Node|null null if neither the folder nor a subfolder has a matching file
     */
    private function readFolder(Folder $folder, array $fileTypes, bool $drawings): ?array
    {
        $files = [];
        $drawingList = [];
        if ($drawings) {
            $drawingList = $this->readDrawings($folder);
        } else {
            $files = $this->readFiles($folder, $fileTypes);
        }

        $folders = [];
        foreach ($this->sortLikeOldSite($folder->getSubfolders()) as $subfolder) {
            $node = $this->readFolder($subfolder, $fileTypes, $drawings);
            if ($node !== null) {
                $folders[] = $node;
            }
        }
        if ($drawings) {
            // The old site sorted drawing folders by the shown name: «Lero II» before «Lero III Gas».
            usort($folders, static fn(array $a, array $b): int => strcmp($a['title'], $b['title']));
        }

        if ($files === [] && $drawingList === [] && $folders === []) {
            return null;
        }
        return [
            // Groups the accordion entries of one level, see accordion.js.
            'key' => substr(md5($folder->getCombinedIdentifier()), 0, 8),
            'title' => $drawings ? self::drawingFolderTitle($folder->getName()) : DownloadName::fromName($folder->getName()),
            'files' => $files,
            'drawings' => $drawingList,
            'folders' => $folders,
        ];
    }

    /**
     * @param list<string> $fileTypes
     * @return list<Entry>
     */
    private function readFiles(Folder $folder, array $fileTypes): array
    {
        $files = [];
        foreach ($this->sortLikeOldSite($folder->getFiles()) as $file) {
            if ($fileTypes !== [] && !in_array(strtolower($file->getExtension()), $fileTypes, true)) {
                continue;
            }
            $title = (string)$file->getProperty('title');
            $files[] = [
                'file' => $file,
                'title' => $title !== '' ? $title : DownloadName::fromName($file->getNameWithoutExtension()),
                'extension' => $file->getExtension(),
            ];
        }
        return $files;
    }

    /**
     * Files with the same name form a drawing, ordered by that name like the old site. As there, a
     * drawing needs a number before «_», which leaves out placeholders like «index.html». A drawing
     * without any format to download (only a preview or CAD sources) is left out too.
     *
     * @return list<Drawing>
     */
    private function readDrawings(Folder $folder): array
    {
        $groups = [];
        foreach ($folder->getFiles() as $file) {
            if (!str_contains($file->getName(), '_')) {
                continue;
            }
            $groups[$file->getNameWithoutExtension()][strtolower($file->getExtension())] = $file;
        }
        // Keys like «0815» would become integers, keep them strings for strcmp().
        $names = array_map(strval(...), array_keys($groups));
        usort($names, strcmp(...));

        $drawings = [];
        foreach ($names as $name) {
            $formats = [];
            foreach (self::DRAWING_FORMATS as $extension => $label) {
                if (isset($groups[$name][$extension])) {
                    $formats[$label] = $groups[$name][$extension];
                }
            }
            if ($formats === []) {
                continue;
            }
            $drawings[] = [
                'title' => self::drawingTitle($name),
                'preview' => $groups[$name][self::DRAWING_PREVIEW] ?? null,
                'formats' => $formats,
            ];
        }
        return $drawings;
    }

    /**
     * «Z 9201-00046 A_Lero IV» → «Lero IV»: the drawing number before the first «_» is not shown,
     * as on the old site.
     */
    private static function drawingTitle(string $name): string
    {
        return trim(str_replace('_', ' ', explode('_', $name, 2)[1]));
    }

    /**
     * «Lero III Gas_10.0903» → «Lero III Gas»: the article number after the first «_» is not shown.
     */
    private static function drawingFolderTitle(string $name): string
    {
        return trim(explode('_', $name, 2)[0]);
    }

    /**
     * Same order as the old site, which editors steer with prefixes: files in natural order
     * («2_» before «10_»), folders character by character («LERO ZIP» before «LEROTEC»); both with
     * capitals first («BEST_WKS» before «BEST_Wandara»). FAL ignores case, which reorders 27 folders.
     *
     * @template T of File|Folder
     * @param array<T> $items
     * @return list<T>
     */
    private function sortLikeOldSite(array $items): array
    {
        $items = array_values($items);
        usort($items, static fn(File|Folder $a, File|Folder $b): int => $a instanceof File
            ? strnatcmp($a->getName(), $b->getName())
            : strcmp($a->getName(), $b->getName()));
        return $items;
    }
}
