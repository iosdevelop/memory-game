<?php

declare(strict_types=1);

namespace Drupal\memory_game\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\memory_game\CardGrid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Serves the card-grid API.
 *
 * All validation and grid building lives in CardGrid; see that class for the
 * response format. ControllerBase's AutowireTrait injects CardGrid.
 */
final class MemoryGameController extends ControllerBase
{
    public function __construct(private readonly CardGrid $cardGrid)
    {
    }

    /**
     * GET /memory-game/card-grid?rows=R&columns=C
     */
    public function cardGrid(Request $request): JsonResponse
    {
        // all() rather than get(): get() throws on non-scalar values such as
        // ?rows[]=2, which should be a 400 from CardGrid, not an exception.
        $query = $request->query->all();
        $result = $this->cardGrid->handle($query['rows'] ?? null, $query['columns'] ?? null);

        return new JsonResponse($result['body'], $result['status']);
    }
}
