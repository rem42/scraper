<?php

declare(strict_types=1);

namespace Scraper\Scraper;

use Scraper\Scraper\Attribute\ExtractAttribute;
use Scraper\Scraper\Builder\RequestOptionBuilder;
use Scraper\Scraper\Exception\ScraperException;
use Scraper\Scraper\Exception\ScraperHttpException;
use Scraper\Scraper\Exception\ScraperNotFoundException;
use Scraper\Scraper\Factory\ApiFactory;
use Scraper\Scraper\Request\RequestException;
use Scraper\Scraper\Request\ScraperRequest;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class Client
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {}

    /**
     * @return array<object>|bool|object|string
     *
     * @throws ScraperException
     */
    public function send(ScraperRequest $request): object|bool|string|array
    {
        $config = ExtractAttribute::extract($request);
        $options = RequestOptionBuilder::build($request);

        // Resolve the Api class before the HTTP call: a misconfiguration must not trigger a network request
        $apiReflectionClass = ApiFactory::getReflectionClass($request);

        $method = $config->getMethod();
        $url = $config->url();

        try {
            $response = $this->httpClient->request($method, $url, $options);
            $statusCode = $response->getStatusCode();
        } catch (ExceptionInterface $exception) {
            throw new ScraperException(\sprintf('Cannot get response from %s %s: %s', $method, $url, $exception->getMessage()), \is_int($exception->getCode()) ? $exception->getCode() : 0, $exception);
        }

        if ($this->shouldThrow($request) && ($statusCode < 200 || $statusCode >= 300)) {
            throw $this->createHttpException($response, $statusCode, $url);
        }

        $apiInstance = $apiReflectionClass->newInstance($request, $config, $response);

        return $apiInstance->execute();
    }

    private function shouldThrow(ScraperRequest $request): bool
    {
        return !$request instanceof RequestException || $request->isThrow();
    }

    private function createHttpException(ResponseInterface $response, int $statusCode, string $url): ScraperHttpException
    {
        try {
            $content = $response->getContent(false);
        } catch (ExceptionInterface) {
            $content = '';
        }

        $message = ScraperHttpException::buildMessage($statusCode, $url, $content);

        if (404 === $statusCode) {
            return new ScraperNotFoundException($message, $statusCode, $url, $content);
        }

        return new ScraperHttpException($message, $statusCode, $url, $content);
    }
}
