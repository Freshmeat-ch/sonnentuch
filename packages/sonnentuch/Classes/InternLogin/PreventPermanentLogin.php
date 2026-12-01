<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\InternLogin;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\SecurityAspect;
use TYPO3\CMS\Core\Security\RequestToken;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * A login to the internal area (customer data) never stays logged in. The checkbox is hidden there, but
 * FE.permalogin = 1 (dealer area) makes a login without the field permanent, and a client could send it anyway.
 * The storage folder comes from the signed request token, the same value felogin uses to look up the user.
 */
final readonly class PreventPermanentLogin implements MiddlewareInterface
{
    public function __construct(private Context $context) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $body = $request->getParsedBody();
        $site = $request->getAttribute('site');
        if (!is_array($body) || ($body['logintype'] ?? null) !== 'login' || !$site instanceof Site) {
            return $handler->handle($request);
        }

        $requestToken = SecurityAspect::provideIn($this->context)->getReceivedRequestToken();
        $storagePid = $requestToken instanceof RequestToken ? (string)($requestToken->params['pid'] ?? '') : '';
        if ($storagePid === (string)$site->getSettings()->get('sonnentuch.pages.internUsers')) {
            $request = $request->withParsedBody(['permalogin' => '0'] + $body);
        }

        return $handler->handle($request);
    }
}
