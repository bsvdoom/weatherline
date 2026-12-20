<?php

declare(strict_types=1);

namespace Weatherline\Framework;

/**
 * HTTP response.
 *
 * Every concrete HTTP response type must implement this interface.
 */
interface HttpResponseInterface
{
    /**
     * HTTP status code (100–599).
     */
    public function getStatus(): int;

    /**
     * HTTP response body.
     */
    public function getBody(): string|null;
}
