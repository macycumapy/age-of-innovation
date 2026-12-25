<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import GamePlayerController from '@/actions/App/Http/Controllers/Game/GamePlayerController';
import GamePlayerReadinessController from '@/actions/App/Http/Controllers/Game/GamePlayerReadinessController';
import GameStartController from '@/actions/App/Http/Controllers/Game/GameStartController';
import Form from '@/components/game/GameActionForm.vue';
import GameBotAdditionDialog from '@/components/game/GameBotAdditionDialog.vue';
import GamePlayerRemovalDialog from '@/components/game/GamePlayerRemovalDialog.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { show as showBilling } from '@/routes/billing';
import type { Settings, GamePlayerSummary, GameResource } from '@/types';

defineProps<{
    game: GameResource;
    currentPlayer?: GamePlayerSummary;
    settings: Settings;
}>();
</script>

<template>
    <Card class="bg-background/80">
        <CardHeader>
            <CardTitle>Участники</CardTitle>
            <CardDescription>Игроки занимают места в порядке присоединения.</CardDescription>
        </CardHeader>
        <CardContent class="grid gap-3">
            <div
                v-for="player in game.data.players"
                :key="player.id"
                class="flex items-center justify-between gap-4 rounded-lg border p-3 dark:border-gray-500"
            >
                <div>
                    <p class="flex items-center gap-2 font-medium">
                        {{ player.name }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-muted px-2.5 py-1 text-xs font-medium">
                        {{ player.isReady ? 'Готов' : 'Не готов' }}
                    </span>
                    <GamePlayerRemovalDialog
                        v-if="game.data.isOwner && player.id !== currentPlayer?.id"
                        :game-id="game.data.id"
                        :player-id="player.id"
                        :player-name="player.name"
                    />
                </div>
            </div>

            <div
                v-for="seat in game.data.maxPlayers - game.data.playersCount"
                :key="`empty-${seat}`"
                class="rounded-lg border border-dashed p-3 text-sm text-muted-foreground dark:border-gray-500"
            >
                Свободное место
            </div>

            <div
                v-if="currentPlayer || game.data.playersCount < game.data.maxPlayers || game.data.isOwner"
                class="flex flex-wrap items-start justify-end gap-3 border-t pt-3"
            >
                <Form
                    v-if="currentPlayer"
                    v-bind="
                        GamePlayerReadinessController.update.form({
                            game: game.data.id,
                            gamePlayer: currentPlayer.id,
                        })
                    "
                    #default="{ errors, processing }"
                    class="grid gap-2"
                >
                    <input type="hidden" name="is_ready" :value="currentPlayer.isReady ? '0' : '1'" />
                    <InputError :message="errors.is_ready" />
                    <Button
                        type="submit"
                        :variant="currentPlayer.isReady ? 'outline' : 'default'"
                        :disabled="processing"
                    >
                        {{ currentPlayer.isReady ? 'Отменить готовность' : 'Я готов' }}
                    </Button>
                </Form>

                <GamePlayerRemovalDialog
                    v-if="currentPlayer"
                    :game-id="game.data.id"
                    :player-id="currentPlayer.id"
                    :player-name="currentPlayer.name"
                    is-leaving
                />

                <GameBotAdditionDialog
                    v-if="
                        settings.bots.enabled &&
                        settings.bots.available_difficulties.length > 0 &&
                        game.data.isOwner &&
                        game.data.playersCount < game.data.maxPlayers
                    "
                    :game-id="game.data.id"
                    :difficulties="settings.bots.available_difficulties"
                />

                <Form
                    v-if="!currentPlayer && game.data.playersCount < game.data.maxPlayers"
                    v-bind="GamePlayerController.store.form(game.data.id)"
                    #default="{ errors, processing }"
                    class="grid gap-2"
                >
                    <InputError :message="errors.game" />
                    <Button type="submit" :disabled="processing">
                        {{ 'Присоединиться' }}
                    </Button>
                </Form>

                <Form
                    v-if="game.data.isOwner"
                    v-bind="GameStartController.form(game.data.id)"
                    #default="{ errors, processing }"
                    class="grid gap-2"
                >
                    <InputError :message="errors.billing || errors.game" />
                    <p v-if="game.hostingSubscriptionRequired && !errors.billing" class="text-sm text-muted-foreground">
                        Для запуска новой партии нужна подписка.
                    </p>
                    <Button type="submit" :disabled="processing || !game.data.canStart">
                        {{ processing ? 'Запуск…' : 'Начать игру' }}
                    </Button>
                    <Button v-if="game.hostingSubscriptionRequired || errors.billing" as-child variant="link">
                        <Link :href="showBilling()">Баланс и подписка</Link>
                    </Button>
                </Form>
            </div>
        </CardContent>
    </Card>
</template>
