<?php

declare(strict_types=1);

namespace Variabel\Download\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Resource\Exception\FileDoesNotExistException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Resource\FileReference;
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
    /**
     * 3D views are eDrawings exports: one HTML file with inline scripts, workers and data URIs, opened
     * in an iframe. The sandbox gives them an origin of their own, so even opened directly they cannot
     * reach the site (cookies, other pages); nothing may load from outside the file.
     */
    private const VIEWER_EXTENSION = 'html';
    private const VIEWER_POLICY = "sandbox allow-scripts; default-src 'none'; "
        . "script-src 'unsafe-inline' 'unsafe-eval' blob: data:; worker-src blob: data:; "
        . "style-src 'unsafe-inline'; img-src blob: data:; font-src data:; media-src blob: data:; "
        . "connect-src blob: data:; frame-ancestors 'self'";

    public function __construct(
        private ResourceFactory $resourceFactory,
        private ErrorController $errorController,
    ) {}

    public static function uriFor(FileInterface $file): string
    {
        // A file reference has its own uid, the route needs the file's.
        if ($file instanceof FileReference) {
            $file = $file->getOriginalFile();
        }
        if (!$file instanceof File || !self::isDownload($file)) {
            return (string)$file->getPublicUrl();
        }
        return '/download/' . $file->getUid() . '/' . rawurlencode($file->getName());
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (preg_match(self::PATH_PATTERN, $request->getUri()->getPath(), $matches) !== 1) {
            return $handler->handle($request);
        }

        $file = $this->findDownload((int)$matches[1]);
        if ($file === null) {
            return $this->errorController->pageNotFoundAction($request, 'Download not found');
        }

        if (strtolower($file->getExtension()) === self::VIEWER_EXTENSION) {
            return $file->getStorage()->streamFile($file, false)
                ->withHeader('Content-Security-Policy', self::VIEWER_POLICY);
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
        if (!self::isDownload($file) || $file->isMissing()) {
            return null;
        }
        return $file;
    }

    private static function isDownload(File $file): bool
    {
        return $file->getStorage()->getUid() === self::STORAGE_UID
            && str_starts_with($file->getIdentifier(), self::FOLDER);
    }
}
