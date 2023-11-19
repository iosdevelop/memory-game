<?

namespace Drupal\memory_game;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Symphone\Component\DependencyInjection\ContainerAwareInterface;

/**
 *Provides a service for generating unique cards
 */
class MemoryGameService implements ContainerAwareInterface
{
    /**
     * Generates an array of unique cards
     *
     * @return array
     * The array of unique cards
     */
    public function generateUniqueCards()
    {
        return [
            'Spider-Man',
            'Iron Man',
            'Thor',
            'Hulk',
            'Captain America',
            'Black Widow',
            'Doctor Strange',
            'Black Panther',
            'Wolverine',
            'Quicksilver',
            'Falcon',
            'Vision',
            'Loki',
            'Jean Grey',
            'Professor X',
        ];
    }
    /**
     *{@inheritDoc}
     */
    public static function create(ContainerAwareInterface $containe)
    {
        return new static();
    }

    /**
     *{@inheritDoc}
     */
    public function __construct()
    {

    }
}
