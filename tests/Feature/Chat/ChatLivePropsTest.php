<?php

declare(strict_types=1);

namespace Tests\Feature\Chat;

use App\Models\ChatMessage;
use App\Models\GamePlayer;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class ChatLivePropsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_participant_receives_the_latest_messages_on_the_existing_game_channel(): void
    {
        $player = GamePlayer::factory()->create();
        $messages = ChatMessage::factory()->for($player->game)->for($player->user)->count(55)->create();
        ChatMessage::factory()->create();

        $response = $this->actingAs($player->user)->get(route('games.show', $player->game))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('games/Show')
                ->where('chat.gameId', $player->game_id)
                ->has('chat.data', 50)
                ->where('chat.data.0.id', $messages->last()->id)
                ->where('chat.data.49.id', $messages[5]->id)
                ->where('chat.data.0.authorName', $player->user->name)
                ->where('chat.hasMore', true));

        $this->assertSame([
            'listeners' => [[
                'channel' => ['name' => "games.{$player->game_id}", 'type' => 'private'],
                'events' => ['chat.message.created'],
            ]],
            'throttle' => 100,
        ], $response->viewData('page')['liveProps']['chat']);

        $liveProps = $response->viewData('page')['liveProps'];
        $this->assertSame($liveProps['game']['listeners'][0]['channel'], $liveProps['chat']['listeners'][0]['channel']);
        $this->assertSame($liveProps['history']['listeners'][0]['channel'], $liveProps['chat']['listeners'][0]['channel']);
    }

    public function test_chat_partial_reload_resolves_new_messages_without_game_or_history(): void
    {
        $player = GamePlayer::factory()->create();
        $response = $this->actingAs($player->user)->get(route('games.show', $player->game))->assertOk();
        $message = ChatMessage::factory()->for($player->game)->for($player->user)->create();
        DB::enableQueryLog();
        DB::flushQueryLog();

        $reload = $this->get(route('games.show', $player->game), $this->partialHeaders('chat', $response->viewData('page')['version']));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $reload->assertOk()
            ->assertHeader('X-Inertia', 'true')
            ->assertJsonCount(1, 'props.chat.data')
            ->assertJsonPath('props.chat.data.0.id', $message->id)
            ->assertJsonPath('props.chat.hasMore', false)
            ->assertJsonPath('liveProps.chat.listeners.0.events', ['chat.message.created'])
            ->assertJsonMissingPath('props.game')
            ->assertJsonMissingPath('props.history')
            ->assertJsonMissingPath('props.settings');

        $this->assertEmpty(array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'game_actions')));
    }

    public function test_unrelated_partial_reload_does_not_query_chat_or_membership(): void
    {
        $player = GamePlayer::factory()->create();
        $response = $this->actingAs($player->user)->get(route('games.show', $player->game))->assertOk();
        DB::enableQueryLog();
        DB::flushQueryLog();

        $reload = $this->get(route('games.show', $player->game), $this->partialHeaders('settings', $response->viewData('page')['version']));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $reload->assertOk()->assertJsonMissingPath('props.chat');
        $this->assertEmpty(array_filter(
            $queries,
            fn (array $query): bool => str_contains($query['query'], 'chat_messages') || str_contains($query['query'], 'game_players'),
        ));
    }

    /** @return array<string, string> */
    private function partialHeaders(string $prop, ?string $version): array
    {
        return [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $version ?? '',
            'X-Inertia-Partial-Component' => 'games/Show',
            'X-Inertia-Partial-Data' => $prop,
        ];
    }
}
