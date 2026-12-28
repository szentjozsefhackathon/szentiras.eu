<?php

namespace SzentirasHu\Test\Cdn;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use SzentirasHu\Test\Common\TestCase;

class PurgeCdnCacheCommandTest extends TestCase
{
    public function test_command_purges_the_pages_and_leaves_the_pictures_on_the_cdn(): void
    {
        $this->configureCloudflare();

        $this->artisan('cdn:purge')
            ->expectsOutputToContain('purged successfully')
            ->assertExitCode(0);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->data() === ['tags' => ['pages']]);
    }

    public function test_command_purges_the_pictures_too_when_asked(): void
    {
        $this->configureCloudflare();

        $this->artisan('cdn:purge', ['--everything' => true])
            ->expectsOutputToContain('purged successfully')
            ->assertExitCode(0);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->data() === ['purge_everything' => true]);
    }

    public function test_command_skips_when_not_configured(): void
    {
        Config::set('services.cloudflare.zone_id', null);
        Config::set('services.cloudflare.api_token', null);
        Http::fake();

        $this->artisan('cdn:purge')->assertExitCode(0);

        Http::assertNothingSent();
    }

    private function configureCloudflare(): void
    {
        Config::set('services.cloudflare.zone_id', 'zone123');
        Config::set('services.cloudflare.api_token', 'token456');
        Http::fake([
            'api.cloudflare.com/*' => Http::response(['success' => true], 200),
        ]);
    }
}
