<?php

namespace Drupal\memory_game\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides responses for the Memory Game module.
 */
class MemoryGameController extends ControllerBase
{

    /**
     * Generates the memory game grid.
     *
     * @param int|null $rows
     *   The number of rows.
     * @param int|null $columns
     *   The number of columns.
     *
     * @return \Symfony\Component\HttpFoundation\JsonResponse
     *   The formatted JSON response.
     */
    public function generateCardGrid($rows = null, $columns = null)
    {
        \Drupal::logger('memory_game')->debug('Rows: @rows, Columns: @columns', ['@rows' => $rows, '@columns' => $columns]);
        // Validate input parameters.
        if (!is_numeric($rows) || !is_numeric($columns) || $rows <= 0 || $columns <= 0 || $rows > 6 || $columns > 6 || ($rows % 2 != 0 && $columns % 2 != 0)) {
            return new JsonResponse(['error' => 'Invalid parameters.'], 400);
        }

        // Implement logic to generate the memory game grid.
        $uniqueCardCount = ($rows * $columns) / 2;
        $totalCardCount  = $rows * $columns;
        $uniqueCards     = ['D', 'G', 'S', 'B', 'R', 'A', 'N', 'W', 'Q', 'F', 'V', 'L', 'J', 'X'];

        shuffle($uniqueCards);

        $response = [
            'meta' => [
                'success'         => true,
                'cardCount'       => $totalCardCount,
                'uniqueCardCount' => $uniqueCardCount,
                'uniqueCards'     => array_slice($uniqueCards, 0, $uniqueCardCount),
            ],
            'data' => [
                'cards' => $this->generateGrid($uniqueCards, $rows, $columns),
            ],
        ];

        return new JsonResponse($response);
    }

    /**
     * Generates a 2-dimensional array representing the grid.
     *
     * @param array $uniqueCards
     *   An array of unique card values.
     * @param int $rows
     *   The number of rows.
     * @param int $columns
     *   The number of columns.
     *
     * @return array
     *   The generated grid.
     */
    private function generateGrid(array $uniqueCards, $rows, $columns)
    {
        $grid       = [];
        $cardValues = array_slice($uniqueCards, 0, ($rows * $columns) / 2);
        $cardValues = array_merge($cardValues, $cardValues);
        shuffle($cardValues);

        for ($i = 0; $i < $rows; $i++) {
            $grid[] = array_slice($cardValues, $i * $columns, $columns);
        }

        return $grid;
    }

}
