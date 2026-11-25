<?php

declare(strict_types=1);

namespace Variabel\Download\ViewHelpers;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;
use Variabel\Download\Middleware\DownloadRoute;

/**
 * URL of a file in fileadmin/downloads/; direct links there are blocked by the web server.
 *
 * <a href="{dl:downloadUri(file: file)}">…</a>
 */
#[Autoconfigure(public: true)]
final class DownloadUriViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('file', FileInterface::class, 'File or file reference', true);
    }

    public function render(): string
    {
        return DownloadRoute::uriFor($this->arguments['file']);
    }
}
