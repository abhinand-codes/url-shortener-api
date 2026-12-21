<?php

namespace Tests\Feature;

use App\Models\ShortUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShortUrlApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeShortUrl(string $url = 'https://laravel.com/docs'): ShortUrl
    {
        $id = $this->postJson('/api/short-urls', ['original_url' => $url])
            ->assertCreated()
            ->json('code');

        return ShortUrl::where('code', $id)->firstOrFail();
    }

    public function test_it_creates_a_short_url_with_a_base62_code(): void
    {
        $response = $this->postJson('/api/short-urls', ['original_url' => 'https://laravel.com/docs']);

        $response->assertCreated()
            ->assertJsonStructure(['code', 'original_url', 'short_url'])
            ->assertJsonPath('original_url', 'https://laravel.com/docs');

        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]+$/', $response->json('code'));
        $this->assertDatabaseHas('short_urls', ['code' => $response->json('code'), 'clicks' => 0]);
    }

    public function test_each_url_gets_a_unique_code(): void
    {
        $first = $this->makeShortUrl('https://example.com/one');
        $second = $this->makeShortUrl('https://example.com/two');

        $this->assertNotSame($first->code, $second->code);
    }

    public function test_it_rejects_a_missing_or_invalid_url(): void
    {
        $this->postJson('/api/short-urls', [])->assertUnprocessable()->assertJsonValidationErrors('original_url');
        $this->postJson('/api/short-urls', ['original_url' => 'not-a-url'])->assertUnprocessable();
    }

    public function test_visiting_a_short_code_redirects_and_counts_the_click(): void
    {
        $shortUrl = $this->makeShortUrl('https://laravel.com/docs');

        $this->get('/' . $shortUrl->code)->assertRedirect('https://laravel.com/docs');
        $this->get('/' . $shortUrl->code)->assertRedirect('https://laravel.com/docs');

        $this->assertSame(2, $shortUrl->fresh()->clicks);
    }

    public function test_unknown_code_returns_404(): void
    {
        $this->get('/doesnotexist')->assertNotFound();
        $this->getJson('/api/short-urls/doesnotexist/stats')->assertNotFound();
    }

    public function test_stats_endpoint_returns_clicks(): void
    {
        $shortUrl = $this->makeShortUrl();
        $this->get('/' . $shortUrl->code);

        $this->getJson("/api/short-urls/{$shortUrl->code}/stats")
            ->assertOk()
            ->assertJsonPath('data.code', $shortUrl->code)
            ->assertJsonPath('data.clicks', 1);
    }

    public function test_it_updates_the_destination_but_keeps_the_code(): void
    {
        $shortUrl = $this->makeShortUrl();

        $this->putJson("/api/short-urls/{$shortUrl->code}", ['original_url' => 'https://laravel.com/news'])
            ->assertOk()
            ->assertJsonPath('code', $shortUrl->code)
            ->assertJsonPath('original_url', 'https://laravel.com/news');
    }

    public function test_it_deletes_a_short_url(): void
    {
        $shortUrl = $this->makeShortUrl();

        $this->deleteJson("/api/short-urls/{$shortUrl->code}")->assertNoContent();

        $this->assertDatabaseMissing('short_urls', ['code' => $shortUrl->code]);
        $this->get('/' . $shortUrl->code)->assertNotFound();
    }
}
