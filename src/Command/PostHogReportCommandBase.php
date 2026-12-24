<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Command;

use Drupal\analyze_posthog\Service\PostHogClient;
use Drupal\analyze_posthog\Service\ReportBuilder;
use Drupal\Core\Config\ConfigFactoryInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the commands that print a PostHog report.
 */
abstract class PostHogReportCommandBase extends PostHogCommandBase {

  /**
   * Constructs the command.
   */
  public function __construct(
    #[Autowire(service: 'analyze_posthog.client')]
    PostHogClient $client,
    #[Autowire(service: 'config.factory')]
    ConfigFactoryInterface $configFactory,
    #[Autowire(service: 'analyze_posthog.report_builder')]
    protected readonly ReportBuilder $reportBuilder,
  ) {
    parent::__construct($client, $configFactory);
  }

  /**
   * Print a KPI summary table with comparison and optional conversion columns.
   *
   * @param \Symfony\Component\Console\Style\SymfonyStyle $io
   *   The console output.
   * @param array<string, mixed> $data
   *   Metrics data with 'current', 'previous', and 'change' keys.
   * @param array<int, array<string, mixed>> $goals
   *   Conversion goals (empty to skip conversion KPIs).
   * @param string $pathname
   *   Page pathname (empty for sitewide).
   * @param int $days
   *   Date range in days.
   * @param string $country
   *   Optional country filter (sitewide only).
   */
  protected function printKpiTable(SymfonyStyle $io, array $data, array $goals = [], string $pathname = '', int $days = 28, string $country = ''): void {
    $c = $data['current'];
    $ch = $data['change'];

    $headers = ['Pageviews', 'Visitors', 'Sessions', 'Bounce rate'];
    $row = [
      number_format((int) $c['pageviews']) . ($ch ? ' (' . $ch['pageviews']['formatted'] . ')' : ''),
      number_format((int) $c['visitors']) . ($ch ? ' (' . $ch['visitors']['formatted'] . ')' : ''),
      number_format((int) $c['sessions']) . ($ch ? ' (' . $ch['sessions']['formatted'] . ')' : ''),
      number_format($c['bounce_rate'], 1) . '%' . ($ch ? ' (' . $ch['bounce_rate']['formatted'] . ')' : ''),
    ];

    // Add conversion KPI columns when goals are configured.
    if (!empty($goals)) {
      if ($pathname !== '') {
        $convComparison = $this->client->getPageConversionsWithComparison(
          $pathname, $days, $goals
        );
        $convData = $convComparison ? $convComparison['current'] : [];
        $prevConvData = $convComparison ? $convComparison['previous'] : NULL;
      }
      else {
        $convData = $this->client->getSitewideConversionTotals(
          $days, $goals, $country
        );
        $prevConvData = $this->client->getSitewidePrevConversionTotals(
          $days, $goals, $country
        );
      }

      $hasRevenue = $this->reportBuilder->goalsHaveRevenue($goals);
      $convKpi = $this->reportBuilder->printConversionKpi(
        $convData, $prevConvData, $hasRevenue
      );
      $headers = array_merge($headers, $convKpi['headers']);
      $row = array_merge($row, $convKpi['values']);
    }

    $io->table($headers, [$row]);
  }

  /**
   * Print a dimension data table with change and status columns.
   *
   * @param \Symfony\Component\Console\Style\SymfonyStyle $io
   *   The console output.
   * @param array<int, array<string, mixed>> $rows
   *   Enriched rows.
   * @param string $dimension
   *   The active dimension.
   */
  protected function printDimensionTable(SymfonyStyle $io, array $rows, string $dimension): void {
    if (empty($rows)) {
      $io->writeln('No data found.');
      return;
    }

    $dimLabel = $this->reportBuilder->getDimensionLabel($dimension);
    $headers = [$dimLabel, 'Change', 'Pageviews', 'Visitors', 'Status'];

    $tableRows = [];
    foreach ($rows as $row) {
      $key = (string) $row['key'];
      $changeStr = '–';
      $pctChange = $row['pct_change'] ?? NULL;
      if ($pctChange !== NULL && abs($pctChange) >= 0.1) {
        $arrow = $pctChange > 0 ? '▲' : '▼';
        $changeStr = $arrow . ' ' . number_format(abs($pctChange), 1) . '%';
      }

      $tableRows[] = [
        $key,
        $changeStr,
        number_format((int) $row['pageviews']),
        number_format((int) $row['visitors']),
        $row['status'] ?? 'stable',
      ];
    }

    $io->writeln('');
    $io->table($headers, $tableRows);
  }

  /**
   * Print a conversion dimension table.
   *
   * @param \Symfony\Component\Console\Style\SymfonyStyle $io
   *   The console output.
   * @param array<int, array<string, mixed>> $rows
   *   Enriched conversion rows.
   * @param bool $hasRevenue
   *   Whether to show the revenue column.
   * @param bool $isSitewide
   *   TRUE if sitewide (first col = Page), FALSE for entity (first col = Goal).
   */
  protected function printConversionDimensionTable(SymfonyStyle $io, array $rows, bool $hasRevenue, bool $isSitewide): void {
    if (empty($rows)) {
      $io->writeln('No conversion data found.');
      return;
    }

    $tableData = $this->reportBuilder->printConversionTable(
      $rows, $hasRevenue, $isSitewide
    );

    $io->writeln('');
    $io->table($tableData['headers'], $tableData['rows']);
  }

}
