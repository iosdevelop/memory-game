<?php

namespace Drupal\memory_game;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\Core\DependencyInjection\ServiceProviderInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\ContainerAwareTrait;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Routing\RouteProviderInterface;

/**
 * Modifies the core service container to register the memory_game service.
 */
class MemoryGameServiceProvider extends ServiceProviderBase implements ServiceProviderInterface
{

    /**
     * {@inheritdoc}
     */
    public function register(ContainerBuilder $container)
    {
        // Register the memory_game service.
        $definition = new Definition('Drupal\memory_game\MemoryGame');
        $container->setDefinition('memory_game', $definition);
    }
}

/**
 * Implements hook_help().
 */
function memory_game_help($route_name, $route_match)
{
    switch ($route_name) {
        case 'help.page.memory_game':
            return '<p>' . t('A module that provides an HTTP API endpoint for a memory game.') . '</p>';
    }
}

/**
 * Implements hook_theme_suggestions_HOOK_alter() for block templates.
 */
function memory_game_theme_suggestions_block_alter(array &$suggestions, array $variables)
{
    // Add theme suggestions for blocks provided by the Memory Game module.
    $suggestions[] = 'block__memory_game_block';
}

/**
 * Implements hook_preprocess_HOOK() for block templates.
 */
function memory_game_preprocess_block(&$variables)
{
    // Add custom preprocess logic for blocks provided by the Memory Game module.
    $variables['custom_variable'] = 'Custom value';
}

/**
 * Provides a Memory Game module.
 */
class MemoryGame implements ContainerAwareInterface, ContainerInjectionInterface
{

    use ContainerAwareTrait;

    /**
     * The route_provider service.
     *
     * @var \Symfony\Cmf\Component\Routing\RouteProviderInterface
     */
    protected $routeProvider;

    /**
     * Constructs a new MemoryGame object.
     *
     * @param \Symfony\Cmf\Component\Routing\RouteProviderInterface $route_provider
     *   The route_provider service.
     */
    public function __construct(RouteProviderInterface $route_provider)
    {
        $this->routeProvider = $route_provider;
    }

    /**
     * {@inheritdoc}
     */
    public static function create(ContainerInterface $container)
    {
        return new static(
            $container->get('router.route_provider')
        );
    }

    /**
     * {@inheritdoc}
     */
    public function routes()
    {
        $route_collection = $this->routeProvider->routesByName();
        foreach ($route_collection as $route_name => $route) {
            if ($route->getPath() == '/memory-game/card-grid') {
                $route->setDefault('_controller', '\Drupal\memory_game\Controller\MemoryGameController::generateCardGrid');
            }
        }
    }

}
