<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\DealerSearch;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\JsonResponse;

/**
 * /api/dealer-count?postcode=9200 → {"postcode": 9200, "place": "Gossau SG", "count": 44, "radius": 15}, for step 1 of the
 * dealer search without a page reload. Unknown postcode: 404; dealer-search.js then shows the message of the
 * PostcodeValidator below the field. Only the count leaves the server, never the dealers.
 */
final readonly class DealerCountRoute implements MiddlewareInterface
{
    public const PATH = '/api/dealer-count';

    public function __construct(private DealerLocator $dealerLocator) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getUri()->getPath() !== self::PATH) {
            return $handler->handle($request);
        }

        $postcode = $this->dealerLocator->findPostcode((string)($request->getQueryParams()['postcode'] ?? ''));
        if ($postcode === null) {
            return new JsonResponse(['error' => 'Unknown postcode'], 404);
        }
        return new JsonResponse([
            'postcode' => $postcode['plz'],
            'place' => $postcode['ort'],
            'count' => $this->dealerLocator->countNear($postcode['lat'], $postcode['lng']),
            'radius' => DealerLocator::RADIUS_KM,
        ]);
    }
}
