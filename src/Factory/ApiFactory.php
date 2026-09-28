<?php

declare(strict_types=1);

namespace Scraper\Scraper\Factory;

use Scraper\Scraper\Api\AbstractApi;
use Scraper\Scraper\Exception\ScraperConfigurationException;
use Scraper\Scraper\Request\ScraperRequest;

final class ApiFactory
{
    /** @var array<class-string<ScraperRequest>, \ReflectionClass<AbstractApi>> */
    private static array $cache = [];

    /**
     * @return \ReflectionClass<AbstractApi>
     *
     * @throws ScraperConfigurationException
     */
    public static function getReflectionClass(ScraperRequest $request): \ReflectionClass
    {
        return self::$cache[$request::class] ??= self::resolve($request::class);
    }

    /**
     * @param class-string<ScraperRequest> $requestClass
     *
     * @return \ReflectionClass<AbstractApi>
     */
    private static function resolve(string $requestClass): \ReflectionClass
    {
        $apiClass = str_replace('Request', 'Api', $requestClass);

        if (!class_exists($apiClass)) {
            throw new ScraperConfigurationException(\sprintf('Api class "%s" not found for request "%s"', $apiClass, $requestClass));
        }

        if (!is_subclass_of($apiClass, AbstractApi::class)) {
            throw new ScraperConfigurationException(\sprintf('Api class "%s" must extend "%s"', $apiClass, AbstractApi::class));
        }

        $reflectionClass = new \ReflectionClass($apiClass);

        if (!$reflectionClass->isInstantiable()) {
            throw new ScraperConfigurationException(\sprintf('Api class "%s" is not instantiable', $apiClass));
        }

        return $reflectionClass;
    }
}
