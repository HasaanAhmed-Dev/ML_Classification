<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\HttpException;

/** Input validation. Every method throws HttpException(422/400) with field-level details. */
final class Validator
{
    public const MIN_PASSWORD = 8;
    public const MAX_PASSWORD = 72;     // bcrypt only uses the first 72 bytes
    public const MAX_NAME = 100;
    public const MAX_FEATURES = 200;

    /**
     * @param array<string, mixed> $data
     * @return array{email: string, password: string, name: ?string}
     */
    public static function registration(array $data): array
    {
        $errors = [];
        $email = is_string($data['email'] ?? null) ? strtolower(trim($data['email'])) : '';
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 254) {
            $errors['email'] = 'A valid email address is required';
        }
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        if (strlen($password) < self::MIN_PASSWORD || strlen($password) > self::MAX_PASSWORD) {
            $errors['password'] = sprintf('Password must be %d to %d characters', self::MIN_PASSWORD, self::MAX_PASSWORD);
        }
        $name = $data['name'] ?? null;
        if ($name !== null && (!is_string($name) || mb_strlen(trim($name)) > self::MAX_NAME)) {
            $errors['name'] = sprintf('Name must be text of at most %d characters', self::MAX_NAME);
        }
        if ($errors !== []) {
            throw new HttpException(422, 'Validation failed', $errors);
        }
        $name = is_string($name) && trim($name) !== '' ? trim($name) : null;

        return ['email' => $email, 'password' => $password, 'name' => $name];
    }

    /**
     * @param array<string, mixed> $data
     * @return array{email: string, password: string}
     */
    public static function credentials(array $data): array
    {
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        if (!is_string($email) || !is_string($password) || $email === '' || $password === '') {
            throw new HttpException(422, 'Validation failed', ['credentials' => 'email and password are required']);
        }

        return ['email' => strtolower(trim($email)), 'password' => $password];
    }

    /**
     * Shape check of a feature object (name -> finite number). The ML service checks the exact feature list.
     *
     * @return array<string, float|int>
     */
    public static function features(mixed $data): array
    {
        if (!is_array($data) || $data === [] || array_is_list($data)) {
            throw new HttpException(400, 'Invalid input', ['features' => 'Expected a non-empty JSON object of feature name => number']);
        }
        if (count($data) > self::MAX_FEATURES) {
            throw new HttpException(400, 'Invalid input', ['features' => 'Too many fields']);
        }
        $problems = [];
        foreach ($data as $name => $value) {
            if (is_bool($value) || !(is_int($value) || is_float($value))) {
                $problems[(string) $name] = 'must be a number';
            } elseif (is_float($value) && !is_finite($value)) {
                $problems[(string) $name] = 'must be finite';
            }
        }
        if ($problems !== []) {
            throw new HttpException(400, 'Invalid input', array_slice($problems, 0, 10, true));
        }

        /** @var array<string, float|int> $data */
        return $data;
    }

    public static function page(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 1;
        }
        if (!is_string($value) || !ctype_digit($value) || (int) $value < 1 || (int) $value > 100000) {
            throw new HttpException(422, 'Validation failed', ['page' => 'must be a positive integer']);
        }

        return (int) $value;
    }
}
