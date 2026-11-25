<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Resource\Exception\FileDoesNotExistException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Frontend\Controller\ErrorController;

/**
 * Serves files from fileadmin/downloads/ at /download/{uid}/{name}. The web server blocks direct
 * access to that folder (public/.htaccess), so this is the only way in. The name in the URL is
 * for people and search engines, the uid decides.
 */
final readonly class DownloadRoute implements MiddlewareInterface
{
    private const PATH_PATTERN = '#^/download/(\d+)(?:/[^/]*)?$#';
    private const STORAGE_UID = 1;
    private const FOLDER = '/downloads/';

    public function __construct(
        private ResourceFactory $resourceFactory,
        private ErrorController $errorController,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (preg_match(self::PATH_PATTERN, $request->getUri()->getPath(), $matches) !== 1) {
            return $handler->handle($request);
        }

        $file = $this->findDownload((int)$matches[1]);
        if ($file === null) {
            return $this->errorController->pageNotFoundAction($request, 'Download not found');
        }

        return $file->getStorage()->streamFile($file, true);
    }

    private function findDownload(int $uid): ?File
    {
        try {
            $file = $this->resourceFactory->getFileObject($uid);
        } catch (FileDoesNotExistException) {
            return null;
        }
        // Any other uid would turn the route into a reader for the whole fileadmin.
        if ($file->getStorage()->getUid() !== self::STORAGE_UID
            || !str_starts_with($file->getIdentifier(), self::FOLDER)
            || $file->isMissing()
        ) {
            return null;
        }
        return $file;
    }
}
