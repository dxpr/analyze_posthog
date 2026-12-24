<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Drush\Commands;

use Drupal\analyze_posthog\Command\PostHogQueryCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes analyze:posthog:query available to Drush 12 and 13.
 *
 * Drupal 11.4+ runs the parent class through vendor/bin/dr.
 */
#[AsCommand(
  name: 'analyze:posthog:query',
  description: 'Fetch PostHog analytics data for a URL; matches the entity Analyze tab.',
  aliases: ['analyze-ph-query'],
)]
final class PostHogQueryCommand extends BaseCommand {

  use AutowireTrait;

  /**
   * {@inheritdoc}
   */
  protected const CONSOLE = 'drush';

}
