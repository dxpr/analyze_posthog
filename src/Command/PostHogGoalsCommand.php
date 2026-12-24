<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Lists the conversion goals.
 */
#[AsCommand(
  name: 'analyze:posthog:goals',
  description: 'List configured conversion goals with live event counts.',
  aliases: ['analyze-ph-goals'],
)]
class PostHogGoalsCommand extends PostHogCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    if (!$this->checkConfigured($output)) {
      return self::SUCCESS;
    }

    $config = $this->configFactory->get('analyze_posthog.settings');
    $goals = $config->get('conversion_goals') ?: [];

    if (empty($goals)) {
      $this->log($output, 'warning', 'No conversion goals configured. Add goals at /admin/config/analyze/posthog.');
      return self::SUCCESS;
    }

    // Fetch available events for counts.
    $availableEvents = $this->client->getAvailableEvents();
    $eventCounts = [];
    foreach ($availableEvents as $eventData) {
      $eventCounts[$eventData['event']] = $eventData['count'];
    }

    $headers = ['ID', 'Label', 'Event', 'Last 30d events'];
    $rows = [];
    foreach ($goals as $goal) {
      $count = $eventCounts[$goal['event']] ?? 0;
      $rows[] = [
        $goal['id'],
        $goal['label'],
        $goal['event'],
        number_format($count),
      ];
    }

    (new SymfonyStyle($input, $output))->table($headers, $rows);
    return self::SUCCESS;
  }

}
