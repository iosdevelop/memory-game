<?php

namespace Drupal\memory_game;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides responses for the Memory Game module.
 */
class ValidateEvenParameters
{
    protected $requestStack;
    public function __construct(RequestStack $request_stack)
    {
        $this->requestStack = $request_stack;
    }
    public function validate()
    {
        $request = $this->requestStack->getCurrentRequest();
        $rows    = $request->query->get('rows');
        $columns = $request->query->get('columns');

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
