<?php

declare(strict_types=1);

namespace App\Http;

/** Immutable HTTP request. Header names are stored lower-case. */
final class Request
{
    /** @var array<string, string> */
    private array $routeParams = [];

    /**
     * @param array<string, mixed>  $query
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        private readonly array $headers = [],
        public readonly string $body = '',
    ) {
    }

    public static function fromGlobals(): self
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (is_string($value) && str_starts_with((string) $key, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr((string) $key, 5)))] = $value;
            }
        }
        foreach (['CONTENT_TYPE' => 'content-type', 'CONTENT_LENGTH' => 'content-length'] as $key => $name) {
            if (isset($_SERVER[$key]) && is_string($_SERVER[$key])) {
                $headers[$name] = $_SERVER[$key];
            }
        }
        // Apache may hide the Authorization header from $_SERVER; getallheaders() still has it.
        if (!isset($headers['authorization']) && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strtolower((string) $name) === 'authorization') {
                    $headers['authorization'] = (string) $value;
                }
            }
        }
        $uri = is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/';
        $method = is_string($_SERVER['REQUEST_METHOD'] ?? null) ? $_SERVER['REQUEST_METHOD'] : 'GET';

        return new self(
            strtoupper($method),
            self::normalisePath((string) (parse_url($uri, PHP_URL_PATH) ?: '/')),
            $_GET,
            $headers,
            (string) file_get_contents('php://input'),
        );
    }

    /** Strips an optional "/api" prefix and trailing slashes, so /api/flows/ and /flows are the same route. */
    public static function normalisePath(string $path): string
    {
        if ($path === '/api' || str_starts_with($path, '/api/')) {
            $path = substr($path, 4);
        }
        $path = '/' . trim($path, '/');

        return $path;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function bearerToken(): ?string
    {
        $value = $this->header('authorization');
        if ($value === null || !preg_match('/^Bearer\s+([A-Za-z0-9]+)$/', trim($value), $m)) {
            return null;
        }

        return $m[1];
    }

    /** @param array<string, string> $params */
    public function withRouteParams(array $params): self
    {
        $clone = clone $this;
        $clone->routeParams = $params;

        return $clone;
    }

    public function routeParam(string $name): string
    {
        return $this->routeParams[$name] ?? '';
    }

    /**
     * Decodes the body as a JSON object.
     *
     * @return array<string, mixed>
     */
    public function json(int $maxBytes): array
    {
        if (strlen($this->body) > $maxBytes) {
            throw new HttpException(413, 'Request body too large', ['max_bytes' => $maxBytes]);
        }
        $data = json_decode($this->body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new HttpException(400, 'Invalid JSON');
        }
        if (!is_array($data) || ($data !== [] && array_is_list($data))) {
            throw new HttpException(400, 'Expected a JSON object');
        }

        /** @var array<string, mixed> $data */
        return $data;
    }
}
