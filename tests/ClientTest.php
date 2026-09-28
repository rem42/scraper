<?php

declare(strict_types=1);

namespace Scraper\Scraper\Tests;

use PHPUnit\Framework\TestCase;
use Scraper\Scraper\Client;
use Scraper\Scraper\Exception\ScraperException;
use Scraper\Scraper\Exception\ScraperHttpException;
use Scraper\Scraper\Exception\ScraperNotFoundException;
use Scraper\Scraper\Tests\Fixtures\TestRequestAuth;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * @internal
 */
final class ClientTest extends TestCase
{
    public function testSend(): void
    {
        $responseInterface = $this->createMock(ResponseInterface::class);
        $responseInterface
            ->method('getStatusCode')->willReturn(200)
        ;

        $httpClient = $this->createMock(HttpClientInterface::class);
        $httpClient
            ->method('request')->willReturn($responseInterface)
        ;
        $client = new Client($httpClient);

        $request = new TestRequestAuth();

        $result = $client->send($request);

        $this->assertTrue($result);
    }

    public function testResponseWithException(): void
    {
        $exception = $this->createMock(ServerExceptionInterface::class);
        $httpClient = $this->createMock(HttpClientInterface::class);
        $httpClient
            ->method('request')->willThrowException($exception)
        ;
        $client = new Client($httpClient);

        $request = new TestRequestAuth();
        $this->expectException(\Exception::class);

        $client->send($request);
    }

    public function testSendWrongStatusCode(): void
    {
        $responseInterface = $this->createMock(ResponseInterface::class);
        $responseInterface
            ->method('getStatusCode')->willReturn(404)
        ;

        $httpClient = $this->createMock(HttpClientInterface::class);
        $httpClient
            ->method('request')->willReturn($responseInterface)
        ;

        $client = new Client($httpClient);

        $request = new TestRequestAuth();
        $this->expectException(\Exception::class);

        $client->send($request);
    }

    public function testSendNotFoundThrowsNotFoundException(): void
    {
        $client = new Client($this->createHttpClient(404, 'not found body'));

        try {
            $client->send(new TestRequestAuth());
            $this->fail('ScraperNotFoundException expected');
        } catch (ScraperNotFoundException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
            $this->assertSame('https://host-test.api/path/to/endpoint', $exception->getUrl());
            $this->assertSame('not found body', $exception->getResponseContent());
        }
    }

    public function testSendServerErrorThrowsHttpExceptionWithoutWrapping(): void
    {
        $client = new Client($this->createHttpClient(500, 'server error'));

        try {
            $client->send(new TestRequestAuth());
            $this->fail('ScraperHttpException expected');
        } catch (ScraperHttpException $exception) {
            $this->assertNotInstanceOf(ScraperNotFoundException::class, $exception);
            $this->assertSame(500, $exception->getStatusCode());
            $this->assertSame(500, $exception->getCode());
            $this->assertSame('server error', $exception->getResponseContent());
        }
    }

    public function testHttpExceptionMessageIsTruncated(): void
    {
        $body = str_repeat('a', ScraperHttpException::MESSAGE_CONTENT_MAX_LENGTH + 100);
        $client = new Client($this->createHttpClient(500, $body));

        try {
            $client->send(new TestRequestAuth());
            $this->fail('ScraperHttpException expected');
        } catch (ScraperHttpException $exception) {
            $this->assertStringEndsWith('... (truncated)', $exception->getMessage());
            $this->assertSame($body, $exception->getResponseContent());
        }
    }

    public function testTransportErrorIsWrapped(): void
    {
        $previous = $this->createStub(TransportExceptionInterface::class);
        $httpClient = $this->createStub(HttpClientInterface::class);
        $httpClient->method('request')->willThrowException($previous);

        try {
            (new Client($httpClient))->send(new TestRequestAuth());
            $this->fail('ScraperException expected');
        } catch (ScraperException $exception) {
            $this->assertNotInstanceOf(ScraperHttpException::class, $exception);
            $this->assertSame($previous, $exception->getPrevious());
            $this->assertStringContainsString('https://host-test.api/path/to/endpoint', $exception->getMessage());
        }
    }

    private function createHttpClient(int $statusCode, string $content): HttpClientInterface
    {
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn($statusCode);
        $response->method('getContent')->willReturn($content);

        $httpClient = $this->createStub(HttpClientInterface::class);
        $httpClient->method('request')->willReturn($response);

        return $httpClient;
    }
}
