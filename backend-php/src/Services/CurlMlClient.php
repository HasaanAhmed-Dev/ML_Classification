<?php

declare(strict_types=1);

namespace App\Services;

final class CurlMlClient implements MlClient
{
    private readonly string $baseUrl;

    public function __construct(string $baseUrl, private readonly int $timeoutSeconds = 10)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function health(): MlResult
    {
        return $this->request('GET', '/health', null);
    }

    public function predict(array $features): MlResult
    {
        return $this->request('POST', '/predict', json_encode($features, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    private function request(string $method, string $path, ?string $body): MlResult
    {
        $ch = curl_init($this->baseUrl . $path);
        if ($ch === false) {
            return new MlResult(502, ['error' => 'Model service unreachable']);
        }
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $options);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        if (!is_string($raw)) {
            return new MlResult(502, ['error' => 'Model service unreachable']);
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return new MlResult(502, ['error' => 'Model service returned an invalid response']);
        }

        /** @var array<string, mixed> $decoded */
        return new MlResult($status, $decoded);
    }
}
