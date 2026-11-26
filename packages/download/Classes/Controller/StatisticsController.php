<?php

declare(strict_types=1);

namespace Variabel\Download\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\Stream;
use Variabel\Download\DownloadStatistics;

/**
 * Backend module «Download statistics»: pick a range of days, see how many downloads it holds and
 * download it as CSV.
 */
#[AsController]
final readonly class StatisticsController
{
    public function __construct(
        private ModuleTemplateFactory $moduleTemplateFactory,
        private DownloadStatistics $downloadStatistics,
    ) {}

    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        $range = $this->range($request);
        $invalid = $range === null;
        [$from, $to] = $range ?? $this->currentMonth();
        $view = $this->moduleTemplateFactory->create($request);
        $view->assignMultiple([
            'invalid' => $invalid,
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'count' => $this->downloadStatistics->count($from, $to),
        ]);
        return $view->renderResponse('Statistics/Index');
    }

    public function exportAction(ServerRequestInterface $request): ResponseInterface
    {
        $range = $this->range($request);
        if ($range === null) {
            return new Response(null, 400);
        }
        [$from, $to] = $range;
        $resource = fopen('php://temp', 'w+') ?: throw new \RuntimeException('Cannot open a temporary stream', 1795700001);
        $this->downloadStatistics->writeCsv($resource, $from, $to);
        rewind($resource);
        $fileName = sprintf('download-statistik_%s_%s.csv', $from->format('Y-m-d'), $to->format('Y-m-d'));
        return (new Response(new Stream($resource)))
            ->withHeader('Content-Type', 'text/csv; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"');
    }

    /**
     * The chosen days, the current month without a choice; null if a day is not valid.
     *
     * @return array{\DateTimeImmutable, \DateTimeImmutable}|null
     */
    private function range(ServerRequestInterface $request): ?array
    {
        $body = (array)$request->getParsedBody();
        if (!isset($body['from'], $body['to'])) {
            return $this->currentMonth();
        }
        $from = DownloadStatistics::parseDay((string)$body['from']);
        $to = DownloadStatistics::parseDay((string)$body['to']);
        return $from !== null && $to !== null ? [$from, $to] : null;
    }

    /**
     * @return array{\DateTimeImmutable, \DateTimeImmutable}
     */
    private function currentMonth(): array
    {
        $today = new \DateTimeImmutable('today');
        return [$today->modify('first day of this month'), $today];
    }
}
