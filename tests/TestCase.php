<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Never read hours synced on this machine (storage/app/private/opening-hours.json):
        // tests start from config('shop.opening_hours').
        Storage::fake('local');
    }
}
