<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Checks the connection to the PostHog API.
 */
#[AsCommand(
  name: 'analyze:posthog:status',
  description: 'Check PostHog API connection status.',
  aliases: ['analyze-ph-status'],
)]
class PostHogStatusCommand extends PostHogCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    if (!$this->client->isConfigured()) {
      $this->log($output, 'error', 'PostHog is not configured. Configure at /admin/config/analyze/posthog.');
      return self::SUCCESS;
    }

    $io = new SymfonyStyle($input, $output);
    $config = $this->configFactory->get('analyze_posthog.settings');
    $io->writeln('Host: ' . $config->get('host'));
    $io->writeln('Project ID: ' . $config->get('project_id'));
    $io->writeln('API key: ' . (empty($config->get('personal_api_key')) ? 'Not set' : 'Set (phx_...)'));
    $io->writeln('Date range: ' . $config->get('date_range') . ' days');
    $io->writeln('Cache TTL: ' . $config->get('cache_ttl') . 's');

    if ($this->client->testConnection()) {
      $this->log($output, 'success', 'Connection successful.');
    }
    else {
      $this->log($output, 'error', 'Connection failed. Check your credentials at /admin/config/analyze/posthog.');
    }

    return self::SUCCESS;
  }

}
