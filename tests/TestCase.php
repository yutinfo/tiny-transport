<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Feature tests assert behaviour, not compiled assets: don't require
        // public/build/manifest.json to exist when a view calls @vite.
        $this->withoutVite();
    }

    /**
     * Built file (public/build) that Vite serves for a source entry, read
     * from the committed manifest. Call withVite() before the request.
     */
    protected function viteEntryFile(string $entry): string
    {
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);

        return $manifest[$entry]['file'];
    }

    /**
     * A real session belongs to one user. AuthenticateSession (web group)
     * logs out a session whose stored password hash belongs to someone else,
     * so switching users inside one test must start a fresh session — just
     * like a different browser would.
     */
    public function actingAs($user, $guard = null)
    {
        $current = $this->app['auth']->guard($guard)->user();

        if ($current && ! $current->is($user)) {
            $this->flushSession();
        }

        return parent::actingAs($user, $guard);
    }
}
