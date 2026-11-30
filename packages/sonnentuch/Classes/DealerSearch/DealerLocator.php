<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\DealerSearch;

use TYPO3\CMS\Core\Resource\ResourceFactory;

/**
 * Counts the dealers around a Swiss postcode. Data from the dealer map (/_standorte/): dealers as KML exported
 * from NAV, postcodes with coordinates as JSON. Both lie in a fileadmin folder that is denied to the web
 * (.htaccess), because the KML holds contact data.
 */
final class DealerLocator
{
    private const POSTCODES_FILE = '1:/standorte/geoip_plz.json';
    private const DEALERS_FILE = '1:/standorte/fachhaendler.xml';
    public const RADIUS_KM = 15;

    /** @var array<int, array{plz: int, ort: string, kanton: string, lat: float, lng: float}>|null */
    private ?array $postcodes = null;

    /** @var list<array{lat: float, lng: float}>|null */
    private ?array $dealers = null;

    public function __construct(private readonly ResourceFactory $resourceFactory) {}

    /**
     * Also takes «9200 Gossau SG»: after the count, the field shows postcode and place (Figma «Fachhändlersuche 2/4»).
     *
     * @return array{plz: int, ort: string, kanton: string, lat: float, lng: float}|null
     */
    public function findPostcode(string $postcode): ?array
    {
        if (preg_match('/^\s*(\d{4})(?!\d)/', $postcode, $match) !== 1) {
            return null;
        }
        return $this->postcodes()[(int)$match[1]] ?? null;
    }

    public function countNear(float $lat, float $lng): int
    {
        $count = 0;
        foreach ($this->dealers() as $dealer) {
            if (self::distanceKm($lat, $lng, $dealer['lat'], $dealer['lng']) <= self::RADIUS_KM) {
                $count++;
            }
        }
        return $count;
    }

    /** Great-circle distance (haversine), as in the dealer map. */
    private static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
        return 6371.0 * 2 * asin(min(1.0, sqrt($a)));
    }

    /** @return array<int, array{plz: int, ort: string, kanton: string, lat: float, lng: float}> */
    private function postcodes(): array
    {
        if ($this->postcodes === null) {
            $rows = json_decode($this->read(self::POSTCODES_FILE), true, 8, JSON_THROW_ON_ERROR);
            $this->postcodes = [];
            // A postcode can have several places; the first one wins, like in the dealer map.
            foreach ($rows as $row) {
                $this->postcodes[$row['plz']] ??= $row;
            }
        }
        return $this->postcodes;
    }

    /** @return list<array{lat: float, lng: float}> */
    private function dealers(): array
    {
        if ($this->dealers === null) {
            $xml = simplexml_load_string($this->read(self::DEALERS_FILE), \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if ($xml === false) {
                throw new \RuntimeException('Dealer file ' . self::DEALERS_FILE . ' is not valid XML.', 1796036100);
            }
            $this->dealers = [];
            foreach ($xml->xpath('//*[local-name()="Placemark"]') ?: [] as $placemark) {
                // KML: "longitude,latitude[,altitude]"
                $parts = explode(',', trim((string)($placemark->Point->coordinates ?? '')));
                if (count($parts) < 2 || !is_numeric($parts[0]) || !is_numeric($parts[1])) {
                    continue;
                }
                $this->dealers[] = ['lat' => (float)$parts[1], 'lng' => (float)$parts[0]];
            }
        }
        return $this->dealers;
    }

    private function read(string $identifier): string
    {
        $file = $this->resourceFactory->getFileObjectFromCombinedIdentifier($identifier);
        if ($file === null) {
            throw new \RuntimeException('Dealer search data file ' . $identifier . ' is missing.', 1796036101);
        }
        return $file->getContents();
    }
}
