<?php

declare(strict_types=1);

namespace Variabel\Download\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Core\Pagination\QueryBuilderPaginator;
use TYPO3\CMS\Core\Pagination\SimplePagination;
use Variabel\Download\DownloadStatistics;

/**
 * Backend module «Download statistics»: the downloads of a range of days, searchable and paged, and
 * the same selection as CSV.
 */
#[AsController]
final readonly class StatisticsController
{
    private const ITEMS_PER_PAGE = 50;

    public function __construct(
        private ModuleTemplateFactory $moduleTemplateFactory,
        private DownloadStatistics $downloadStatistics,
    ) {}

    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        // The filter form posts, the page links carry the filter in the query.
        $parameters = (array)$request->getParsedBody() + $request->getQueryParams();
        $range = $this->range($parameters);
        [$from, $to] = $range ?? $this->currentMonth();
        $search = (string)($parameters['search'] ?? '');

        $paginator = new QueryBuilderPaginator(
            $this->downloadStatistics->query($from, $to, $search),
            max(1, (int)($parameters['page'] ?? 1)),
            self::ITEMS_PER_PAGE,
        );
        $view = $this->moduleTemplateFactory->create($request);
        $view->assignMultiple([
            'invalid' => $range === null,
            'filter' => ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'search' => $search],
            'total' => $this->downloadStatistics->count($from, $to, $search),
            'paginator' => $paginator,
            'pagination' => new SimplePagination($paginator),
        ]);
        return $view->renderResponse('Statistics/Index');
    }

    public function exportAction(ServerRequestInterface $request): ResponseInterface
    {
        $parameters = (array)$request->getParsedBody();
        $range = $this->range($parameters);
        if ($range === null) {
            return new Response(null, 400);
        }
        [$from, $to] = $range;
        $resource = fopen('php://temp', 'w+') ?: throw new \RuntimeException('Cannot open a temporary stream', 1795700001);
        $this->downloadStatistics->writeCsv($resource, $from, $to, (string)($parameters['search'] ?? ''));
        rewind($resource);
        $fileName = sprintf('download-statistik_%s_%s.csv', $from->format('Y-m-d'), $to->format('Y-m-d'));
        return (new Response(new Stream($resource)))
            ->withHeader('Content-Type', 'text/csv; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"');
    }

    /**
     * The chosen days, the current month without a choice; null if a day is not valid.
     *
     * @param array<mixed> $parameters
     * @return array{\DateTimeImmutable, \DateTimeImmutable}|null
     */
    private function range(array $parameters): ?array
    {
        if (!isset($parameters['from'], $parameters['to'])) {
            return $this->currentMonth();
        }
        $from = DownloadStatistics::parseDay((string)$parameters['from']);
        $to = DownloadStatistics::parseDay((string)$parameters['to']);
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
