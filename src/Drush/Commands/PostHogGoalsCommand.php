<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Drush\Commands;

use Drupal\analyze_posthog\Command\PostHogGoalsCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes analyze:posthog:goals available to Drush 12 and 13.
 *
 * Drupal 11.4+ runs the parent class through vendor/bin/dr.
 */
#[AsCommand(
  name: 'analyze:posthog:goals',
  description: 'List configured conversion goals with live event counts.',
  aliases: ['analyze-ph-goals'],
)]
final class PostHogGoalsCommand extends BaseCommand {

  use AutowireTrait;

  /**
   * {@inheritdoc}
   */
  protected const CONSOLE = 'drush';

}
