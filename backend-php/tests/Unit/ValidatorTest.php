<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Http\HttpException;
use App\Services\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testValidRegistrationIsNormalised(): void
    {
        $out = Validator::registration(['email' => '  Analyst@Example.COM ', 'password' => 'long-enough', 'name' => ' Ana ']);
        self::assertSame(['email' => 'analyst@example.com', 'password' => 'long-enough', 'name' => 'Ana'], $out);
    }

    public function testNameIsOptional(): void
    {
        self::assertNull(Validator::registration(['email' => 'a@b.io', 'password' => '12345678'])['name']);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidRegistrations(): array
    {
        return [
            'missing email' => [['password' => '12345678'], 'email'],
            'bad email' => [['email' => 'not-an-email', 'password' => '12345678'], 'email'],
            'short password' => [['email' => 'a@b.io', 'password' => '1234567'], 'password'],
            'password too long' => [['email' => 'a@b.io', 'password' => str_repeat('x', 73)], 'password'],
            'numeric password' => [['email' => 'a@b.io', 'password' => 12345678], 'password'],
            'name too long' => [['email' => 'a@b.io', 'password' => '12345678', 'name' => str_repeat('n', 101)], 'name'],
        ];
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('invalidRegistrations')]
    public function testInvalidRegistrationIs422(array $input, string $field): void
    {
        try {
            Validator::registration($input);
            self::fail('Expected HttpException');
        } catch (HttpException $e) {
            self::assertSame(422, $e->status);
            self::assertArrayHasKey($field, $e->details);
        }
    }

    public function testCredentialsRequireBothFields(): void
    {
        $this->expectException(HttpException::class);
        Validator::credentials(['email' => 'a@b.io']);
    }

    public function testValidFeaturesPass(): void
    {
        self::assertSame(['a' => 1, 'b' => 2.5], Validator::features(['a' => 1, 'b' => 2.5]));
    }

    /** @return array<string, array{mixed}> */
    public static function invalidFeatures(): array
    {
        return [
            'empty object' => [[]],
            'json list' => [[1, 2, 3]],
            'string value' => [['a' => 'abc']],
            'boolean value' => [['a' => true]],
            'null value' => [['a' => null]],
            'infinite value' => [['a' => INF]],
            'not an object' => ['text'],
            'too many fields' => [array_fill_keys(array_map(fn (int $i): string => "f$i", range(1, 201)), 1)],
        ];
    }

    #[DataProvider('invalidFeatures')]
    public function testInvalidFeaturesAre400(mixed $input): void
    {
        try {
            Validator::features($input);
            self::fail('Expected HttpException');
        } catch (HttpException $e) {
            self::assertSame(400, $e->status);
        }
    }

    public function testPageParsing(): void
    {
        self::assertSame(1, Validator::page(null));
        self::assertSame(3, Validator::page('3'));
        $this->expectException(HttpException::class);
        Validator::page('-1');
    }
}
