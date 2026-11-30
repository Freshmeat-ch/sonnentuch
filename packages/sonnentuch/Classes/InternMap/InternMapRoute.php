<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\InternMap;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Site\Entity\Site;
use Variabel\Sonnentuch\DealerSearch\DealerLocator;

/**
 * /api/intern-map?set=customers&q=9200&radius=15 → the customers (or dealers) around a postcode or place, for the
 * customer map in /intern. The data holds contact details and visit notes: only users of the group «Intern» get it,
 * the fe_group of the content element alone would not protect a URL.
 */
final readonly class InternMapRoute implements MiddlewareInterface
{
    public const PATH = '/api/intern-map';
    private const MAX_RADIUS_KM = 1000;

    public function __construct(
        private DealerLocator $dealerLocator,
        private Context $context,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getUri()->getPath() !== self::PATH) {
            return $handler->handle($request);
        }
        if (!$this->isIntern($request)) {
            return self::json(['error' => 'Access denied'], 403);
        }

        $params = $request->getQueryParams();
        $set = (string)($params['set'] ?? '');
        $radius = (int)($params['radius'] ?? 0);
        if (!array_key_exists($set, DealerLocator::PLACEMARK_FILES) || $radius < 1 || $radius > self::MAX_RADIUS_KM) {
            return self::json(['error' => 'Invalid set or radius'], 400);
        }
        $location = $this->dealerLocator->findLocation((string)($params['q'] ?? ''));
        if ($location === null) {
            return self::json(['error' => 'Unknown place'], 404);
        }

        $places = [];
        foreach ($this->dealerLocator->findNear($set, $location['lat'], $location['lng'], $radius) as $placemark) {
            $description = PlaceDescription::format($placemark['description']);
            $places[] = [
                'id' => $placemark['id'],
                'name' => $placemark['name'],
                'lat' => $placemark['lat'],
                'lng' => $placemark['lng'],
                'style' => $placemark['style'],
                'distance' => $placemark['distance'],
                'html' => $description['html'],
                'contact' => $description['contact'],
                'category' => $description['category'],
                'route' => $placemark['address'] === ''
                    ? ''
                    : 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($placemark['address']),
            ];
        }
        return self::json([
            'center' => ['lat' => $location['lat'], 'lng' => $location['lng']],
            'postcode' => $location['plz'],
            'place' => $location['ort'],
            'radius' => $radius,
            'places' => $places,
        ]);
    }

    private function isIntern(ServerRequestInterface $request): bool
    {
        $site = $request->getAttribute('site');
        if (!$site instanceof Site) {
            return false;
        }
        $groupIds = $this->context->getPropertyFromAspect('frontend.user', 'groupIds', []);
        return in_array((int)$site->getSettings()->get('sonnentuch.internGroup'), $groupIds, true);
    }

    /** @param array<string, mixed> $data */
    private static function json(array $data, int $status = 200): ResponseInterface
    {
        // Personal data: no shared cache, no copy in the browser.
        return (new JsonResponse($data, $status))->withHeader('Cache-Control', 'private, no-store');
    }
}
