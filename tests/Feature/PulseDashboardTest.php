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

    public function test_pulse_can_store_entries_and_update_values_and_aggregates(): void
    {
        $this->freezeTime();
        Pulse::startRecording();
        Pulse::set('test_value', 'test-key', 'test value');
        Pulse::record('test_metric', 'test-key', 9)->max();

        $this->assertSame(2, Pulse::ingest());

        Pulse::set('test_value', 'test-key', 'updated test value');
        Pulse::record('test_metric', 'test-key', 12)->max();

        $this->assertSame(2, Pulse::ingest());
        $this->assertDatabaseHas('pulse_values', ['type' => 'test_value', 'key' => 'test-key', 'value' => 'updated test value']);
        $this->assertDatabaseMissing('pulse_values', ['type' => 'test_value', 'key' => 'test-key', 'value' => 'test value']);
        $this->assertDatabaseHas('pulse_entries', ['type' => 'test_metric', 'key' => 'test-key', 'value' => 9]);
        $this->assertDatabaseHas('pulse_aggregates', ['type' => 'test_metric', 'key' => 'test-key', 'aggregate' => 'max', 'value' => 12]);
        $this->assertDatabaseMissing('pulse_aggregates', ['type' => 'test_metric', 'key' => 'test-key', 'aggregate' => 'max', 'value' => 9]);
    }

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
