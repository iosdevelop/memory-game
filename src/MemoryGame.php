<?php

namespace Drupal\memory_game;

use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerAwareTrait;

/**
 * Provides a Memory Game module.
 */
class MemoryGame implements ContainerAwareInterface
{

    use ContainerAwareTrait;

    /**
     * {@inheritdoc}
     */
    public static function create(ContainerInterface $container)
    {
        return new static($container->get('router.route_provider'));
    }

    /**
     * {@inheritdoc}
     */
    public function routes()
    {
        $route_collection = $this->routeProvider->routesByProvider('memory_game');
        foreach ($route_collection as $route) {
            if ($route->getPath() == '/memory-game/card-grid') {
                $route->setDefaults([
                    '_controller' => '\Drupal\memory_game\Controller\MemoryGameController::generateCardGrid',
                ]);
            }
        }
    }
}
