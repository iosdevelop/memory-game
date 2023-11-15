<?php

namespace Drupal\memory_game;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\DependencyInjection\ContainerInjectionTrait;
use Drupal\Core\Routing\RouteSubscriberBase;

/**
 * Provides dynamic routes for the Memory Game module.
 */
class MemoryGame extends RouteSubscriberBase implements ContainerInjectionInterface
{

    use ContainerInjectionTrait;

    /**
     * {@inheritdoc}
     */
    protected function alterRoutes(&$collection)
    {
        // Check if the route exists and alter it.
        if ($route = $collection->get('memory_game.card_grid')) {
            $route->setDefault('_controller', '\Drupal\memory_game\Controller\MemoryGameController::generateCardGrid');
        }
    }

    /**
     * {@inheritdoc}
     */
    protected function getModuleName()
    {
        return 'memory_game';
    }
}
