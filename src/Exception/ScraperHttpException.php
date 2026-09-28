<?php

declare(strict_types=1);

namespace Scraper\Scraper\Exception;

class ScraperHttpException extends ScraperException
{
    /** Maximum length of the response body embedded in the exception message (full body stays in getResponseContent()) */
    public const int MESSAGE_CONTENT_MAX_LENGTH = 1000;

    public function __construct(
        string $message,
        private readonly int $statusCode,
        private readonly string $url,
        private readonly string $responseContent = '',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public static function buildMessage(int $statusCode, string $url, string $content): string
    {
        if (\strlen($content) > self::MESSAGE_CONTENT_MAX_LENGTH) {
            $content = substr($content, 0, self::MESSAGE_CONTENT_MAX_LENGTH) . '... (truncated)';
        }

        return \sprintf('HTTP %d returned for %s: %s', $statusCode, $url, $content);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getResponseContent(): string
    {
        return $this->responseContent;
    }
}
