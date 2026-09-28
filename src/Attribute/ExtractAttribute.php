<?php

declare(strict_types=1);

namespace Scraper\Scraper\Attribute;

use Scraper\Scraper\Dto\ScraperConfig;
use Scraper\Scraper\Exception\ClassNotInitializedException;
use Scraper\Scraper\Exception\ScraperConfigurationException;
use Scraper\Scraper\Request\ScraperRequest;
use Scraper\Scraper\Service\PlaceholderResolver;

final class ExtractAttribute
{
    /** @var array<class-string<ScraperRequest>, list<array<string, mixed>>> attribute values per class, from the root parent to the class itself */
    private static array $attributesCache = [];

    private Scraper $scraperAttribute;
    private bool $hasScraperAttribute = false;

    public function __construct(
        private readonly ScraperRequest $request,
    ) {
        $this->scraperAttribute = new Scraper();
    }

    public static function extract(ScraperRequest $request): ScraperConfig
    {
        $self = new self($request);

        $self->traverseHierarchy();

        $annotation = $self->getScraperAnnotation();

        if (null === $annotation->method) {
            throw new ScraperConfigurationException('Method not found');
        }

        if (null === $annotation->scheme) {
            throw new ScraperConfigurationException('scheme is required');
        }

        if (null === $annotation->host || '' === trim($annotation->host)) {
            throw new ScraperConfigurationException('host is required');
        }

        return new ScraperConfig(
            $annotation->method,
            $annotation->scheme,
            $annotation->host,
            $annotation->path ?? '',
        );
    }

    private function getScraperAnnotation(): Scraper
    {
        if (!$this->hasScraperAttribute) {
            throw new ClassNotInitializedException('Class Scraper not found in Request class');
        }

        if (true === $this->request->isSsl()) {
            $this->scraperAttribute->scheme = Scheme::HTTPS;
        }

        if (false === $this->request->isSsl()) {
            $this->scraperAttribute->scheme = Scheme::HTTP;
        }

        return $this->scraperAttribute;
    }

    private function traverseHierarchy(): void
    {
        $attributes = self::$attributesCache[$this->request::class] ??= self::collectAttributes($this->request::class);

        foreach ($attributes as $vars) {
            $this->hasScraperAttribute = true;
            $this->extractAttribute($vars);
        }
    }

    /**
     * Reflection results are immutable for a given class: collect them once and reuse on every request.
     *
     * @param class-string<ScraperRequest> $class
     *
     * @return list<array<string, mixed>>
     */
    private static function collectAttributes(string $class): array
    {
        $collected = [];
        $reflectionClass = new \ReflectionClass($class);

        do {
            $attributes = $reflectionClass->getAttributes(Scraper::class);

            if ([] !== $attributes) {
                /** @var array<string, mixed> $vars */
                $vars = get_object_vars($attributes[0]->newInstance());
                array_unshift($collected, $vars);
            }
        } while ($reflectionClass = $reflectionClass->getParentClass());

        return $collected;
    }

    /**
     * @param array<string, mixed> $vars
     */
    private function extractAttribute(array $vars): void
    {
        $scraper = new Scraper();

        $this->initDefaultValues($scraper);

        $this->extractChildValues($scraper, $vars);

        $this->scraperAttribute = $scraper;
    }

    private function initDefaultValues(Scraper $scraper): void
    {
        $vars = get_object_vars($this->scraperAttribute);

        // Initializing class properties
        foreach ($vars as $property => $value) {
            $scraper->{$property} = $value;
        }
    }

    /**
     * @param array<string, mixed> $vars
     */
    private function extractChildValues(Scraper $scraper, array $vars): void
    {
        foreach ($vars as $property => $value) {
            if (null === $value) {
                continue;
            }

            if (!\is_string($value)) {
                $scraper->{$property} = $value;
                continue;
            }
            $value = PlaceholderResolver::resolve($value, $this->request);

            if ('path' === $property) {
                $this->handlePath($scraper, $value);
                continue;
            }

            $scraper->{$property} = $value;
        }
    }

    private function handlePath(Scraper $scraper, ?string $path = null): void
    {
        if (null === $path) {
            return;
        }

        if ('' !== $path && '/' === $path[0]) {
            $scraper->path = $path;

            return;
        }

        if (isset($scraper->path)) {
            $scraper->path = rtrim($scraper->path, '/') . '/' . ltrim($path, '/');

            return;
        }
        $scraper->path = $path;
    }
}
