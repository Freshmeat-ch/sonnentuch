<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Runs only on an empty root, so it cannot duplicate pages.
 */
#[AsCommand(
    name: 'sonnentuch:pagetree:create',
    description: 'Creates the page tree of the new website (only on an empty site root).',
)]
final class CreatePageTreeCommand extends Command
{
    private const SITE_IDENTIFIER = 'sonnentuch';
    private const PRODUCT_DOKTYPE = 1795537544;
    private const DEALER_SEARCH_FORM = 'EXT:sonnentuch/Resources/Private/Forms/DealerSearch.form.yaml';

    /**
     * Keys: key (to reference the page), title, doktype, nav_hide, icon, secondary, abstract, linkLabel, overview,
     * hideInFooter, shortcut (key of the target page), url (external link), children.
     */
    private const TREE = [
        ['key' => 'produkte', 'title' => 'Produkte', 'overview' => 'Alle Produkte im Überblick', 'children' => [
            ['key' => 'terrasse-balkon', 'title' => 'Terrasse & Balkon', 'children' => [
                ['key' => 'gelenkarmmarkisen', 'title' => 'Gelenkarm- & Kassettenmarkisen', 'icon' => 'pikto_gelenkarmmarkise', 'children' => [
                    ['title' => 'Normara', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Wandara', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Comfort', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Comfort Duo (Sitzplatz)', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Varietta', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Calmina 250', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Rocca 300', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Rocca 400', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Excellino', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Releva', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                ]],
                ['key' => 'terrassenmarkisen', 'title' => 'Terrassen- & Wintergartenmarkisen', 'icon' => 'pikto_terrassenmarkise', 'children' => [
                    ['title' => 'Sonnara 2000', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Sonnara 2600', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                ]],
                ['key' => 'seitenbeschattungen', 'title' => 'Seitenbeschattungen', 'icon' => 'pikto_seitenbeschattung_wandklappschirm', 'children' => [
                    ['title' => 'Seitenbeschattungen', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                ]],
                ['key' => 'sonnenschirme', 'title' => 'Sonnenschirme', 'icon' => 'pikto_sonnenschirm', 'children' => [
                    ['title' => 'Sonnenschirme', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                ]],
            ]],
            ['key' => 'fenster-fassade', 'title' => 'Fenster & Fassade', 'children' => [
                ['key' => 'fassadenmarkisen', 'title' => 'Fassadenmarkisen', 'icon' => 'pikto_fassadenmarkise', 'children' => [
                    ['key' => 'fara', 'title' => 'Fara', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Lero', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Lero Zip 130 II', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Lerotec', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Typ S', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Typ F', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                ]],
                ['key' => 'rollos', 'title' => 'Rollos', 'icon' => 'pikto_rollo', 'children' => [
                    ['title' => 'Alu-Springrollo', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Getrieberoller', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                    ['title' => 'Motorroller', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                ]],
                ['key' => 'korbmarkisen', 'title' => 'Korbmarkisen', 'icon' => 'pikto_korbmarkise', 'children' => [
                    ['title' => 'Korbmarkisen', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                ]],
            ]],
            ['key' => 'sonderloesungen', 'title' => 'Sonderlösungen', 'children' => [
                ['title' => 'Korbmarkisen', 'icon' => 'pikto_korbmarkise', 'shortcut' => 'korbmarkisen'],
                ['key' => 'wandklappschirm', 'title' => 'Wandklappschirm', 'icon' => 'pikto_seitenbeschattung_wandklappschirm', 'children' => [
                    ['title' => 'Wandklappschirm', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                ]],
                ['key' => 'sicht-windwand', 'title' => 'Sicht- und Windwand', 'icon' => 'pikto_seitenbeschattung_sonnroll_sicht_windwand', 'children' => [
                    ['title' => 'Sonn-Roll', 'nav_hide' => true, 'doktype' => self::PRODUCT_DOKTYPE],
                ]],
                ['title' => 'Rollos', 'icon' => 'pikto_rollo', 'shortcut' => 'rollos'],
            ]],
            ['key' => 'tuchersatz', 'title' => 'Tuchersatz', 'secondary' => true, 'abstract' => 'Neues Tuch für Ihre bestehende Markise – massgefertigt in Gossau SG.', 'linkLabel' => 'Zum Tuchersatz'],
            ['key' => 'smart-home', 'title' => 'Smart Home', 'secondary' => true, 'abstract' => 'Markisen bequem per App, Sensor oder Sprachsteuerung bedienen.', 'linkLabel' => 'Smart Home entdecken', 'children' => [
                ['title' => 'Somfy', 'nav_hide' => true],
                ['title' => 'Somfy io-Homecontrol®', 'nav_hide' => true],
                ['title' => 'Elero', 'nav_hide' => true],
            ]],
        ]],
        ['key' => 'service', 'title' => 'Service', 'overview' => 'Alle Services im Überblick', 'children' => [
            ['key' => 'fachhaendlersuche', 'title' => 'Fachhändlersuche', 'abstract' => 'Finden Sie einen Sonnentuch-Fachhändler in Ihrer Nähe.', 'linkLabel' => 'Fachhändler suchen'],
            ['key' => 'stoffgenerator', 'title' => 'Stoffgenerator', 'abstract' => 'Stoffe und Dessins entdecken und direkt an Ihrer Wunschmarkise visualisieren.', 'linkLabel' => 'Zum Stoffgenerator'],
            ['key' => 'produkteratgeber', 'title' => 'Produkteratgeber', 'abstract' => 'In wenigen Schritten zur passenden Markise – inkl. Typenvergleich nach Breite und Ausladung.', 'linkLabel' => 'Zum Produkteratgeber'],
            ['key' => 'infocenter', 'title' => 'Infocenter', 'secondary' => true, 'children' => [
                ['key' => 'pflegehinweise', 'title' => 'Gebrauchs- & Pflegehinweise'],
                ['key' => 'downloads', 'title' => 'Downloads'],
                ['key' => 'hilfsmittel', 'title' => 'Hilfsmittel'],
            ]],
        ]],
        ['key' => 'inspiration', 'title' => 'Inspiration', 'overview' => 'Alle Inspirationen', 'hideInFooter' => true, 'children' => [
            ['key' => 'referenzen', 'title' => 'Referenzen', 'abstract' => 'Ausgeführte Projekte mit Sonnentuch-Produkten – als Inspiration für Ihr Zuhause.', 'linkLabel' => 'Referenzen ansehen'],
            ['key' => 'kundenstimmen', 'title' => 'Kundenstimmen', 'abstract' => 'Was unsere Kundinnen und Kunden über ihre neue Markise sagen.', 'linkLabel' => 'Kundenstimmen lesen'],
            ['title' => 'Stoffgenerator', 'shortcut' => 'stoffgenerator', 'abstract' => 'Stoffe und Dessins entdecken und direkt an Ihrer Wunschmarkise visualisieren.', 'linkLabel' => 'Zum Stoffgenerator'],
            ['title' => 'Instagram', 'secondary' => true, 'url' => 'https://www.instagram.com/sonnentuch/', 'abstract' => 'Neue Projekte, Stoffe und Ideen aus Gossau – folgen Sie uns auf Instagram.', 'linkLabel' => 'Auf Instagram folgen'],
        ]],
        ['key' => 'ueber-uns', 'title' => 'Über uns', 'overview' => 'Mehr über die Sonnentuch AG', 'children' => [
            ['key' => 'team', 'title' => 'Unser Team', 'abstract' => 'Die Menschen hinter Sonnentuch – von der Beratung bis zur Näherei.', 'linkLabel' => 'Team kennenlernen'],
            ['key' => 'stellen', 'title' => 'Wir suchen', 'abstract' => 'Offene Stellen bei der Sonnentuch AG in Gossau SG.', 'linkLabel' => 'Zu den Stellen'],
            ['key' => 'partner', 'title' => 'Fachhändler werden', 'abstract' => 'Werden Sie Partner und profitieren Sie von Schweizer Qualität.', 'linkLabel' => 'Partner werden'],
            ['key' => 'sonnentuch-ag', 'title' => 'Sonnentuch AG', 'secondary' => true, 'children' => [
                ['key' => 'qualitaet', 'title' => 'Überzeugung & Qualität'],
                ['key' => 'chronik', 'title' => 'Chronik'],
                ['key' => 'news', 'title' => 'News'],
            ]],
        ]],
        ['key' => 'fachhaendlerbereich', 'title' => 'Fachhändlerbereich', 'nav_hide' => true],
        ['key' => 'suche', 'title' => 'Suche', 'nav_hide' => true],
        ['key' => '404', 'title' => 'Seite nicht gefunden', 'nav_hide' => true],
        ['key' => 'servicenavigation', 'title' => 'Servicenavigation', 'doktype' => PageRepository::DOKTYPE_SYSFOLDER, 'children' => [
            ['title' => 'Stoffgenerator', 'shortcut' => 'stoffgenerator'],
            ['title' => 'News', 'shortcut' => 'news'],
            ['title' => 'Fachhändlerbereich', 'shortcut' => 'fachhaendlerbereich'],
        ]],
        ['key' => 'rechtliches', 'title' => 'Rechtliches', 'doktype' => PageRepository::DOKTYPE_SYSFOLDER, 'children' => [
            ['key' => 'impressum', 'title' => 'Impressum'],
            ['key' => 'datenschutz', 'title' => 'Datenschutz'],
            ['key' => 'agb', 'title' => 'AGB'],
            ['title' => 'Fachhändlerbereich', 'shortcut' => 'fachhaendlerbereich'],
        ]],
        ['key' => 'suchindex', 'title' => 'Suchindex', 'doktype' => PageRepository::DOKTYPE_SYSFOLDER],
        ['key' => 'farben', 'title' => 'Farben', 'doktype' => PageRepository::DOKTYPE_SYSFOLDER],
    ];

    /** @var array<string, string> page key => NEW id */
    private array $newIds = [];

    /** @var array<string, string> NEW id of a shortcut page => key of its target */
    private array $shortcuts = [];

    private int $counter = 0;

    public function __construct(
        private readonly SiteFinder $siteFinder,
        private readonly SiteWriter $siteWriter,
        private readonly ConnectionPool $connectionPool,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        Bootstrap::initializeBackendAuthentication();

        $site = $this->siteFinder->getSiteByIdentifier(self::SITE_IDENTIFIER);
        $rootPageId = $site->getRootPageId();

        $existing = $this->connectionPool->getConnectionForTable('pages')
            ->count('uid', 'pages', ['pid' => $rootPageId, 'deleted' => 0]);
        if ($existing > 0) {
            $io->error(sprintf('The site root (page %d) already has %d subpages. Nothing created.', $rootPageId, $existing));
            return Command::FAILURE;
        }

        $data = ['pages' => [
            $rootPageId => [
                'title' => 'Startseite',
                'backend_layout' => 'pagets__Start',
                'backend_layout_next_level' => 'pagets__Default',
            ],
        ]];
        $this->addPages($data['pages'], self::TREE, (string)$rootPageId);

        $ids = $this->process($data);

        $shortcutData = [];
        foreach ($this->shortcuts as $newId => $targetKey) {
            $shortcutData['pages'][$ids[$newId]] = ['shortcut' => $ids[$this->newIds[$targetKey]]];
        }
        $this->process($shortcutData);

        $pageId = fn(string $key): int => $ids[$this->newIds[$key]];
        $this->createSearch($pageId('suche'), $pageId('suchindex'));
        $this->process([
            'tt_content' => [
                'NEWdealersearch' => [
                    'pid' => $pageId('fachhaendlersuche'),
                    'CType' => 'form_formframework',
                    'header' => 'Fachhändlersuche',
                    'pi_flexform' => ['data' => ['sDEF' => ['lDEF' => ['settings.persistenceIdentifier' => ['vDEF' => self::DEALER_SEARCH_FORM]]]]],
                ],
            ],
        ]);

        $this->siteWriter->writeSettings(self::SITE_IDENTIFIER, [
            'sonnentuch' => [
                'pages' => [
                    'serviceNavigation' => $pageId('servicenavigation'),
                    'legalNavigation' => $pageId('rechtliches'),
                    'dealerSearch' => $pageId('fachhaendlersuche'),
                    'partner' => $pageId('partner'),
                    'fabricGenerator' => $pageId('stoffgenerator'),
                    'search' => $pageId('suche'),
                ],
            ],
        ]);

        $configuration = $site->getRawConfiguration();
        $configuration['errorHandling'] = [[
            'errorCode' => 404,
            'errorHandler' => 'Page',
            'errorContentSource' => 't3://page?uid=' . $pageId('404'),
        ]];
        $this->siteWriter->write(self::SITE_IDENTIFIER, $configuration);

        $io->success(sprintf('%d pages created, dealer search form placed, site settings and 404 handling written.', count($ids)));
        return Command::SUCCESS;
    }

    /**
     * The result list reads its settings from the search box element; that reference is a FlexForm value,
     * which DataHandler does not resolve from a NEW id, so the result list is created in a second run.
     */
    private function createSearch(int $searchPageId, int $indexFolderId): void
    {
        $ids = $this->process([
            'tt_content' => [
                'NEWsearchbox' => [
                    'pid' => $searchPageId,
                    'CType' => 'ke_search_pi1',
                    'header' => 'Suche',
                    'pages' => $indexFolderId,
                    'pi_flexform' => ['data' => ['MAIN' => ['lDEF' => ['resultPage' => ['vDEF' => $searchPageId]]]]],
                ],
            ],
        ]);
        $this->process([
            'tt_content' => [
                'NEWresultlist' => [
                    // Negative pid: below the search box; DataHandler ignores a given sorting.
                    'pid' => -$ids['NEWsearchbox'],
                    'CType' => 'ke_search_pi2',
                    'pi_flexform' => ['data' => ['MAIN' => ['lDEF' => ['loadFlexformsFromOtherCE' => ['vDEF' => $ids['NEWsearchbox']]]]]],
                ],
            ],
        ]);
    }

    /**
     * Siblings are chained with a negative pid ("after this page"), so they keep the order of the definition.
     *
     * @param array<int|string, array<string, mixed>> $pages
     * @param list<array<string, mixed>> $definitions
     */
    private function addPages(array &$pages, array $definitions, string $parent): void
    {
        $previous = null;
        foreach ($definitions as $definition) {
            $newId = 'NEW' . ++$this->counter;
            if (isset($definition['key'])) {
                $this->newIds[$definition['key']] = $newId;
            }

            $doktype = $definition['doktype'] ?? PageRepository::DOKTYPE_DEFAULT;
            if (isset($definition['shortcut'])) {
                $doktype = PageRepository::DOKTYPE_SHORTCUT;
                $this->shortcuts[$newId] = $definition['shortcut'];
            }
            if (isset($definition['url'])) {
                $doktype = PageRepository::DOKTYPE_LINK;
            }

            $pages[$newId] = array_filter([
                'pid' => $previous === null ? $parent : '-' . $previous,
                'title' => $definition['title'],
                'doktype' => $doktype,
                'hidden' => 0,
                'nav_hide' => (int)($definition['nav_hide'] ?? false),
                'link' => $definition['url'] ?? '',
                'abstract' => $definition['abstract'] ?? '',
                'tx_sonnentuch_nav_icon' => $definition['icon'] ?? '',
                'tx_sonnentuch_nav_secondary' => (int)($definition['secondary'] ?? false),
                'tx_sonnentuch_nav_link_label' => $definition['linkLabel'] ?? '',
                'tx_sonnentuch_nav_overview_label' => $definition['overview'] ?? '',
                'tx_sonnentuch_nav_hide_in_footer' => (int)($definition['hideInFooter'] ?? false),
            ], static fn($value): bool => $value !== '');

            if (isset($definition['children'])) {
                $this->addPages($pages, $definition['children'], $newId);
            }
            $previous = $newId;
        }
    }

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $data
     * @return array<string, int> NEW id => uid
     */
    private function process(array $data): array
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($data, []);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException('DataHandler errors: ' . implode('; ', $dataHandler->errorLog), 1763900001);
        }
        return $dataHandler->substNEWwithIDs;
    }
}
