<?php

declare(strict_types=1);

namespace Weatherline\Framework;

/**
 * HTTP request.
 *
 * The framework passes an object of this type to endpoint handler functions.
 */
class HttpRequest
{
    /**
     * @param array<string, string|list<string>> $query Request query parameters.
     */
    public function __construct(
        public readonly array $query,
        // Leave the rest for now.
    ) {
    }

    /**
     * Creates a request from PHP global variables.
     */
    public static function fromGlobals(): HttpRequest
    {
        return new HttpRequest(
            query: $_GET,
        );
    }
}
