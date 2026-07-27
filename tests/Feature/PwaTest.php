<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The site is installable to a phone's home screen.
 *
 * The static assets live in public/ and are served by the web server, not by Laravel, so they are
 * asserted on disk rather than through the HTTP kernel — a $this->get('/manifest.webmanifest') here
 * would 404 even when the file is served perfectly in production.
 */
class PwaTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function manifest(): array
    {
        $path = public_path('manifest.webmanifest');
        $this->assertFileExists($path);

        $manifest = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($manifest, 'The manifest is not valid JSON.');

        return $manifest;
    }

    public function test_the_manifest_declares_what_an_installable_app_needs(): void
    {
        $manifest = $this->manifest();

        foreach (['name', 'short_name', 'start_url', 'scope', 'display', 'icons'] as $key) {
            $this->assertArrayHasKey($key, $manifest, "The manifest is missing \"{$key}\".");
        }

        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
    }

    public function test_the_manifest_offers_both_icon_sizes_chrome_requires(): void
    {
        $sizes = array_column($this->manifest()['icons'], 'sizes');

        // Chrome will not offer an install prompt without both.
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
    }

    public function test_a_maskable_icon_is_offered(): void
    {
        $purposes = array_column($this->manifest()['icons'], 'purpose');

        // Without one, Android crops the square icon into its own mask and clips the artwork.
        $this->assertContains('maskable', $purposes);
    }

    public function test_the_apple_touch_icon_exists(): void
    {
        // iOS ignores the manifest's icons entirely and uses this instead.
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
    }

    public function test_the_favicon_is_a_real_file_not_the_empty_placeholder(): void
    {
        $ico = public_path('favicon.ico');

        $this->assertFileExists($ico);

        // The Laravel skeleton ships a zero-byte favicon.ico, which browsers render as a blank tab.
        $this->assertGreaterThan(0, filesize($ico), 'favicon.ico is empty.');

        // ICO magic: reserved 0x0000, type 0x0001 (icon).
        $this->assertSame("\x00\x00\x01\x00", file_get_contents($ico, length: 4));

        foreach ([16, 32] as $size) {
            $png = public_path("icons/favicon-{$size}.png");
            $this->assertFileExists($png);
            $this->assertSame([$size, $size], array_slice((array) getimagesize($png), 0, 2));
        }
    }

    public function test_the_service_worker_precaches_the_offline_page(): void
    {
        $path = public_path('sw.js');
        $this->assertFileExists($path);

        $this->assertStringContainsString('offline.html', (string) file_get_contents($path));
    }

    public function test_the_offline_page_does_not_depend_on_build_assets(): void
    {
        $path = public_path('offline.html');
        $this->assertFileExists($path);

        $html = (string) file_get_contents($path);

        // It is shown precisely when the network is gone, so anything it links to would fail to
        // load. Styles have to be inline and there can be no reference to the Vite build output.
        $this->assertStringNotContainsString('/build/', $html);
        $this->assertStringNotContainsString('<script src', $html);
        $this->assertStringNotContainsString('rel="stylesheet"', $html);
    }

    public function test_pages_advertise_the_manifest_and_theme_colour(): void
    {
        Http::fake([
            '*/genre/movie/list*' => Http::response(['genres' => []], 200),
            '*/genre/tv/list*' => Http::response(['genres' => []], 200),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('rel="manifest"', escape: false)
            ->assertSee('manifest.webmanifest', escape: false)
            ->assertSee('name="theme-color"', escape: false)
            ->assertSee('rel="apple-touch-icon"', escape: false);
    }
}
