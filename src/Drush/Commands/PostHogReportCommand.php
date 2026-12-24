<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Drush\Commands;

use Drupal\analyze_posthog\Command\PostHogReportCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes analyze:posthog:report available to Drush 12 and 13.
 *
 * Drupal 11.4+ runs the parent class through vendor/bin/dr.
 */
#[AsCommand(
  name: 'analyze:posthog:report',
  description: 'Sitewide PostHog analytics report; matches the admin report page.',
  aliases: ['analyze-ph-report'],
)]
final class PostHogReportCommand extends BaseCommand {

  use AutowireTrait;

  /**
   * {@inheritdoc}
   */
  protected const CONSOLE = 'drush';

}
