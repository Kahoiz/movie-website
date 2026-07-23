<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests render views that use @vite, but they don't exercise the asset pipeline.
        // Stub Vite out so tests don't require a built manifest / running dev server (e.g. in CI).
        $this->withoutVite();
    }
}
