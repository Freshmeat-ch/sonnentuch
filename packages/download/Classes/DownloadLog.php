<?php

declare(strict_types=1);

namespace Variabel\Download;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

/**
 * One row per delivered download, without IP address. The path is stored as well, so the
 * statistics stay readable when a file is moved or deleted later.
 */
final readonly class DownloadLog
{
    public const TABLE = 'tx_download_log';

    public function __construct(
        private ConnectionPool $connectionPool,
        private Context $context,
    ) {}

    public function add(File $file, ServerRequestInterface $request): void
    {
        $user = $request->getAttribute('frontend.user');
        $this->connectionPool->getConnectionForTable(self::TABLE)->insert(self::TABLE, [
            'crdate' => $this->context->getPropertyFromAspect('date', 'timestamp'),
            'file' => $file->getUid(),
            'identifier' => $file->getIdentifier(),
            'fe_user' => $user instanceof FrontendUserAuthentication && is_array($user->user) ? (int)$user->user['uid'] : 0,
            'page' => $this->referringPage($request),
        ]);
    }

    /**
     * The page the link was on, as path. Only from this host; anything else is not one of our pages.
     */
    private function referringPage(ServerRequestInterface $request): string
    {
        $referer = parse_url($request->getHeaderLine('Referer'));
        if (!is_array($referer) || ($referer['host'] ?? '') !== $request->getUri()->getHost()) {
            return '';
        }
        return mb_substr($referer['path'] ?? '/', 0, 2048);
    }
}
