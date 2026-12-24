<?php

declare(strict_types=1);

namespace Drupal\analyze_posthog\Command;

use Drupal\analyze_posthog\Service\PostHogClient;
use Drupal\Core\Config\ConfigFactoryInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the Analyze PostHog console commands.
 *
 * The commands are plain Symfony Console commands. They run in Drupal's own
 * console (vendor/bin/dr, Drupal 11.4+) and, through the thin subclasses in
 * src/Drush/Commands, in Drush 12 and 13.
 */
abstract class PostHogCommandBase extends Command {

  /**
   * The console that runs the command, for use in hints to the user.
   */
  protected const CONSOLE = 'vendor/bin/dr';

  /**
   * Constructs the command.
   */
  public function __construct(
    #[Autowire(service: 'analyze_posthog.client')]
    protected readonly PostHogClient $client,
    #[Autowire(service: 'config.factory')]
    protected readonly ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct();
  }

  /**
   * Checks that the module is configured, and logs an error if it is not.
   */
  protected function checkConfigured(OutputInterface $output): bool {
    if ($this->client->isConfigured()) {
      return TRUE;
    }
    $this->log($output, 'error', 'Not configured. Run: ' . static::CONSOLE . ' analyze-ph-status');
    return FALSE;
  }

  /**
   * Writes a message to the error output, the way Drush's logger does.
   *
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The command output.
   * @param string $level
   *   The level: error, warning or success.
   * @param string $message
   *   The message.
   */
  protected function log(OutputInterface $output, string $level, string $message): void {
    $style = match ($level) {
      'error' => 'fg=white;bg=red;options=bold',
      'warning' => 'fg=black;bg=yellow;options=bold',
      default => 'fg=white;bg=green;options=bold',
    };
    $message = OutputFormatter::escape($message);
    if ($level === 'error') {
      $message = "<$style> $message </>";
    }
    $stderr = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
    $stderr->writeln(" <$style>[$level]</> $message");
  }

}
