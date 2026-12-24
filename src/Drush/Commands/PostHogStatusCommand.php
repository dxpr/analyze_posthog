<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Drush\Commands;

use Drupal\analyze_posthog\Command\PostHogStatusCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes analyze:posthog:status available to Drush 12 and 13.
 *
 * Drupal 11.4+ runs the parent class through vendor/bin/dr.
 */
#[AsCommand(
  name: 'analyze:posthog:status',
  description: 'Check PostHog API connection status.',
  aliases: ['analyze-ph-status'],
)]
final class PostHogStatusCommand extends BaseCommand {

  use AutowireTrait;

}
