<?php

declare(strict_types=1);

namespace Weatherline\Framework;

use Closure;
use Exception;

/**
 * Simple HTTP router.
 */
class Router
{
    /**
     * @var array<string, array<string, Closure(HttpRequest):HttpResponseInterface>>
     */
    private array $routeGroups = [];

    /**
     * Registers a new endpoint.
     *
     * For simplicity, path parameters are not supported; only exact matches are checked.
     *
     * @param string $method HTTP method, e.g. "GET" or "POST".
     * @param string $path Endpoint path, the path portion of the URL, e.g. "/hello".
     * @param Closure(HttpRequest):HttpResponseInterface $handler
     */
    public function addRoute(string $method, string $path, Closure $handler): void
    {
        $routeGroup = $this->routeGroups[$path] ?? [];
        $routeGroup[$method] = $handler;
        $this->routeGroups[$path] = $routeGroup;
    }

    /**
     * Processes the HTTP request and sends the response.
     */
    public function handleRequest(): void
    {
        $method = $_SERVER["REQUEST_METHOD"];
        $route = $_SERVER["REQUEST_URI"];

        // REQUEST_URI also contains the query string, thanks to PHP.
        [$path] = explode("?", $route);
        $path = rawurldecode($path);

        $routeGroup = $this->routeGroups[$path] ?? null;
        if ($routeGroup === null) {
            $res = new JsonHttpResponse(["error" => "Not found."], 404);
            $this->sendResponse($res);
            return;
        }
        $handler = $routeGroup[$method] ?? null;
        if ($handler === null) {
            $res = new JsonHttpResponse(["error" => "{$method} is not allowed."], 405);
            $this->sendResponse($res);
            return;
        }
        $request = HttpRequest::fromGlobals();
        try {
            $res = $handler($request);
        } catch (\Throwable $e) {
            $stack = $e->getTraceAsString();
            $res = new JsonHttpResponse([
                "error" => "szerveroldali hiba: {$e->getMessage()}",
                // This should never happen in practice, but it can help during development.
                "stackTrace" => $stack,
            ], 500);
        }
        $this->sendResponse($res);
    }

    private function sendResponse(HttpResponseInterface $response): void
    {
        http_response_code($response->getStatus());

        // There is only one example for now.
        if ($response instanceof JsonHttpResponse) {
            header("Content-Type: application/json");
        }

        $body = $response->getBody();
        if ($body !== null) {
            echo $body;
        }
    }
}
