<?php

declare(strict_types=1);

namespace Drupal\memory_game;

use Random\Randomizer;

/**
 * Builds the card-grid API response.
 *
 * Plain PHP with no Drupal dependencies, so the whole API contract can be
 * unit tested. The controller only reads the query and wraps the result in a
 * JsonResponse.
 *
 * Success (200):
 * - meta: success, rows, columns, cardCount, uniqueCardCount, uniqueCards,
 *   limits.
 * - errors: an empty list.
 * - data: {cards: string[rows][columns]}.
 *
 * Failure (400):
 * - meta: success = false, limits.
 * - errors: a list of {code, field, message}; field is NULL for errors that
 *   involve both sides.
 * - data: NULL.
 */
final class CardGrid {

  /**
   * The most rows or columns a grid can have.
   */
  public const MAX_SIDE = 6;

  /**
   * The card faces used when no deck is given.
   */
  public const DEFAULT_DECK = [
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

  /**
   * The unique card faces, re-indexed from zero.
   *
   * @var list<string>
   */
  private readonly array $deck;

  /**
   * Constructs a CardGrid.
   *
   * @param list<string> $deck
   *   The card faces. Each face appears twice in a grid, so the largest grid
   *   holds count($deck) * 2 cards.
   * @param \Random\Randomizer $randomizer
   *   The shuffler. Tests pass a seeded engine for repeatable grids.
   */
  public function __construct(
    array $deck = self::DEFAULT_DECK,
    private readonly Randomizer $randomizer = new Randomizer(),
  ) {
    if ($deck === []) {
      throw new \InvalidArgumentException('The deck needs at least one card.');
    }
    if (count(array_unique($deck)) !== count($deck)) {
      throw new \InvalidArgumentException('Every card in the deck must be unique.');
    }
    $this->deck = array_values($deck);
  }

  /**
   * Validates the requested size and builds the response.
   *
   * @param mixed $rows
   *   The raw "rows" query value: usually a string, NULL when absent.
   * @param mixed $columns
   *   The raw "columns" query value.
   *
   * @return array{status: int, body: array<string, mixed>}
   *   The HTTP status code and the JSON body.
   */
  public function handle(mixed $rows, mixed $columns): array {
    $errors = [];
    $r = $this->parseSide('rows', $rows, $errors);
    $c = $this->parseSide('columns', $columns, $errors);

    // Rules about both sides only make sense once each side is valid.
    if ($r !== NULL && $c !== NULL) {
      if ($r % 2 !== 0 && $c % 2 !== 0) {
        $errors[] = $this->error('both_odd', NULL, 'Either `rows` or `columns` must be even, so every card has a pair.');
      }
      elseif ($r * $c > $this->maxCards()) {
        $message = sprintf(
          'A %dx%d grid needs %d cards; the most this deck supports is %d.',
          $r,
          $c,
          $r * $c,
          $this->maxCards(),
        );
        $errors[] = $this->error('too_many_cards', NULL, $message);
      }
    }

    if ($errors !== [] || $r === NULL || $c === NULL) {
      return [
        'status' => 400,
        'body' => [
          'meta' => ['success' => FALSE, 'limits' => $this->limits()],
          'errors' => $errors,
          'data' => NULL,
        ],
      ];
    }

    $pairs = intdiv($r * $c, 2);
    $unique = array_slice($this->randomizer->shuffleArray($this->deck), 0, $pairs);
    $cells = $this->randomizer->shuffleArray([...$unique, ...$unique]);

    return [
      'status' => 200,
      'body' => [
        'meta' => [
          'success' => TRUE,
          'rows' => $r,
          'columns' => $c,
          'cardCount' => $r * $c,
          'uniqueCardCount' => $pairs,
          'uniqueCards' => $unique,
          'limits' => $this->limits(),
        ],
        'errors' => [],
        'data' => ['cards' => array_chunk($cells, $c)],
      ],
    ];
  }

  /**
   * Returns the largest number of cards a grid can hold with this deck.
   */
  public function maxCards(): int {
    return count($this->deck) * 2;
  }

  /**
   * Returns the size limits, so clients can offer only valid grids.
   *
   * @return array{maxSide: int, maxCards: int}
   *   The largest side length and the largest total card count.
   */
  private function limits(): array {
    return ['maxSide' => self::MAX_SIDE, 'maxCards' => $this->maxCards()];
  }

  /**
   * Parses one side length, adding an error to $errors if it is invalid.
   *
   * Accepts an int, or a string holding a whole number (surrounding
   * whitespace allowed). Rejects floats, decimals, exponents and arrays.
   *
   * @param string $field
   *   The query field name, "rows" or "columns".
   * @param mixed $value
   *   The raw query value.
   * @param list<array{code: string, field: ?string, message: string}> $errors
   *   The errors so far; an error for this field is appended.
   *
   * @return int<1, max>|null
   *   The side length (1 to MAX_SIDE), or NULL if it was invalid.
   */
  private function parseSide(string $field, mixed $value, array &$errors): ?int {
    if ($value === NULL || (is_string($value) && trim($value) === '')) {
      $errors[] = $this->error('missing', $field, "`$field` is required.");
      return NULL;
    }

    $int = match (TRUE) {
      is_int($value) => $value,
      is_string($value) && preg_match('/^\s*[+-]?\d+\s*$/', $value) === 1 => (int) trim($value),
      default => NULL,
    };
    if ($int === NULL) {
      $errors[] = $this->error('not_integer', $field, "`$field` must be a whole number.");
      return NULL;
    }

    if ($int < 1 || $int > self::MAX_SIDE) {
      $errors[] = $this->error('out_of_range', $field, sprintf('`%s` must be between 1 and %d.', $field, self::MAX_SIDE));
      return NULL;
    }

    return $int;
  }

  /**
   * Builds one error entry.
   *
   * @param string $code
   *   A stable, machine-readable code such as "out_of_range".
   * @param string|null $field
   *   The field at fault, or NULL when the error involves both sides.
   * @param string $message
   *   A human-readable explanation.
   *
   * @return array{code: string, field: ?string, message: string}
   *   The error entry.
   */
  private function error(string $code, ?string $field, string $message): array {
    return ['code' => $code, 'field' => $field, 'message' => $message];
  }

}
