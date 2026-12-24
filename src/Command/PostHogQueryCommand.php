<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Prints the PostHog report of one page.
 */
#[AsCommand(
  name: 'analyze:posthog:query',
  description: 'Fetch PostHog analytics data for a URL; matches the entity Analyze tab.',
  aliases: ['analyze-ph-query'],
)]
class PostHogQueryCommand extends PostHogReportCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('url', InputArgument::REQUIRED, 'A path like /pricing.')
      ->addOption('days', NULL, InputOption::VALUE_OPTIONAL, 'Date range in days (7, 14, 28, 90, 180, 365).', 28)
      ->addOption('dimension', NULL, InputOption::VALUE_OPTIONAL, 'Primary dimension: referrer, country, device, browser, conversion.', 'referrer')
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
    $pathname = $this->resolvePath($input->getArgument('url'));
    $days = (int) ($input->getOption('days') ?? 1);
    $dimension = $input->getOption('dimension') ?? 'referrer';
    $statusFilter = $input->getOption('status') ?? 'all';
    $searchFilter = $input->getOption('search') ?? '';
    $limit = (int) ($input->getOption('limit') ?? 1);
    $config = $this->configFactory->get('analyze_posthog.settings');
    $goals = $config->get('conversion_goals') ?: [];

    // Validate dimension.
    if ($dimension === 'conversion' && empty($goals)) {
      $this->log($output, 'error', 'No conversion goals configured. Add goals at /admin/config/analyze/posthog.');
      return self::SUCCESS;
    }

    $io->writeln('');
    $io->writeln('Path: ' . $pathname);
    $io->writeln('Period: ' . $this->reportBuilder->buildDateCaption($days));
    $io->writeln('');

    // KPI summary: always show comparison (matches entity UI).
    $data = $this->client->getPageMetricsWithComparison($pathname, $days);
    if ($data === NULL || $data['current'] === NULL) {
      $this->log($output, 'warning', 'No data available for this path.');
      return self::SUCCESS;
    }
    $this->printKpiTable($io, $data, $goals, $pathname, $days);

    // Handle conversion dimension.
    if ($dimension === 'conversion') {
      $convData = $this->client->getPageConversions($pathname, $days, $goals);
      $convComparison = $this->client->getPageConversionsWithComparison(
        $pathname, $days, $goals
      );

      // Transform goals into rows.
      $currentRows = [];
      foreach ($convData['goals'] as $goalData) {
        $currentRows[] = [
          'key' => $goalData['label'],
          'conversions' => $goalData['conversions'],
          'revenue' => $goalData['revenue'],
          'pageviews' => $goalData['conversions'],
          'visitors' => 0,
        ];
      }
      $prevRows = [];
      if ($convComparison && $convComparison['previous']) {
        foreach ($convComparison['previous']['goals'] as $goalData) {
          $prevRows[] = [
            'key' => $goalData['label'],
            'conversions' => $goalData['conversions'],
            'revenue' => $goalData['revenue'],
            'pageviews' => $goalData['conversions'],
            'visitors' => 0,
          ];
        }
      }

      $hasRevenue = $this->reportBuilder->goalsHaveRevenue($goals);
      $enriched = $this->reportBuilder->enrichConversionComparison(
        $currentRows, $prevRows
      );
      $enriched = $this->reportBuilder->filterRows(
        $enriched, $statusFilter, $searchFilter
      );
      $enriched = array_slice($enriched, 0, $limit);

      $this->printConversionDimensionTable($io, $enriched, $hasRevenue, FALSE);
      return self::SUCCESS;
    }

    // Dimension breakdown with enrichment (matches entity UI).
    $currentRows = $this->client->getDimensionData(
      $pathname, $days, $dimension, 100
    );
    $prevRows = $this->client->getPreviousPeriodDimensionData(
      $pathname, $days, $dimension, 100
    );
    $enriched = $this->reportBuilder->enrichWithComparison(
      $currentRows, $prevRows
    );

    // Apply filters and limit (matches entity UI).
    $enriched = $this->reportBuilder->filterRows(
      $enriched, $statusFilter, $searchFilter
    );
    $enriched = array_slice($enriched, 0, $limit);

    $this->printDimensionTable($io, $enriched, $dimension);
    return self::SUCCESS;
  }

  /**
   * Resolve a path for API queries.
   *
   * @param string $url
   *   A path or URL.
   *
   * @return string
   *   The pathname.
   */
  protected function resolvePath(string $url): string {
    // Strip protocol and host if full URL is given.
    if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
      $parsed = parse_url($url);
      return $parsed['path'] ?? '/';
    }

    // Ensure leading slash.
    if (!str_starts_with($url, '/')) {
      $url = '/' . $url;
    }

    return $url;
  }

}
