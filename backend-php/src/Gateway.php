<?php
declare(strict_types=1);

/**
 * PHP API gateway for the IoMT attack-stage classifier.
 *
 * PHP cannot load the scikit-learn model, so this layer sits in front of the Python model service:
 *   browser/Angular -> PHP gateway (validation, CORS, logging) -> Flask model service -> prediction
 * The feature list stays defined in ONE place (the model bundle); the model service checks it.
 */
final class Gateway
{
    private const MAX_BODY_BYTES = 65536;

    public function __construct(private string $mlServiceUrl, private int $timeoutSeconds = 10)
    {
        $this->mlServiceUrl = rtrim($mlServiceUrl, '/');
    }

    public static function maxBodyBytes(): int
    {
        return self::MAX_BODY_BYTES;
    }

    /**
     * Basic shape check of a decoded JSON body.
     * @return string[] list of problems (empty array = acceptable)
     */
    public static function validate(mixed $data): array
    {
        if (!is_array($data) || $data === [] || array_is_list($data)) {
            return ['Body must be a non-empty JSON object of feature name => number'];
        }
        $problems = [];
        foreach ($data as $name => $value) {
            if (is_bool($value) || !(is_int($value) || is_float($value))) {
                $problems[] = "Field '$name' must be a number";
            } elseif (is_float($value) && !is_finite($value)) {
                $problems[] = "Field '$name' must be finite";
            }
        }
        return $problems;
    }

    /** @return array{0:int,1:array} HTTP status and decoded JSON body of the model service */
    public function predict(array $features): array
    {
        return $this->request('POST', '/predict', json_encode($features, JSON_THROW_ON_ERROR));
    }

    /** @return array{0:int,1:array} */
    public function modelHealth(): array
    {
        return $this->request('GET', '/health', null);
    }

    /** @return array{0:int,1:array} */
    private function request(string $method, string $path, ?string $body): array
    {
        $ch = curl_init($this->mlServiceUrl . $path);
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
        $error = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return [502, ['error' => 'Model service unreachable', 'detail' => $error]];
        }
        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return [502, ['error' => 'Model service returned an invalid response']];
        }
        return [$status, $decoded];
    }
}
