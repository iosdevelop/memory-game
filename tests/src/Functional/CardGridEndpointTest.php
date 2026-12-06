<?php

declare(strict_types=1);

namespace Drupal\Tests\memory_game\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the card-grid endpoint inside a real Drupal site.
 *
 * The response contract itself is covered by the CardGrid unit tests; this
 * checks the wiring: routing, autowiring, access, caching and hook_help.
 */
#[Group('memory_game')]
#[RunTestsInSeparateProcesses]
final class CardGridEndpointTest extends BrowserTestBase
{
    protected static $modules = ['memory_game', 'help', 'page_cache'];

    protected $defaultTheme = 'stark';

    private const PATH = 'memory-game/card-grid';

    /**
     * @param array<string, mixed> $query
     *
     * @return array<string, mixed>
     */
    private function getJson(array $query): array
    {
        $body = $this->drupalGet(self::PATH, ['query' => $query]);
        $this->assertSession()->responseHeaderContains('Content-Type', 'application/json');
        return json_decode($body, true, flags: JSON_THROW_ON_ERROR);
    }

    public function testAnonymousWithAccessContent(): void
    {
        $anonymous = Role::load(RoleInterface::ANONYMOUS_ID);
        $this->assertNotNull($anonymous);
        $this->grantPermissions($anonymous, ['access content']);

        $data = $this->getJson(['rows' => 4, 'columns' => 6]);
        $this->assertSession()->statusCodeEquals(200);
        $this->assertTrue($data['meta']['success']);
        $this->assertCount(4, $data['data']['cards']);
        $this->assertCount(6, $data['data']['cards'][0]);

        // Must never come from the page cache: every request reshuffles. A
        // repeat request would be a HIT if the response were cacheable.
        $this->getJson(['rows' => 4, 'columns' => 6]);
        $this->assertSession()->responseHeaderContains('X-Drupal-Cache', 'UNCACHEABLE');

        $data = $this->getJson(['rows' => 6, 'columns' => 6]);
        $this->assertSession()->statusCodeEquals(400);
        $this->assertSame('too_many_cards', $data['errors'][0]['code']);

        // Non-scalar query values are a 400 from CardGrid, not an exception.
        $data = $this->getJson(['rows' => ['2'], 'columns' => 2]);
        $this->assertSession()->statusCodeEquals(400);
        $this->assertSame('not_integer', $data['errors'][0]['code']);
    }

    public function testDeniedWithoutAccessContent(): void
    {
        $this->drupalGet(self::PATH, ['query' => ['rows' => 2, 'columns' => 2]]);
        $this->assertSession()->statusCodeEquals(403);
    }

    public function testHelpPage(): void
    {
        $this->drupalLogin($this->drupalCreateUser(['access help pages']));
        $this->drupalGet('admin/help/memory_game');
        $this->assertSession()->statusCodeEquals(200);
        $this->assertSession()->pageTextContains('returns a shuffled memory game grid as JSON');
    }
}
