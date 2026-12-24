<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Drush\Commands;

use Drupal\analyze_posthog\Command\PostHogCacheClearCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes analyze:posthog:cache-clear available to Drush 12 and 13.
 *
 * Drupal 11.4+ runs the parent class through vendor/bin/dr.
 */
#[AsCommand(
  name: 'analyze:posthog:cache-clear',
  description: 'Clear all cached PostHog analytics data.',
  aliases: ['analyze-ph-cc'],
)]
final class PostHogCacheClearCommand extends BaseCommand {

  use AutowireTrait;

}
