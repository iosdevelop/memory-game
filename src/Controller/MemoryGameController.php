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
        $rows    = isset($_GET['rows']) ? ($_GET['rows']) : 3;
        $columns = isset($_GET['columns']) ? ($_GET['columns']) : 3;

        // Validate input parameters.
        //check if numeric
        if (!is_numeric($rows) || !is_numeric($columns))
            return new JsonResponse(['meta' => [
                'success' => false,
                'message' => 'The values of `rows` and `columns` should be numeric.'
            ],
                'data' => '{ }',
            ], 400);
        //check if equal to zero
        elseif ($rows <= 0 || $columns <= 0) {
            return new JsonResponse(['meta' => [
                'success' => false,
                'message' => 'The values of `rows` and `columns` should be greater than zero.'
            ],
                'data' => '{ }',
            ], 400);
        }
        // check if greater than 6
        elseif ($rows > 6 || $columns > 6) {
            return new JsonResponse(['meta' => [
                'success' => false,
                'message' => 'The values of `rows` or `columns` should not exceed 6.'
            ],
                'data' => '{ }',
            ], 400);
        }
        //check if both odd
        elseif ($rows % 2 != 0 && $columns % 2 != 0) {
            return new JsonResponse(['meta' => [
                'success' => false,
                'message' => 'Either `rows` or `columns` should be even.'
            ],
                'data' => '{ }',
            ], 400);
        }


        // Implement logic to generate the memory game grid.
        $uniqueCardCount = ($rows * $columns) / 2;
        $totalCardCount  = $rows * $columns;
        //$uniqueCards     = ['D', 'G', 'S', 'B', 'R', 'A', 'N', 'W', 'Q', 'F', 'V', 'L', 'J', 'X'];
        $uniqueCards = [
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

        // Convert the response to JSON with the desired format
        $jsonResponse = json_encode($response, JSON_PRETTY_PRINT);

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
     *   The generated grid made private so its not called from outside the class.
     */
    private function generateGrid(array $uniqueCards, $rows, $columns)
    {
        // Validate input parameters.
        if (!is_array($uniqueCards) || !is_numeric($rows) || !is_numeric($columns) || $rows <= 0 || $columns <= 0) {
            // You can customize the error handling based on your application's requirements.
            throw new \InvalidArgumentException('Invalid input parameters for generating the grid.');
        }

        // Ensure that the number of unique cards is sufficient for the grid.
        $requiredCardCount = $rows * $columns / 2;
        if (count($uniqueCards) < $requiredCardCount) {
            // You can customize the error handling based on your application's requirements.
            throw new \RuntimeException('Insufficient unique cards for generating the grid.');
        }
        // Generate the 2-dimensional array representing the grid.
        $grid       = [];
        $cardValues = array_slice($uniqueCards, 0, $requiredCardCount);
        $cardValues = array_merge($cardValues, $cardValues);
        shuffle($cardValues);

        for ($i = 0; $i < $rows; $i++) {
            $grid[] = array_slice($cardValues, $i * $columns, $columns);
        }

        return $grid;
    }
}
