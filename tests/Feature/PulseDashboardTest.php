<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Pulse\Facades\Pulse;
use Livewire\Livewire;
use Tests\TestCase;

class PulseDashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_server_card_renders_a_cached_snapshot_when_refreshed(): void
    {
        $this->freezeTime();
        config()->set([
            'pulse.cache' => 'pulse-testing',
            'cache.stores.pulse-testing' => ['driver' => 'array', 'serialize' => true],
        ]);

        Pulse::startRecording();
        Pulse::set('system', 'test-server', json_encode([
            'name' => 'test-server',
            'cpu' => 10,
            'memory_used' => 512,
            'memory_total' => 1024,
            'storage' => [],
        ], JSON_THROW_ON_ERROR));
        Pulse::ingest();

        Livewire::withoutLazyLoading()->test('pulse.servers')
            ->assertSee('test-server')
            ->call('$refresh')
            ->assertStatus(200)
            ->assertSee('test-server');
    }
}
