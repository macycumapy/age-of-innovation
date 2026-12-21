<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import Check from '@lucide/vue/dist/esm/icons/check.mjs';
import ChevronDown from '@lucide/vue/dist/esm/icons/chevron-down.mjs';
import RotateCcw from '@lucide/vue/dist/esm/icons/rotate-ccw.mjs';
import { computed } from 'vue';
import BridgeConfirmationController from '@/actions/App/Http/Controllers/Game/BridgeConfirmationController';
import BridgeSkipController from '@/actions/App/Http/Controllers/Game/BridgeSkipController';
import NeutralInnovationBuildingController from '@/actions/App/Http/Controllers/Game/NeutralInnovationBuildingController';
import PalaceGuildConfirmationController from '@/actions/App/Http/Controllers/Game/PalaceGuildConfirmationController';
import PalaceGuildController from '@/actions/App/Http/Controllers/Game/PalaceGuildController';
import PowerOfferController from '@/actions/App/Http/Controllers/Game/PowerOfferController';
import StartingBuildingController from '@/actions/App/Http/Controllers/Game/StartingBuildingController';
import StartingBuildingTurnController from '@/actions/App/Http/Controllers/Game/StartingBuildingTurnController';
import StartingSpadeController from '@/actions/App/Http/Controllers/Game/StartingSpadeController';
import StartingSpadeTurnController from '@/actions/App/Http/Controllers/Game/StartingSpadeTurnController';
import TerraformWorkshopController from '@/actions/App/Http/Controllers/Game/TerraformWorkshopController';
import CurrentTurnRestartDialog from '@/components/game/CurrentTurnRestartDialog.vue';
import CurrentTurnTimer from '@/components/game/CurrentTurnTimer.vue';
import Form from '@/components/game/GameActionForm.vue';
import PalaceRewardOrderForm from '@/components/game/PalaceRewardOrderForm.vue';
import PalaceWaterTownForm from '@/components/game/PalaceWaterTownForm.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { gameActionTitles } from '@/lib/gameActions';
import type { GameAction } from '@/lib/gameActions';
import type { GamePlayerBoardState, GamePlayerSummary, GameResource } from '@/types';

const props = defineProps<{
    game: GameResource;
    activePlayer?: GamePlayerSummary;
    currentPlayer?: GamePlayerSummary;
    currentPlayerState?: GamePlayerBoardState;
    currentUserId: number;
    isStartingBuildingStage: boolean;
    isOmarStartingTowerTurn: boolean;
    canSpendStartingSpade: boolean;
    pendingStartingSpadeHexId: string | null;
    pendingPalaceGuildHexId: string | null;
    selectedBridgeFromHexId: string | null;
    isPalaceBuildingSelectionActive: boolean;
    isBookBuildingSelectionActive: boolean;
    palaceBuildingSelectionSource: 'workshop' | 'school' | null;
    selectedPalaceWaterHexId: string | null;
    availableActions: GameAction[];
}>();

const emit = defineEmits<{
    finishTurn: [];
    pass: [];
    selectAction: [action: GameAction];
    resetBridgeSelection: [];
    cancelPalaceBuildingSelection: [];
    cancelBookBuildingSelection: [];
    resetPalaceWaterSelection: [];
}>();

const isCurrentUsersTurn = computed(() => props.activePlayer?.user_id === props.currentUserId);
const isChoosingStartingBundle = computed(
    () =>
        props.game.data.phase === 'setup' &&
        props.activePlayer !== undefined &&
        props.activePlayer.faction === null &&
        props.game.data.pendingInteraction?.type !== 'choose_starting_resources',
);
const otherPlayerStatusMessage = computed(() => {
    const playerName = props.activePlayer?.name;

    if (props.game.data.pendingInteraction?.type === 'power_offer') {
        return `${playerName} решает, получать ли Силу.`;
    }

    if (props.game.data.pendingInteraction?.type === 'offer_palace_water_town') {
        return `${playerName} решает, основывать ли город через воду.`;
    }

    if (props.game.data.pendingInteraction?.type === 'choose_town') {
        return `${playerName} выбирает жетон города.`;
    }

    if (props.game.data.pendingInteraction?.type === 'choose_competency') {
        return `${playerName} выбирает компетенцию.`;
    }

    if (props.game.data.pendingInteraction?.type === 'choose_innovation_reward') {
        return `${playerName} распределяет награду инновации.`;
    }

    if (props.game.data.pendingInteraction?.type === 'choose_starting_resources') {
        return props.game.data.phase === 'income'
            ? `${playerName} распределяет получаемый доход.`
            : `${playerName} распределяет стартовые ресурсы.`;
    }

    if (props.isStartingBuildingStage) {
        if (props.game.data.pendingInteraction?.type === 'spend_spades') {
            return `${playerName} использует стартовую лопату.`;
        }

        if (props.isOmarStartingTowerTurn) {
            return `${playerName} устанавливает стартовую вышку.`;
        }

        return `${playerName} устанавливает стартовый дом.`;
    }

    return `${playerName} ходит.`;
});
const undoStartingBuildingRequest = useHttp({});
const finishStartingBuildingRequest = useHttp({});
const canResolvePowerOffer = computed(
    () =>
        props.game.data.pendingInteraction?.type === 'power_offer' &&
        props.game.data.pendingInteraction.playerId === props.currentPlayer?.id &&
        isCurrentUsersTurn.value,
);
const powerOfferAmount = computed(() => {
    if (props.game.data.pendingInteraction?.type !== 'power_offer') {
        return 0;
    }

    if (props.currentPlayerState === undefined) {
        return props.game.data.pendingInteraction.context.powerAmount;
    }

    const availablePower = props.currentPlayerState.power.bowlOne * 2 + props.currentPlayerState.power.bowlTwo;

    return Math.min(props.game.data.pendingInteraction.context.powerAmount, availablePower);
});
const powerOfferVictoryPointCost = computed(() => Math.max(0, powerOfferAmount.value - 1));
const palaceWaterTownInteraction = computed(() =>
    props.game.data.pendingInteraction?.type === 'offer_palace_water_town' ? props.game.data.pendingInteraction : null,
);
const canResolvePalaceWaterTown = computed(
    () => palaceWaterTownInteraction.value?.playerId === props.currentPlayer?.id && isCurrentUsersTurn.value,
);
const remainingSpades = computed(() => {
    const interaction = props.game.data.pendingInteraction;

    if (interaction?.type !== 'spend_spades') {
        return 0;
    }

    const availableSpades = interaction.context.remainingSpades ?? interaction.context.spadeCount;

    const stagedSpades = props.pendingStartingSpadeHexId === null ? 0 : (interaction.context.spentSpades ?? 1);

    return Math.max(0, availableSpades - stagedSpades);
});
function undoStartingBuilding(): void {
    void undoStartingBuildingRequest.delete(StartingBuildingController.destroy.url(props.game.data.id));
}

function finishStartingBuildingTurn(): void {
    void finishStartingBuildingRequest.post(StartingBuildingTurnController.url(props.game.data.id));
}

function scrollToPageTop(event: MouseEvent): void {
    const target = event.target;

    if (target instanceof Element && target.closest('button, a, input, select, textarea')) {
        return;
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
    <div
        v-if="game.data.status === 'active'"
        class="sticky top-0 z-40 flex shrink-0 cursor-pointer flex-wrap items-center justify-center gap-x-3 gap-y-2 border-y border-border/80 bg-background/65 py-3 pr-24 pl-4 shadow-sm backdrop-blur sm:pl-24 md:-mx-4 max-lg:landscape:gap-x-2 max-lg:landscape:gap-y-1 max-lg:landscape:py-1 max-lg:landscape:pr-2 max-lg:landscape:pl-12"
        @click="scrollToPageTop"
    >
        <span
            v-if="game.data.phase === 'income'"
            class="shrink-0 rounded-full border border-primary/40 bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
        >
            Фаза дохода · Раунд {{ game.data.currentRound }}
        </span>

        <span
            v-if="game.data.phase === 'science_bonus'"
            class="shrink-0 rounded-full border border-primary/40 bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
        >
            Фаза 3 · Научный бонус
        </span>

        <span
            v-if="isCurrentUsersTurn"
            class="shrink-0 rounded-full bg-primary px-2.5 py-1 text-xs font-semibold text-primary-foreground"
        >
            Ваш ход
        </span>

        <CurrentTurnTimer
            class="absolute top-1/2 right-4 -translate-y-1/2 max-lg:landscape:static max-lg:landscape:order-last max-lg:landscape:translate-y-0 max-lg:landscape:text-xs"
            :started-at="game.data.currentTurnStartedAt"
        />

        <p
            v-if="
                !isCurrentUsersTurn ||
                isChoosingStartingBundle ||
                (isCurrentUsersTurn &&
                    (isStartingBuildingStage ||
                        canSpendStartingSpade ||
                        canResolvePowerOffer ||
                        canResolvePalaceWaterTown ||
                        isPalaceBuildingSelectionActive ||
                        isBookBuildingSelectionActive ||
                        game.data.pendingInteraction?.type === 'choose_starting_resources' ||
                        game.data.pendingInteraction?.type === 'place_palace_guild' ||
                        game.data.pendingInteraction?.type === 'place_neutral_building' ||
                        game.data.pendingInteraction?.type === 'place_bridge' ||
                        game.data.pendingInteraction?.type === 'build_workshop_after_terraforming' ||
                        game.data.pendingInteraction?.type === 'choose_round_bonus' ||
                        game.data.pendingInteraction?.type === 'choose_town' ||
                        game.data.pendingInteraction?.type === 'choose_competency' ||
                        game.data.pendingInteraction?.type === 'choose_town_books' ||
                        game.data.pendingInteraction?.type === 'choose_feline_town_bonus' ||
                        game.data.pendingInteraction?.type === 'choose_palace' ||
                        game.data.pendingInteraction?.type === 'choose_science_bonus_books' ||
                        game.data.pendingInteraction?.type === 'choose_innovation_reward' ||
                        game.data.pendingInteraction?.type === 'choose_shipping_books' ||
                        game.data.pendingInteraction?.type === 'choose_terraforming_books' ||
                        game.data.pendingInteraction?.type === 'choose_palace_books'))
            "
            class="truncate text-sm font-medium max-lg:landscape:text-xs"
            role="status"
            aria-live="polite"
        >
            <template v-if="isChoosingStartingBundle">
                {{
                    isCurrentUsersTurn
                        ? 'Выберите стартовый комплект.'
                        : `${activePlayer?.name ?? 'Игрок'} выбирает стартовый комплект.`
                }}
            </template>
            <template v-else-if="!isCurrentUsersTurn">
                {{ otherPlayerStatusMessage }}
            </template>
            <template v-else-if="isPalaceBuildingSelectionActive">
                {{
                    palaceBuildingSelectionSource === 'school'
                        ? 'Выберите школу для замены рынком или отмените действие.'
                        : 'Выберите дом для бесплатного улучшения до рынка или отмените действие.'
                }}
            </template>
            <template v-else-if="isBookBuildingSelectionActive">
                Выберите дом для бесплатного улучшения до рынка за книги или отмените действие.
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'power_offer'">
                Получить {{ powerOfferAmount }} Силы за {{ powerOfferVictoryPointCost }} ПО?
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'offer_palace_water_town'">
                Основать город через одну водную клетку?
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_starting_resources'">
                {{ game.data.phase === 'income' ? 'Распределите получаемый доход' : 'Распределите стартовые ресурсы' }}
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_round_bonus'">
                Выберите жетон бонуса
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_feline_town_bonus'">
                Распределите бонус Кошачьих за основанный город.
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_town'">
                Выберите жетон города
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_town_books'">
                Распределите книги, полученные за жетон города.
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_palace'">
                Выберите жетон Дворца
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_science_bonus_books'">
                Выберите книги, полученные за научную цель раунда.
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_innovation_reward'">
                Распределите награду, полученную за инновацию.
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_shipping_books'">
                Выберите книги, полученные за продвижение по навигации.
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_terraforming_books'">
                Выберите книги, полученные за продвижение по терраформингу.
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_palace_books'">
                Выберите книги, полученные за строительство Крепости.
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_competency'">
                Выберите компетенцию.
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'spend_spades'">
                {{
                    pendingStartingSpadeHexId
                        ? 'Земля преобразована — отмените действие или подтвердите.'
                        : 'Выберите соседнюю ячейку для преобразования.'
                }}
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'place_palace_guild'">
                {{
                    pendingPalaceGuildHexId
                        ? 'Рынок размещён — отмените действие или подтвердите.'
                        : 'Разместите бесплатный рынок на свободной родной местности.'
                }}
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'place_neutral_building'">
                {{
                    game.data.pendingInteraction.optionIds.length === 0
                        ? 'Не хватает ресурсов для установки нейтрального здания. Обменяйте ресурсы или откажитесь от установки.'
                        : 'Выберите подсвеченную ячейку для нейтрального здания или откажитесь от установки.'
                }}
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'choose_palace_reward_order'">
                Выберите, что выполнить сначала: установить два моста или использовать две лопаты.
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'place_bridge'">
                {{
                    game.data.pendingInteraction.context.selectedFromHexId
                        ? 'Мост размещён — отмените действие или подтвердите.'
                        : selectedBridgeFromHexId
                          ? 'Выберите противоположный берег.'
                          : 'Выберите ячейку со своим зданием для начала моста.'
                }}
            </template>
            <template v-else-if="game.data.pendingInteraction?.type === 'build_workshop_after_terraforming'">
                Постройте дом на перекопанной клетке или откажитесь от строительства.
            </template>
            <template v-else-if="game.data.pendingStartingBuildingHexId">
                {{
                    isOmarStartingTowerTurn
                        ? 'Стартовая вышка установлена — отмените действие или завершите ход.'
                        : 'Дом установлен — отмените действие или завершите ход.'
                }}
            </template>
            <template v-else-if="currentPlayer?.faction === 'monks'">
                Установите стартовый университет на свободной ячейке родной местности.
            </template>
            <template v-else-if="isOmarStartingTowerTurn">
                Установите стартовую вышку на свободной ячейке родной местности.
            </template>
            <template v-else> Установите стартовый дом на свободной ячейке родной местности. </template>
        </p>

        <span
            v-if="canSpendStartingSpade"
            class="shrink-0 rounded-full border border-border bg-muted px-2.5 py-1 text-xs font-medium"
        >
            Лопат осталось:
            {{ remainingSpades }}
        </span>

        <div v-if="canResolvePowerOffer" class="flex min-w-0 flex-wrap items-center justify-center gap-2">
            <Form v-bind="PowerOfferController.form(game.data.id)" #default="{ processing }">
                <input type="hidden" name="accept" value="0" />
                <Button type="submit" variant="outline" :disabled="processing">Отказаться</Button>
            </Form>
            <Form v-bind="PowerOfferController.form(game.data.id)" #default="{ processing }">
                <input type="hidden" name="accept" value="1" />
                <Button type="submit" :disabled="processing">Принять Силу</Button>
            </Form>
        </div>

        <PalaceRewardOrderForm
            v-else-if="isCurrentUsersTurn && game.data.pendingInteraction?.type === 'choose_palace_reward_order'"
            :game-id="game.data.id"
        />

        <PalaceWaterTownForm
            v-else-if="canResolvePalaceWaterTown"
            :game-id="game.data.id"
            :selected-water-hex-id="selectedPalaceWaterHexId"
            @reset-selection="emit('resetPalaceWaterSelection')"
        />

        <Form
            v-else-if="isCurrentUsersTurn && game.data.pendingInteraction?.type === 'place_neutral_building'"
            v-bind="NeutralInnovationBuildingController.form(game.data.id)"
            #default="{ processing }"
        >
            <input type="hidden" name="skip" value="1" />
            <Button type="submit" variant="outline" :disabled="processing">Отказаться от установки</Button>
        </Form>

        <CurrentTurnRestartDialog
            v-else-if="
                isCurrentUsersTurn &&
                ['choose_round_bonus', 'choose_town', 'choose_palace', 'choose_competency'].includes(
                    game.data.pendingInteraction?.type ?? '',
                ) &&
                game.data.canRestartCurrentTurn
            "
            :game-id="game.data.id"
        />

        <TooltipProvider
            v-else-if="
                isCurrentUsersTurn &&
                game.data.pendingInteraction?.type === 'place_bridge' &&
                game.data.pendingInteraction.context.selectedFromHexId
            "
            :delay-duration="150"
        >
            <div class="flex min-w-0 flex-wrap items-center justify-center gap-2">
                <CurrentTurnRestartDialog v-if="game.data.canRestartCurrentTurn" :game-id="game.data.id" />
                <Form v-bind="BridgeConfirmationController.form(game.data.id)" #default="{ processing }">
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button
                                type="submit"
                                size="icon"
                                :disabled="processing"
                                aria-label="Подтвердить строительство моста"
                            >
                                <Check class="size-4" />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>Подтвердить строительство моста</TooltipContent>
                    </Tooltip>
                </Form>
            </div>
        </TooltipProvider>

        <div
            v-else-if="
                isCurrentUsersTurn && game.data.pendingInteraction?.type === 'place_bridge' && selectedBridgeFromHexId
            "
            class="flex min-w-0 flex-wrap items-center justify-center gap-2"
        >
            <CurrentTurnRestartDialog v-if="game.data.canRestartCurrentTurn" :game-id="game.data.id" />
            <Button type="button" variant="outline" size="sm" @click="emit('resetBridgeSelection')">
                Выбрать другой берег
            </Button>
        </div>

        <div
            v-else-if="isCurrentUsersTurn && game.data.pendingInteraction?.type === 'place_bridge'"
            class="flex min-w-0 flex-wrap items-center justify-center gap-2"
        >
            <CurrentTurnRestartDialog v-if="game.data.canRestartCurrentTurn" :game-id="game.data.id" />
            <Form
                v-if="game.data.pendingInteraction.context.source === 'palace_15'"
                v-bind="BridgeSkipController.form(game.data.id)"
                #default="{ processing }"
            >
                <Button type="submit" variant="outline" size="sm" :disabled="processing">Не строить мост</Button>
            </Form>
        </div>

        <TooltipProvider
            v-else-if="
                isCurrentUsersTurn &&
                game.data.pendingInteraction?.type === 'place_palace_guild' &&
                pendingPalaceGuildHexId
            "
            :delay-duration="150"
        >
            <div class="flex min-w-0 flex-wrap items-center justify-center gap-2">
                <Form v-bind="PalaceGuildController.destroy.form(game.data.id)" #default="{ processing }">
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button
                                type="submit"
                                variant="outline"
                                size="icon"
                                :disabled="processing"
                                aria-label="Отменить размещение рынка"
                            >
                                <RotateCcw class="size-4" :class="processing ? 'animate-spin' : ''" />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>Отменить размещение рынка</TooltipContent>
                    </Tooltip>
                </Form>
                <Form v-bind="PalaceGuildConfirmationController.form(game.data.id)" #default="{ processing }">
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button
                                type="submit"
                                size="icon"
                                :disabled="processing"
                                aria-label="Подтвердить размещение рынка"
                            >
                                <Check class="size-4" />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>Подтвердить размещение рынка</TooltipContent>
                    </Tooltip>
                </Form>
            </div>
        </TooltipProvider>

        <TooltipProvider
            v-else-if="isStartingBuildingStage && isCurrentUsersTurn && game.data.pendingStartingBuildingHexId"
            :delay-duration="150"
        >
            <div class="flex min-w-0 flex-wrap items-center justify-center gap-2">
                <div>
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                :disabled="
                                    undoStartingBuildingRequest.processing || finishStartingBuildingRequest.processing
                                "
                                :aria-label="
                                    isOmarStartingTowerTurn
                                        ? 'Отменить установку стартовой вышки'
                                        : 'Отменить установку дома'
                                "
                                @click="undoStartingBuilding"
                            >
                                <RotateCcw
                                    class="size-4"
                                    :class="undoStartingBuildingRequest.processing ? 'animate-spin' : ''"
                                />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>
                            {{
                                isOmarStartingTowerTurn
                                    ? 'Отменить установку стартовой вышки'
                                    : 'Отменить установку дома'
                            }}
                        </TooltipContent>
                    </Tooltip>
                </div>
                <div>
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button
                                type="button"
                                size="icon"
                                :disabled="
                                    finishStartingBuildingRequest.processing || undoStartingBuildingRequest.processing
                                "
                                aria-label="Подтвердить и закончить ход"
                                @click="finishStartingBuildingTurn"
                            >
                                <Check class="size-4" />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>Подтвердить и закончить ход</TooltipContent>
                    </Tooltip>
                </div>
            </div>
        </TooltipProvider>

        <TooltipProvider v-else-if="canSpendStartingSpade && pendingStartingSpadeHexId" :delay-duration="150">
            <div class="flex min-w-0 flex-wrap items-center justify-center gap-2">
                <Form v-bind="StartingSpadeController.destroy.form(game.data.id)" #default="{ processing }">
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button
                                type="submit"
                                variant="outline"
                                size="icon"
                                :disabled="processing"
                                aria-label="Отменить преобразование"
                            >
                                <RotateCcw class="size-4" :class="processing ? 'animate-spin' : ''" />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>Отменить преобразование</TooltipContent>
                    </Tooltip>
                </Form>
                <Form v-bind="StartingSpadeTurnController.form(game.data.id)" #default="{ processing }">
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button
                                type="submit"
                                size="icon"
                                :disabled="processing"
                                aria-label="Подтвердить преобразование"
                            >
                                <Check class="size-4" />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>Подтвердить преобразование</TooltipContent>
                    </Tooltip>
                </Form>
            </div>
        </TooltipProvider>

        <Form
            v-else-if="isCurrentUsersTurn && game.data.pendingInteraction?.type === 'build_workshop_after_terraforming'"
            v-bind="TerraformWorkshopController.form(game.data.id)"
            #default="{ processing }"
        >
            <input type="hidden" name="build" value="0" />
            <Button type="submit" variant="outline" :disabled="processing">
                {{ processing ? 'Сохранение…' : 'Не строить дом' }}
            </Button>
        </Form>

        <CurrentTurnRestartDialog
            v-else-if="canSpendStartingSpade && game.data.canRestartCurrentTurn"
            :game-id="game.data.id"
        />

        <Button
            v-else-if="isCurrentUsersTurn && isPalaceBuildingSelectionActive"
            type="button"
            variant="outline"
            @click="emit('cancelPalaceBuildingSelection')"
        >
            <RotateCcw class="size-4" />
            Отменить действие
        </Button>

        <Button
            v-else-if="isCurrentUsersTurn && isBookBuildingSelectionActive"
            type="button"
            variant="outline"
            @click="emit('cancelBookBuildingSelection')"
        >
            <RotateCcw class="size-4" />
            Отменить действие
        </Button>

        <div
            v-else-if="
                game.data.phase === 'actions' &&
                isCurrentUsersTurn &&
                (game.data.pendingInteraction === null ||
                    game.data.pendingInteraction.type === 'build_workshop_after_terraforming')
            "
            class="flex flex-wrap items-center justify-center gap-2"
        >
            <DropdownMenu v-if="game.data.canPass && availableActions.length > 0">
                <DropdownMenuTrigger as-child>
                    <Button type="button" variant="ghost" size="sm" aria-label="Доступные действия" class="gap-1.5">
                        Действия
                        <span class="text-xs text-muted-foreground tabular-nums">{{ availableActions.length }}</span>
                        <ChevronDown class="size-3.5 text-muted-foreground" aria-hidden="true" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-64 max-w-[calc(100vw-2rem)]" aria-label="Доступные действия">
                    <DropdownMenuItem
                        v-for="action in availableActions"
                        :key="action"
                        class="cursor-pointer"
                        @select="emit('selectAction', action)"
                    >
                        <span class="first-letter:uppercase">{{ gameActionTitles[action] }}</span>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            <CurrentTurnRestartDialog v-if="game.data.canRestartCurrentTurn" :game-id="game.data.id" />
            <Button v-if="game.data.canFinishCurrentTurn" type="button" @click="emit('finishTurn')">
                Завершить ход
            </Button>
            <Button v-if="game.data.canPass" type="button" variant="secondary" @click="emit('pass')"> Пас </Button>
        </div>
    </div>
</template>
