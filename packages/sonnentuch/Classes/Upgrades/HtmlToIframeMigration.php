<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

#[UpgradeWizard('sonnentuchHtmlToIframe')]
final class HtmlToIframeMigration implements UpgradeWizardInterface
{
    private const DEFAULT_HEIGHT = 350;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function getTitle(): string
    {
        return 'Sonnentuch: migrate HTML elements to the iframe element';
    }

    public function getDescription(): string
    {
        return 'Turns every tt_content record of type «html» (Google Maps embeds) into «variabel_iframe» with the iframe src and height.';
    }

    public function getPrerequisites(): array
    {
        return [DatabaseUpdatedPrerequisite::class];
    }

    public function updateNecessary(): bool
    {
        return $this->htmlRecords() !== [];
    }

    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable('tt_content');
        foreach ($this->htmlRecords() as $record) {
            // Anything but a single iframe would lose content; stop and leave it for a human.
            if (!preg_match('#^\s*<iframe\b[^>]*\bsrc="([^"]+)"[^>]*>\s*</iframe>\s*$#i', (string)$record['bodytext'], $src)) {
                throw new \RuntimeException(sprintf('tt_content %d is no single iframe, migrate it by hand: %s', $record['uid'], $record['bodytext']), 1796140800);
            }
            preg_match('#\bheight="(\d+)"#i', (string)$record['bodytext'], $height);
            $connection->update('tt_content', [
                'CType' => 'variabel_iframe',
                'variabel_iframe_url' => html_entity_decode($src[1]),
                'variabel_iframe_height' => (int)($height[1] ?? self::DEFAULT_HEIGHT),
                'bodytext' => '',
            ], ['uid' => $record['uid']]);
        }
        return true;
    }

    /** @return list<array{uid: int, bodytext: ?string}> */
    private function htmlRecords(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $queryBuilder->getRestrictions()->removeAll();
        return $queryBuilder
            ->select('uid', 'bodytext')
            ->from('tt_content')
            ->where($queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter('html')))
            ->executeQuery()
            ->fetchAllAssociative();
    }
}
