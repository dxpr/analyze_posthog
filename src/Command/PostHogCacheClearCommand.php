<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Command;

use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\analyze_posthog\Service\PostHogClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Clears the cached PostHog data.
 */
#[AsCommand(
  name: 'analyze:posthog:cache-clear',
  description: 'Clear all cached PostHog analytics data.',
  aliases: ['analyze-ph-cc'],
)]
class PostHogCacheClearCommand extends PostHogCommandBase {

  /**
   * Constructs the command.
   */
  public function __construct(
    #[Autowire(service: 'analyze_posthog.client')]
    PostHogClient $client,
    #[Autowire(service: 'config.factory')]
    ConfigFactoryInterface $configFactory,
    #[Autowire(service: 'cache_tags.invalidator')]
    protected readonly CacheTagsInvalidatorInterface $cacheTagsInvalidator,
  ) {
    parent::__construct($client, $configFactory);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $this->cacheTagsInvalidator->invalidateTags(['analyze_posthog']);
    $this->log($output, 'success', 'PostHog analytics cache cleared.');
    return self::SUCCESS;
  }

}
