<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\DealerSearch;

use TYPO3\CMS\Core\Resource\ResourceFactory;

/**
 * Finds dealers and customers around a Swiss postcode or place. Data from the old location map (/_standorte/):
 * dealers and customers as KML exported from NAV, postcodes with coordinates as JSON. All lie in a fileadmin
 * folder that is denied to the web (.htaccess), because the KML holds contact data.
 *
 * @phpstan-type Location array{plz: int, ort: string, kanton: string, lat: float, lng: float}
 * @phpstan-type Placemark array{id: int, name: string, address: string, description: string, style: int, lat: float, lng: float}
 * @phpstan-type PlacemarkNear array{id: int, name: string, address: string, description: string, style: int, lat: float, lng: float, distance: float}
 */
final class DealerLocator
{
    private const POSTCODES_FILE = '1:/standorte/geoip_plz.json';
    private const DEALERS_FILE = '1:/standorte/fachhaendler.xml';
    public const PLACEMARK_FILES = [
        'customers' => '1:/standorte/kunden.xml',
        'dealers' => self::DEALERS_FILE,
    ];
    public const RADIUS_KM = 15;

    /** @var list<Location>|null */
    private ?array $locations = null;

    /** @var array<int, Location>|null */
    private ?array $postcodes = null;

    /** @var array<string, list<Placemark>> */
    private array $placemarks = [];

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

    /**
     * Postcode, or a place name in the order of the old location map: exact name, name with a suffix
     * («Delémont 1»), name prefix. Case and accents are ignored.
     *
     * @return Location|null
     */
    public function findLocation(string $query): ?array
    {
        $location = $this->findPostcode($query);
        $name = self::normalize($query);
        if ($location !== null || $name === '') {
            return $location;
        }
        $matchers = [
            static fn(string $place): bool => $place === $name,
            static fn(string $place): bool => str_contains($place, $name . ' '),
            static fn(string $place): bool => str_starts_with($place, $name),
        ];
        foreach ($matchers as $matches) {
            foreach ($this->locations() as $candidate) {
                if ($matches(self::normalize($candidate['ort']))) {
                    return $candidate;
                }
            }
        }
        return null;
    }

    public function countNear(float $lat, float $lng): int
    {
        return count($this->findNear('dealers', $lat, $lng, self::RADIUS_KM));
    }

    /**
     * @param key-of<self::PLACEMARK_FILES> $set
     * @return list<PlacemarkNear> nearest first
     */
    public function findNear(string $set, float $lat, float $lng, float $radiusKm): array
    {
        $found = [];
        foreach ($this->placemarks(self::PLACEMARK_FILES[$set]) as $placemark) {
            $distance = self::distanceKm($lat, $lng, $placemark['lat'], $placemark['lng']);
            if ($distance <= $radiusKm) {
                $found[] = $placemark + ['distance' => round($distance, 1)];
            }
        }
        usort($found, static fn(array $a, array $b): int => $a['distance'] <=> $b['distance']);
        return $found;
    }

    /** Lower case without accents, like the old location map: «Delémont» and «delemont» match. */
    private static function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = strtr($text, [
            'ä' => 'a', 'à' => 'a', 'â' => 'a', 'á' => 'a', 'ö' => 'o', 'ô' => 'o', 'ó' => 'o',
            'ü' => 'u', 'û' => 'u', 'ù' => 'u', 'ú' => 'u', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ç' => 'c', 'ß' => 'ss',
        ]);
        return (string)preg_replace('/\s+/', ' ', $text);
    }

    /** Great-circle distance (haversine), as in the dealer map. */
    private static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
        return 6371.0 * 2 * asin(min(1.0, sqrt($a)));
    }

    /** @return list<Location> */
    private function locations(): array
    {
        return $this->locations ??= json_decode($this->read(self::POSTCODES_FILE), true, 8, JSON_THROW_ON_ERROR);
    }

    /** @return array<int, Location> */
    private function postcodes(): array
    {
        if ($this->postcodes === null) {
            $this->postcodes = [];
            // A postcode can have several places; the first one wins, like in the dealer map.
            foreach ($this->locations() as $location) {
                $this->postcodes[$location['plz']] ??= $location;
            }
        }
        return $this->postcodes;
    }

    /** @return list<Placemark> */
    private function placemarks(string $identifier): array
    {
        if (isset($this->placemarks[$identifier])) {
            return $this->placemarks[$identifier];
        }
        $xml = simplexml_load_string($this->read($identifier), \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if ($xml === false) {
            throw new \RuntimeException('Location file ' . $identifier . ' is not valid XML.', 1796036100);
        }
        $placemarks = [];
        foreach ($xml->xpath('//*[local-name()="Placemark"]') ?: [] as $index => $placemark) {
            // KML: "longitude,latitude[,altitude]"
            $parts = explode(',', trim((string)($placemark->Point->coordinates ?? '')));
            if (count($parts) < 2 || !is_numeric($parts[0]) || !is_numeric($parts[1])) {
                continue;
            }
            // Style «#sonnentuch0» to «#sonnentuch7» is the customer category; icons st0.png to st7.png.
            preg_match('/sonnentuch(\d+)/', (string)$placemark->styleUrl, $style);
            $placemarks[] = [
                'id' => $index + 1,
                'name' => trim((string)$placemark->name),
                'address' => trim((string)$placemark->address),
                'description' => (string)$placemark->description,
                'style' => min(7, (int)($style[1] ?? 0)),
                'lat' => (float)$parts[1],
                'lng' => (float)$parts[0],
            ];
        }
        return $this->placemarks[$identifier] = $placemarks;
    }

    private function read(string $identifier): string
    {
        $file = $this->resourceFactory->getFileObjectFromCombinedIdentifier($identifier);
        if ($file === null) {
            throw new \RuntimeException('Location data file ' . $identifier . ' is missing.', 1796036101);
        }
        return $file->getContents();
    }
}
