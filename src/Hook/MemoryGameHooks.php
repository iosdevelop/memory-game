<?php

declare(strict_types=1);

namespace Drupal\memory_game\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Hook implementations for memory_game.
 */
final class MemoryGameHooks
{
    use StringTranslationTrait;

    /**
     * Implements hook_help().
     */
    #[Hook('help')]
    public function help(string $route_name, RouteMatchInterface $route_match): ?string
    {
        if ($route_name !== 'help.page.memory_game') {
            return null;
        }

        return '<p>' . $this->t('Provides an HTTP API endpoint, <code>/memory-game/card-grid?rows=R&amp;columns=C</code>, that returns a shuffled memory game grid as JSON.') . '</p>';
    }
}
