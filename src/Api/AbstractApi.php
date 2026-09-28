<?php

declare(strict_types=1);

namespace Scraper\Scraper\Api;

use Scraper\Scraper\Dto\ScraperConfig;
use Scraper\Scraper\Factory\SerializerFactory;
use Scraper\Scraper\Request\ScraperRequest;
use Symfony\Component\Serializer\Serializer;
use Symfony\Contracts\HttpClient\ResponseInterface;

abstract class AbstractApi implements ApiInterface
{
    protected Serializer $serializer;

    public function __construct(
        protected ScraperRequest $request,
        protected ScraperConfig $scraper,
        protected ResponseInterface $response,
    ) {
        $this->serializer = SerializerFactory::getShared();
    }
}
