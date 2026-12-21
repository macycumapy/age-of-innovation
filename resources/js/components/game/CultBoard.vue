<script setup lang="ts">
import { computed } from 'vue';
import type { CSSProperties } from 'vue';
import type {
    GamePlayerBoardState,
    GamePlayerSummary,
    KnowledgeDiscipline,
    NeutralKnowledgeState,
    PlayerColor,
} from '@/types';
import cultBoardUrl from '../../../images/cult_board.png';

type KnowledgeMarker = {
    playerId: number;
    color: PlayerColor;
    discipline: KnowledgeDiscipline;
    level: number;
    collisionIndex: number;
    collisionCount: number;
};

type ScholarMarker = {
    playerId: number;
    color: PlayerColor;
    discipline: KnowledgeDiscipline;
    slotIndex: number;
};

const props = defineProps<{
    pointPopups?: { id: number; points: number; discipline?: string }[];
    players: GamePlayerSummary[];
    playerStates: GamePlayerBoardState[];
    neutralKnowledgeState: NeutralKnowledgeState | null;
    canSendScholar: boolean;
}>();

const emit = defineEmits<{
    sendScholar: [discipline: KnowledgeDiscipline];
}>();

const boardWidth = 861;
const boardHeight = 1309;
const tokenWidth = 75;
const disciplineX: Record<KnowledgeDiscipline, number> = {
    banking: 96,
    law: 292,
    engineering: 489,
    medicine: 684,
};
const levelY = [1014, 933, 860, 783, 706, 627, 552, 470, 385, 319, 267, 210, 73];

const tokenImages = import.meta.glob('../../../images/buildings/*/token.png', {
    eager: true,
    import: 'default',
    query: '?url',
}) as Record<string, string>;

const scholarImages = import.meta.glob('../../../images/buildings/*/scientist.png', {
    eager: true,
    import: 'default',
    query: '?url',
}) as Record<string, string>;

const disciplines = Object.keys(disciplineX) as KnowledgeDiscipline[];

const neutralKnowledgeState = computed(() => (props.players.length === 2 ? props.neutralKnowledgeState : null));

function tokenImage(color: PlayerColor): string {
    return tokenImages[`../../../images/buildings/${color}/token.png`];
}

function scholarImage(color: PlayerColor): string {
    return scholarImages[`../../../images/buildings/${color}/scientist.png`];
}

const knowledgeMarkers = computed<KnowledgeMarker[]>(() => {
    const playerMarkers = props.playerStates.flatMap((state) => {
        const player = props.players.find((candidate) => candidate.id === state.playerId);

        if (player === undefined || player.color === null) {
            return [];
        }

        const color = player.color;

        return disciplines.map((discipline) => ({
            playerId: state.playerId,
            color,
            discipline,
            level: Math.max(0, Math.min(state.knowledge[discipline], 12)),
        }));
    });
    const neutralState = neutralKnowledgeState.value;
    const neutralMarkers =
        neutralState === null
            ? []
            : disciplines.map((discipline) => ({
                  playerId: 0,
                  color: neutralState.color,
                  discipline,
                  level: Math.max(0, Math.min(neutralState.knowledge[discipline], 12)),
              }));
    const markersWithoutCollisions = [...playerMarkers, ...neutralMarkers];

    return markersWithoutCollisions.map((marker) => {
        const collisions = markersWithoutCollisions.filter(
            (candidate) => candidate.discipline === marker.discipline && candidate.level === marker.level,
        );

        return {
            ...marker,
            collisionIndex: collisions.indexOf(marker),
            collisionCount: collisions.length,
        };
    });
});

const scholarMarkers = computed<ScholarMarker[]>(() =>
    disciplines.flatMap((discipline) => {
        const neutralScholarSlotIndex = neutralKnowledgeState.value?.scholarDisciplineIds.includes(discipline)
            ? neutralKnowledgeState.value.scholarSlotIndex
            : null;
        const usedSlotIndexes = neutralScholarSlotIndex === null ? [] : [neutralScholarSlotIndex];

        function playerScholarSlotIndex(preferredSlotIndex: number | undefined): number {
            if (preferredSlotIndex !== undefined && !usedSlotIndexes.includes(preferredSlotIndex)) {
                usedSlotIndexes.push(preferredSlotIndex);

                return preferredSlotIndex;
            }

            const availableSlotIndex = [0, 1, 2, 3].find((candidate) => !usedSlotIndexes.includes(candidate));
            const slotIndex = availableSlotIndex ?? usedSlotIndexes.length;
            usedSlotIndexes.push(slotIndex);

            return slotIndex;
        }

        const playerMarkers = props.playerStates.flatMap((state) => {
            const player = props.players.find((candidate) => candidate.id === state.playerId);

            if (player === undefined || player.color === null) {
                return [];
            }

            const color = player.color;

            return state.scholarDisciplineIds.flatMap((disciplineId, placementIndex) =>
                disciplineId === discipline
                    ? [
                          {
                              playerId: state.playerId,
                              color,
                              discipline,
                              slotIndex: playerScholarSlotIndex(state.scholarSlotIndexes[placementIndex]),
                          },
                      ]
                    : [],
            );
        });

        if (neutralKnowledgeState.value !== null && neutralScholarSlotIndex !== null) {
            playerMarkers.push({
                playerId: 0,
                color: neutralKnowledgeState.value.color,
                discipline,
                slotIndex: neutralScholarSlotIndex,
            });
        }

        return playerMarkers;
    }),
);

function markerStyle(marker: KnowledgeMarker): CSSProperties {
    const collisionOffset = (marker.collisionIndex - (marker.collisionCount - 1) / 2) * 18;

    return {
        left: `${((disciplineX[marker.discipline] + collisionOffset) / boardWidth) * 100}%`,
        top: `${(levelY[marker.level] / boardHeight) * 100}%`,
        width: `${(tokenWidth / boardWidth) * 100}%`,
    };
}

function scholarStyle(marker: ScholarMarker): CSSProperties {
    const xOffset = marker.slotIndex % 2 === 0 ? -10 : 80;
    const y = marker.slotIndex < 2 ? 1105 : 1220;

    return {
        left: `${((disciplineX[marker.discipline] + xOffset) / boardWidth) * 100}%`,
        top: `${(y / boardHeight) * 100}%`,
        width: `${(90 / boardWidth) * 100}%`,
    };
}

function disciplineOverlayStyle(discipline: KnowledgeDiscipline): CSSProperties {
    return {
        left: `${((disciplineX[discipline] - 50) / boardWidth) * 100}%`,
        width: `${(165 / boardWidth) * 100}%`,
    };
}
</script>

<template>
    <div
        class="relative overflow-hidden rounded-xl drop-shadow-[-2px_2px_2px_rgba(0,0,0,0.45)] max-lg:landscape:w-full max-lg:landscape:max-w-[95svh] max-lg:landscape:justify-self-center"
    >
        <img :src="cultBoardUrl" alt="Поле культов" class="block h-auto w-full" />

        <img
            v-for="marker in knowledgeMarkers"
            :key="`${marker.playerId}-${marker.discipline}`"
            :src="tokenImage(marker.color)"
            :style="markerStyle(marker)"
            :alt="`Уровень ${marker.level}`"
            class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-1/2 drop-shadow-md"
        />

        <img
            v-for="marker in scholarMarkers"
            :key="`${marker.playerId}-${marker.discipline}-${marker.slotIndex}`"
            :src="scholarImage(marker.color)"
            :style="scholarStyle(marker)"
            alt="Установленный учёный"
            class="pointer-events-none absolute z-20 -translate-x-1/2 -translate-y-1/2 drop-shadow-md"
        />

        <span
            v-for="popup in pointPopups?.filter((entry) => entry.discipline)"
            :key="popup.id"
            class="score-popup pointer-events-none absolute top-[82%] z-40 text-3xl font-black text-amber-200"
            :style="{
                left: `${(disciplineX[popup.discipline as KnowledgeDiscipline] / boardWidth) * 100}%`,
                textShadow: '0 2px 3px #38230b',
            }"
            >+{{ popup.points }} ПО</span
        >
        <button
            v-for="discipline in disciplines"
            v-show="canSendScholar"
            :key="discipline"
            type="button"
            :style="disciplineOverlayStyle(discipline)"
            class="absolute bottom-[4%] z-30 h-[15%] cursor-pointer"
            :aria-label="`Отправить учёного: ${discipline}`"
            @click="emit('sendScholar', discipline)"
        />
    </div>
</template>
