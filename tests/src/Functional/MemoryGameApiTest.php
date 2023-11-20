<?php

namespace Drupal\Tests\memory_game\Functional;

use Drupal\Tests\BrowserTestBase;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Client;

/**
 * Tests the HTTP API functionality of the Memory Game module.
 *
 * @group memory_game
 */
class MemoryGameApiTest extends BrowserTestBase
{

    /**
     * {@inheritdoc}
     */
    protected static $modules = ['memory_game'];

    /**
     * @var \GuzzleHttp\ClientInterface
     */
    protected $httpClient;

    /**
     * {@inheritdoc}
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->httpClient = new Client();
    }

    /**
     * Tests the memory game API endpoint.
     */
    public function testMemoryGameApiEndpoint(): void
    {
        $url = $this->buildUrl('memory-game/card-grid', ['rows' => 2, 'columns' => 2]);

        try {
            // Make a GET request to the memory game API endpoint.
            $response = $this->httpClient->get($url);
            $this->assertEquals(200, $response->getStatusCode(), 'The memory game API endpoint returns a 200 status code.');

            // Decode the JSON response.
            $data = json_decode($response->getBody(), TRUE);

            // Check the structure of the JSON response.
            $this->assertArrayHasKey('meta', $data, 'The response contains a "meta" key.');
            $this->assertArrayHasKey('data', $data, 'The response contains a "data" key.');
            $this->assertArrayHasKey('cards', $data['data'], 'The response contains a "cards" key.');
        } catch (RequestException $exception) {
            // Handle request exception.
            $this->fail('An exception occurred while making a request to the memory game API endpoint: ' . $exception->getMessage());
        }
    }

}
