<?php

namespace Tests\Unit;

use App\Http\Requests\Appointments\StoreAppointmentRequest;
use App\Rules\GermanLicensePlate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GermanLicensePlateTest extends TestCase
{
    /** @return array{valid: array<string, string>, invalid: list<string>} */
    private static function samples(): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/../fixtures/license-plates.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return array<string, array{string, string}> */
    public static function validPlates(): array
    {
        $cases = [];

        foreach (self::samples()['valid'] as $input => $normalized) {
            $cases[$input] = [$input, $normalized];
        }

        return $cases;
    }

    /** @return array<string, array{string}> */
    public static function invalidPlates(): array
    {
        return array_combine(
            array_map(fn (string $p): string => "'{$p}'", self::samples()['invalid']),
            array_map(fn (string $p): array => [$p], self::samples()['invalid']),
        );
    }

    private function passes(string $value): bool
    {
        $passed = true;
        (new GermanLicensePlate)->validate('vehicle_plate', $value, function () use (&$passed): void {
            $passed = false;
        });

        return $passed;
    }

    #[DataProvider('validPlates')]
    public function test_valid_plates_pass_and_normalize(string $input, string $normalized): void
    {
        $this->assertTrue($this->passes($input));
        $this->assertSame($normalized, GermanLicensePlate::normalize($input));
    }

    #[DataProvider('invalidPlates')]
    public function test_invalid_plates_fail(string $input): void
    {
        $this->assertFalse($this->passes($input));
    }

    /** The client regexes in resources/js/booking/validation.ts must match the server ones. */
    public function test_client_patterns_match_the_server(): void
    {
        $ts = (string) file_get_contents(__DIR__.'/../../resources/js/booking/validation.ts');

        $this->assertMatchesRegularExpression("/export const PLATE_PATTERN = '([^']+)';/", $ts);
        preg_match("/export const PLATE_PATTERN = '([^']+)';/", $ts, $plate);
        $this->assertSame(GermanLicensePlate::PATTERN, $plate[1]);

        preg_match("/export const PHONE_PATTERN = '([^']+)';/", $ts, $phone);
        // TS string literal escapes the backslash; PHP has delimiters.
        $this->assertSame(StoreAppointmentRequest::PHONE_PATTERN, '/'.str_replace('\\\\', '\\', $phone[1]).'/');

        $this->assertStringContainsString(GermanLicensePlate::MESSAGE, $ts);
    }
}
