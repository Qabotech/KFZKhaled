<?php

namespace Tests\Feature;

use Tests\TestCase;

class ShopConfigTest extends TestCase
{
    public function test_opening_hours_cover_every_iso_weekday_with_valid_intervals(): void
    {
        $hours = config('shop.opening_hours');

        $this->assertSame([1, 2, 3, 4, 5, 6, 7], array_keys($hours));

        foreach ($hours as $intervals) {
            $previousClose = '00:00';

            foreach ($intervals as [$open, $close]) {
                $this->assertMatchesRegularExpression('/^\d{2}:\d{2}$/', $open);
                $this->assertMatchesRegularExpression('/^\d{2}:\d{2}$/', $close);
                $this->assertTrue($open < $close, "{$open} must be before {$close}");
                $this->assertTrue($previousClose <= $open, 'Intervals must be sorted and must not overlap');
                $previousClose = $close;
            }
        }
    }

    public function test_booking_settings_are_sane(): void
    {
        $booking = config('shop.booking');

        $this->assertSame('Europe/Berlin', config('shop.timezone'));
        $this->assertGreaterThan(0, $booking['slot_step_minutes']);
        $step = $booking['slot_step_minutes'];
        $this->assertTrue(60 % $step === 0 || $step % 60 === 0, 'Step must divide an hour or be whole hours');
        $this->assertGreaterThanOrEqual(1, $booking['capacity']);
        $this->assertGreaterThan(0, $booking['horizon_days']);
        $this->assertSame(12, $booking['retention_months']);
    }

    public function test_mail_sender_name_is_never_the_laravel_placeholder(): void
    {
        $this->assertNotSame('Example', config('mail.from.name'));
    }
}
