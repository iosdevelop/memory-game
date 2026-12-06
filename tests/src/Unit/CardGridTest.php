<?php

declare(strict_types=1);

namespace Drupal\Tests\memory_game\Unit;

use Drupal\memory_game\CardGrid;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Tests the card grid API contract without a Drupal site.
 */
#[CoversClass(CardGrid::class)]
#[Group('memory_game')]
final class CardGridTest extends TestCase {

  /**
   * Returns a CardGrid with the default deck and a seeded shuffler.
   */
  private function grid(int $seed = 1): CardGrid {
    return new CardGrid(CardGrid::DEFAULT_DECK, new Randomizer(new Mt19937($seed)));
  }

  /**
   * Provides valid sizes, including the README cases that should succeed.
   *
   * @return array<string, array{mixed, mixed}>
   *   Rows and columns, keyed by case name.
   */
  public static function validSizes(): array {
    return [
      '4x6 (README)' => [4, 6],
      '3x6 (README)' => [3, 6],
      '6x5 uses the whole deck' => [6, 5],
      '1x2 smallest' => [1, 2],
      'numeric strings from a query' => ['2', '4'],
      'surrounding whitespace' => [' 2 ', '2'],
    ];
  }

  /**
   * Tests that valid sizes give a full grid of matched pairs.
   *
   * @param mixed $rows
   *   The raw rows value.
   * @param mixed $columns
   *   The raw columns value.
   */
  #[DataProvider('validSizes')]
  public function testValidGrid(mixed $rows, mixed $columns): void {
    $result = $this->grid()->handle($rows, $columns);
    $r = (int) $rows;
    $c = (int) $columns;

    $this->assertSame(200, $result['status']);
    $body = $result['body'];
    $this->assertTrue($body['meta']['success']);
    $this->assertSame($r, $body['meta']['rows']);
    $this->assertSame($c, $body['meta']['columns']);
    $this->assertSame($r * $c, $body['meta']['cardCount']);
    $this->assertSame($r * $c / 2, $body['meta']['uniqueCardCount']);
    $this->assertSame(['maxSide' => 6, 'maxCards' => 30], $body['meta']['limits']);
    $this->assertSame([], $body['errors']);

    $cards = $body['data']['cards'];
    $this->assertCount($r, $cards);
    foreach ($cards as $row) {
      $this->assertCount($c, $row);
    }

    // Every unique card appears exactly twice, and nothing else appears.
    $unique = $body['meta']['uniqueCards'];
    $this->assertCount($r * $c / 2, array_unique($unique));
    $counts = array_count_values(array_merge(...$cards));
    ksort($counts);
    $expected = array_fill_keys($unique, 2);
    ksort($expected);
    $this->assertSame($expected, $counts);
    foreach ($unique as $card) {
      $this->assertContains($card, CardGrid::DEFAULT_DECK);
    }
  }

  /**
   * Provides invalid input, and the errors each should produce.
   *
   * @return array<string, array{mixed, mixed, list<array{string, ?string}>}>
   *   Rows, columns and expected [code, field] pairs, keyed by case name.
   */
  public static function invalidSizes(): array {
    return [
      // README cases.
      '0x6 (README)' => [0, 6, [['out_of_range', 'rows']]],
      '10x6 (README)' => [10, 6, [['out_of_range', 'rows']]],
      '3x3 (README)' => [3, 3, [['both_odd', NULL]]],
      '6x6 (README) needs 18 pairs, deck has 15' => [6, 6, [['too_many_cards', NULL]]],
      'Ax6 (README)' => ['A', 6, [['not_integer', 'rows']]],
      // Edge cases.
      'missing rows' => [NULL, 4, [['missing', 'rows']]],
      'empty rows' => ['', 4, [['missing', 'rows']]],
      'both missing' => [NULL, NULL, [['missing', 'rows'], ['missing', 'columns']]],
      'decimal' => ['2.5', 4, [['not_integer', 'rows']]],
      'float' => [2.0, 4, [['not_integer', 'rows']]],
      'exponent' => ['2e0', 4, [['not_integer', 'rows']]],
      'negative' => [-2, 4, [['out_of_range', 'rows']]],
      'array from rows[]=2' => [['2'], 4, [['not_integer', 'rows']]],
      'both fields bad' => ['x', 0, [['not_integer', 'rows'], ['out_of_range', 'columns']]],
    ];
  }

  /**
   * Tests that invalid input gives a 400 with the expected error codes.
   *
   * @param mixed $rows
   *   The raw rows value.
   * @param mixed $columns
   *   The raw columns value.
   * @param list<array{string, ?string}> $expectedErrors
   *   Expected [code, field] pairs, in order.
   */
  #[DataProvider('invalidSizes')]
  public function testInvalidGrid(mixed $rows, mixed $columns, array $expectedErrors): void {
    $result = $this->grid()->handle($rows, $columns);

    $this->assertSame(400, $result['status']);
    $body = $result['body'];
    $this->assertFalse($body['meta']['success']);
    $this->assertSame(['maxSide' => 6, 'maxCards' => 30], $body['meta']['limits']);
    $this->assertNull($body['data']);

    $actual = array_map(fn (array $e) => [$e['code'], $e['field']], $body['errors']);
    $this->assertSame($expectedErrors, $actual);
    foreach ($body['errors'] as $error) {
      $this->assertNotSame('', $error['message']);
    }
  }

  /**
   * Tests that the same seed gives the same grid.
   */
  public function testSameSeedGivesSameGrid(): void {
    $this->assertSame(
      $this->grid(42)->handle(4, 6),
      $this->grid(42)->handle(4, 6),
    );
  }

  /**
   * Tests that different seeds give different grids.
   */
  public function testDifferentSeedsShuffle(): void {
    $this->assertNotSame(
      $this->grid(1)->handle(4, 6)['body']['data']['cards'],
      $this->grid(2)->handle(4, 6)['body']['data']['cards'],
    );
  }

  /**
   * Tests that a bigger deck raises the card limit.
   */
  public function testLimitGrowsWithDeck(): void {
    $deck = array_map(fn (int $i) => "Card $i", range(1, 18));
    $result = (new CardGrid($deck))->handle(6, 6);

    $this->assertSame(200, $result['status']);
    $this->assertSame(['maxSide' => 6, 'maxCards' => 36], $result['body']['meta']['limits']);
  }

  /**
   * Tests that a deck with duplicate faces is rejected.
   */
  public function testDuplicateDeckEntriesAreRejected(): void {
    $this->expectException(\InvalidArgumentException::class);
    new CardGrid(['Thor', 'Thor']);
  }

  /**
   * Tests that an empty deck is rejected.
   */
  public function testEmptyDeckIsRejected(): void {
    $this->expectException(\InvalidArgumentException::class);
    new CardGrid([]);
  }

}
