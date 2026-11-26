<?php

declare(strict_types=1);

namespace Variabel\Download\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Resource\Exception\FileDoesNotExistException;
use TYPO3\CMS\Core\Resource\Exception\InvalidPathException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\PathUtility;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;
use TYPO3\CMS\Frontend\Controller\ErrorController;
use Variabel\Download\DownloadLog;

/**
 * Serves files from fileadmin/downloads/ at /download/{uid}/{name}. The web server blocks direct
 * access to that folder (public/.htaccess), so this is the only way in. The name in the URL is
 * for people and search engines, the uid decides. The download center needs a logged-in frontend
 * user (any group, as on the old site). Every delivery is counted in the download log.
 *
 * Old links to /fileadmin/downloads/… reach TYPO3 through public/.htaccess and are redirected here
 * permanently, so bookmarks, mails and search results keep working.
 */
final readonly class DownloadRoute implements MiddlewareInterface
{
    private const PATH_PATTERN = '#^/download/(\d+)(?:/[^/]*)?$#';
    private const LEGACY_PREFIX = '/fileadmin';
    private const STORAGE_UID = 1;
    private const FOLDER = '/downloads/';
    private const PROTECTED_FOLDER = '/downloads/3_DOWNLOADCENTER/';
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
        private StorageRepository $storageRepository,
        private ErrorController $errorController,
        private DownloadLog $downloadLog,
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
        $path = $request->getUri()->getPath();
        if (str_starts_with($path, self::LEGACY_PREFIX . self::FOLDER)) {
            return $this->redirectLegacyPath($request, rawurldecode(substr($path, strlen(self::LEGACY_PREFIX))));
        }
        if (preg_match(self::PATH_PATTERN, $path, $matches) !== 1) {
            return $handler->handle($request);
        }

        $file = $this->findDownload((int)$matches[1]);
        if ($file === null) {
            return $this->errorController->pageNotFoundAction($request, 'Download not found');
        }

        $protected = self::isProtected($file);
        if ($protected && !$this->isLoggedIn($request)) {
            return $this->redirectToLogin($request);
        }
        // HEAD only asks whether the file is there, nothing is downloaded.
        if ($request->getMethod() !== 'HEAD') {
            $this->downloadLog->add($file, $request);
        }

        if (strtolower($file->getExtension()) === self::VIEWER_EXTENSION) {
            $response = $file->getStorage()->streamFile($file, false)
                ->withHeader('Content-Security-Policy', self::VIEWER_POLICY);
        } else {
            $response = $file->getStorage()->streamFile($file, true);
        }
        // Only the logged-in user may keep a copy, no shared cache.
        return $protected ? $response->withHeader('Cache-Control', 'private, no-store') : $response;
    }

    private function redirectLegacyPath(ServerRequestInterface $request, string $identifier): ResponseInterface
    {
        $file = null;
        // «..» could leave the downloads folder, the canonical path must still start with it.
        if (str_starts_with(PathUtility::getCanonicalPath($identifier), self::FOLDER)) {
            $storage = $this->storageRepository->getStorageObject(self::STORAGE_UID);
            try {
                // The local driver throws a plain InvalidArgumentException for unknown files, so ask first.
                $file = $storage->hasFile($identifier) ? $storage->getFileByIdentifier($identifier) : null;
            } catch (FileDoesNotExistException|InvalidPathException) {
                // Answered with 404 below, as any unknown path.
            }
        }
        if (!$file instanceof File || !self::isDownload($file) || $file->isMissing()) {
            return $this->errorController->pageNotFoundAction($request, 'Download not found');
        }
        return new RedirectResponse(self::uriFor($file), 301);
    }

    private static function isProtected(File $file): bool
    {
        // FAL identifiers keep the case of the file system, the folder is matched as written there.
        return str_starts_with($file->getIdentifier(), self::PROTECTED_FOLDER);
    }

    private function isLoggedIn(ServerRequestInterface $request): bool
    {
        $user = $request->getAttribute('frontend.user');
        return $user instanceof FrontendUserAuthentication && is_array($user->user);
    }

    private function redirectToLogin(ServerRequestInterface $request): ResponseInterface
    {
        $site = $request->getAttribute('site');
        if (!$site instanceof Site) {
            return $this->errorController->accessDeniedAction($request, 'Download needs a login');
        }
        $loginPage = (int)$site->getSettings()->get('download.loginPage');
        return new RedirectResponse((string)$site->getRouter()->generateUri($loginPage), 303);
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
