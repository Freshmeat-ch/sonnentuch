<?php

declare(strict_types=1);

namespace Variabel\Download\ViewHelpers;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;
use Variabel\Download\DownloadName;

/**
 * Reads a folder below fileadmin/downloads/ as a tree for the folder downloads element: the files of
 * the folder and its subfolders, each with its files and subfolders. Editors maintain the downloads
 * through the folder structure, so the tree mirrors it. Folders without matching files are left out.
 *
 * <dl:folderDownloads folder="{data.folder}" fileTypes="{data.file_types}" as="tree">…</dl:folderDownloads>
 *
 * @phpstan-type Entry array{file: File, title: string, extension: string}
 * @phpstan-type Node array{key: string, title: string, files: list<Entry>, folders: list<array<string, mixed>>}
 */
#[Autoconfigure(public: true)]
final class FolderDownloadsViewHelper extends AbstractViewHelper
{
    protected $escapeOutput = false;

    public function initializeArguments(): void
    {
        $this->registerArgument('folder', Folder::class, 'Folder whose content is shown', false, null);
        $this->registerArgument('fileTypes', 'string', 'Comma-separated file extensions to show, empty for all', false, '');
        $this->registerArgument('as', 'string', 'Variable name for the tree', false, 'tree');
    }

    public function render(): string
    {
        $folder = $this->arguments['folder'];
        $fileTypes = GeneralUtility::trimExplode(',', strtolower((string)$this->arguments['fileTypes']), true);
        $tree = $folder instanceof Folder ? $this->readFolder($folder, $fileTypes) : null;

        // Fluid sets the context before render(), the property is only nullable for construction.
        assert($this->renderingContext !== null);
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
    private function readFolder(Folder $folder, array $fileTypes): ?array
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

        $folders = [];
        foreach ($this->sortLikeOldSite($folder->getSubfolders()) as $subfolder) {
            $node = $this->readFolder($subfolder, $fileTypes);
            if ($node !== null) {
                $folders[] = $node;
            }
        }

        if ($files === [] && $folders === []) {
            return null;
        }
        return [
            // Groups the accordion entries of one level, see accordion.js.
            'key' => substr(md5($folder->getCombinedIdentifier()), 0, 8),
            'title' => DownloadName::fromName($folder->getName()),
            'files' => $files,
            'folders' => $folders,
        ];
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
