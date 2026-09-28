<?php

declare(strict_types=1);

namespace Scraper\Scraper\Service;

use Scraper\Scraper\Request\ScraperRequest;

final class PlaceholderResolver
{
    /**
     * Replaces every `{name}` with the value returned by `$request->getName()`.
     * Placeholders without matching getter are left untouched.
     */
    public static function resolve(string $value, ScraperRequest $request): string
    {
        if (!str_contains($value, '{')) {
            return $value;
        }

        return preg_replace_callback(
            '/\{([^}]+)}/',
            static function (array $matches) use ($request): string {
                $method = 'get' . ucfirst($matches[1]);

                if (!method_exists($request, $method)) {
                    return $matches[0];
                }

                return self::stringify($request->{$method}());
            },
            $value
        );
    }

    private static function stringify(mixed $value): string
    {
        if ($value instanceof \Stringable) {
            return (string) $value;
        }

        if ($value instanceof \BackedEnum) {
            return (string) $value->value;
        }

        if (\is_scalar($value)) {
            return (string) $value;
        }

        return '';
    }
}
