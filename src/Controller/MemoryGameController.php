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
        // Retrieve parameters from the URL
        $params  = $this->getParametersFromUrl();
        $rows    = $params['rows'];
        $columns = $params['columns'];

        // Validate input parameters.
        if ($response = $this->validateNumericParameters($rows, $columns)) {
            return $response;
        }
        if ($response = $this->validateGreaterThanZero($rows, $columns)) {
            return $response;
        }

        // check if greater than 6
        $limit = 6;
        if ($response = $this->validateNotExceedLimit($rows, $columns, $limit)) {
            return $response;
        }

        // check if both odd
        $validate_even_parameters = \Drupal::service('memory_game.validate_even_parameters');
        $response = $validate_even_parameters->validate();
        if ($response) {
            return $response;
        }

        // Implement logic to generate the memory game grid.
        $uniqueCardCount = ($rows * $columns) / 2;
        $totalCardCount  = $rows * $columns;
        $uniqueCards     = $this->generateUniqueCards();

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
    //generate function to display unique cards
    function generateUniqueCards()
    {
        //$uniqueLetterCards     = ['D', 'G', 'S', 'B', 'R', 'A', 'N', 'W', 'Q', 'F', 'V', 'L', 'J', 'X'];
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

        return $uniqueCards;
    }
    /**
     * Retrieves parameters from the URL.
     *
     * @return array
     *   An array of parameters.
     */
    private function getParametersFromUrl()
    {
        // Implement the logic to retrieve parameters from the URL.
        // For example:
        $request = \Drupal::request();
        $rows = $request->query->get('rows');
        $columns = $request->query->get('columns');

        return [
            'rows' => $rows,
            'columns' => $columns,
        ];
    }

    /**
     * Validate numeric input parameters.
     *
     * @param int $rows
     * @param int $columns
     *
     * @return JsonResponse|null
     */
    function validateNumericParameters($rows, $columns)
    {
        if (!is_numeric($rows) || !is_numeric($columns)) {
            return new JsonResponse([
                'meta' => [
                    'success' => false,
                    'message' => 'The values of `rows` and `columns` should be numeric.'
                ],
                'data' => '{ }',
            ], 400);
        }

        return null;
    }
    /**
     * Validate input parameters for being greater than zero.
     *
     * @param int $rows
     * @param int $columns
     *
     * @return JsonResponse|null
     */
    function validateGreaterThanZero($rows, $columns)
    {
        if ($rows <= 0 || $columns <= 0) {
            return new JsonResponse([
                'meta' => [
                    'success' => false,
                    'message' => 'The values of `rows` and `columns` should be greater than zero.'
                ],
                'data' => '{ }',
            ], 400);
        }

        return null;
    }
    /**
     * Validate input parameters for not exceeding the specified limit.
     *
     * @param int $rows
     * @param int $columns
     * @param int $limit
     *
     * @return JsonResponse|null
     */
    function validateNotExceedLimit($rows, $columns, $limit)
    {
        if ($rows > $limit || $columns > $limit) {
            return new JsonResponse([
                'meta' => [
                    'success' => false,
                    'message' => "The values of `rows` or `columns` should not exceed $limit."
                ],
                'data' => '{ }',
            ], 400);
        }

        return null;
    }
    /**
     * Validate input parameters for being even.
     *
     * @param int $rows
     * @param int $columns
     *
     * @return JsonResponse|null
     */
    function validateEvenParameters($rows, $columns)
    {
        if ($rows % 2 != 0 && $columns % 2 != 0) {
            return new JsonResponse([
                'meta' => [
                    'success' => false,
                    'message' => 'Either `rows` or `columns` should be even.'
                ],
                'data' => '{ }',
            ], 400);
        }

        return null;
    }
}
