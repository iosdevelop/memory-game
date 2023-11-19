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
     * The Memory Game service.
     *
     * @var \Drupal\memory_game\MemoryGameService
     */

    protected $memoryGameService;

    /**
     * Constructs a new MemoryGameController object.
     *
     * @param \Drupal\memory_game\MemoryGameService $memory_game_service
     *   The Memory Game service.
     */
    public function __construct(MemoryGameService $memory_game_service)
    {
        $this->memoryGameService = $memory_game_service;
    }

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
        // Retrieve parameters from the URL
        $rows    = isset($_GET['rows']) ? intval($_GET['rows']) : 4;
        $columns = isset($_GET['columns']) ? intval($_GET['columns']) : 6;

        // Validate input parameters.
        if (!is_numeric($rows) || !is_numeric($columns) || $rows <= 0 || $columns <= 0 || $rows > 6 || $columns > 6 || ($rows % 2 != 0 && $columns % 2 != 0)) {
            return new JsonResponse(['error' => 'Invalid parameters. Please check the values of rows = ' . $rows . ' and columns = ' . $columns . '. Ensure they are numeric, greater than 0, not exceeding 6, and either both even or both odd.'], 400);
        }

        // Implement logic to generate the memory game grid.
        $uniqueCardCount = ($rows * $columns) / 2;
        $totalCardCount  = $rows * $columns;
        //$uniqueCards     = ['D', 'G', 'S', 'B', 'R', 'A', 'N', 'W', 'Q', 'F', 'V', 'L', 'J', 'X'];
        // $uniqueCards    = [
        //     'Spider-Man',
        //     'Iron Man',
        //     'Thor',
        //     'Hulk',
        //     'Captain America',
        //     'Black Widow',
        //     'Doctor Strange',
        //     'Black Panther',
        //     'Wolverine',
        //     'Quicksilver',
        //     'Falcon',
        //     'Vision',
        //     'Loki',
        //     'Jean Grey',
        //     'Professor X',
        // ];
        $uniqueCards = $this->generateUniqueCards();
        // Shuffle the unique cards to randomize their order.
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
        // Generate the 2-dimensional array representing the grid.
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
