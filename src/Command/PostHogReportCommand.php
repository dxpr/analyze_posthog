<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Prints the sitewide PostHog report.
 */
#[AsCommand(
  name: 'analyze:posthog:report',
  description: 'Sitewide PostHog analytics report; matches the admin report page.',
  aliases: ['analyze-ph-report'],
)]
class PostHogReportCommand extends PostHogReportCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addOption('days', NULL, InputOption::VALUE_OPTIONAL, 'Date range in days (7, 14, 28, 90, 180, 365).', 28)
      ->addOption('dimension', NULL, InputOption::VALUE_OPTIONAL, 'Primary dimension: referrer, country, device, browser, page, conversion.', 'referrer')
      ->addOption('country', NULL, InputOption::VALUE_OPTIONAL, 'Filter by country name (e.g., "United States").', '')
      ->addOption('status', NULL, InputOption::VALUE_OPTIONAL, 'Filter by status: all, up, down, new, lost.', 'all')
      ->addOption('search', NULL, InputOption::VALUE_OPTIONAL, 'Filter dimension keys by text (case-insensitive contains).', '')
      ->addOption('limit', NULL, InputOption::VALUE_OPTIONAL, 'Number of rows to display.', 20);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    if (!$this->checkConfigured($output)) {
      return self::SUCCESS;
    }

    $io = new SymfonyStyle($input, $output);
    $days = (int) ($input->getOption('days') ?? 1);
    $dimension = $input->getOption('dimension') ?? 'referrer';
    $country = $input->getOption('country') ?? '';
    $statusFilter = $input->getOption('status') ?? 'all';
    $searchFilter = $input->getOption('search') ?? '';
    $limit = (int) ($input->getOption('limit') ?? 1);
    $config = $this->configFactory->get('analyze_posthog.settings');
    $goals = $config->get('conversion_goals') ?: [];

    // Validate conversion dimension.
    if ($dimension === 'conversion' && empty($goals)) {
      $this->log($output, 'error', 'No conversion goals configured. Add goals at /admin/config/analyze/posthog.');
      return self::SUCCESS;
    }

    $io->writeln('');
    $io->writeln('Period: ' . $this->reportBuilder->buildDateCaption($days));
    if (!empty($country)) {
      $io->writeln('Country: ' . $country);
    }
    $io->writeln('');

    // KPI summary: passes country filter (matches sitewide UI).
    $summary = $this->client->getSitewideMetricsWithComparison(
      $days, $country
    );
    if ($summary && $summary['current']) {
      $this->printKpiTable($io, $summary, $goals, '', $days, $country);
    }

    // Handle conversion dimension.
    if ($dimension === 'conversion') {
      $currentRows = $this->client->getSitewideConversions(
        $days, $goals, $country
      );
      $prevRows = $this->client->getSitewidePrevConversions(
        $days, $goals, $country
      );
      $hasRevenue = $this->reportBuilder->goalsHaveRevenue($goals);
      $enriched = $this->reportBuilder->enrichConversionComparison(
        $currentRows, $prevRows
      );
      $enriched = $this->reportBuilder->filterRows(
        $enriched, $statusFilter, $searchFilter
      );
      $enriched = array_slice($enriched, 0, $limit);

      $this->printConversionDimensionTable($io, $enriched, $hasRevenue, TRUE);
      return self::SUCCESS;
    }

    // Dimension data with enrichment via ReportBuilder (matches sitewide UI).
    $currentRows = $this->client->getSitewideDimensionData(
      $days, $dimension, 100, $country
    );
    $prevRows = $this->client->getSitewidePrevDimensionData(
      $days, $dimension, 100, $country
    );
    $enriched = $this->reportBuilder->enrichWithComparison(
      $currentRows, $prevRows
    );

    // Apply filters and limit (matches sitewide UI).
    $enriched = $this->reportBuilder->filterRows(
      $enriched, $statusFilter, $searchFilter
    );
    $enriched = array_slice($enriched, 0, $limit);

    $this->printDimensionTable($io, $enriched, $dimension);
    return self::SUCCESS;
  }

}
