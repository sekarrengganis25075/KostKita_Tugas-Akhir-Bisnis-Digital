<?php

namespace Tests;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/** Dasar test fitur: database di-reset lalu diisi data demo (DatabaseSeeder). */
abstract class FeatureTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    protected function listing(string $name): Listing
    {
        return Listing::where('name', $name)->firstOrFail();
    }
}
