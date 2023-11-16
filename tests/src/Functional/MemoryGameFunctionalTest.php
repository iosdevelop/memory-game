<?php

namespace Drupal\Tests\memory_game\Functional;

use Drupal\Tests\BrowserTestBase;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Client;

/**
 * Tests the functionality of the Memory Game module.
 *
 * @group memory_game
 */
class MemoryGameFunctionalTest extends BrowserTestBase
{
    /**
     * @var \GuzzleHttp\ClientInterface
     */
    protected $httpClient;

    /**
     * {@inheritdoc}
     */
    protected static $modules = ['memory_game'];

    /**
     * {@inheritdoc}
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->httpClient = new Client();
    }

    /**
     * Tests the memory game endpoint.
     */
    public function testMemoryGameEndpoint(): void
    {
        $url = $this->buildUrl('memory-game/card-grid', ['rows' => 2, 'columns' => 2]);

        try {
            // Make a GET request to the memory game endpoint.
            $response = $this->httpClient->get($url);
            $this->assertEquals(200, $response->getStatusCode(), 'The memory game endpoint returns a 200 status code.');

            // Decode the JSON response.
            $data = json_decode($response->getBody(), TRUE);

            // Check the structure of the JSON response.
            $this->assertArrayHasKey('meta', $data, 'The response contains a "meta" key.');
            $this->assertArrayHasKey('data', $data, 'The response contains a "data" key.');
            $this->assertArrayHasKey('cards', $data['data'], 'The response contains a "cards" key.');
        } catch (RequestException $exception) {
            // Handle request exception.
            $this->fail('An exception occurred while making a request to the memory game endpoint: ' . $exception->getMessage());
        }
    }
}
