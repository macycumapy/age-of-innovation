import { HttpResponseError } from '@inertiajs/core';
import { router, useHttp, usePage } from '@inertiajs/vue3';
import { echo, useConnectionStatus } from '@laravel/echo-vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { index, store } from '@/actions/App/Http/Controllers/Chat/ChatMessageController';
import type { ChatHistoryPage, ChatLivePage, ChatMessage } from '@/types/chat';

function createClientMessageId(): string {
    const bytes = crypto.getRandomValues(new Uint8Array(16));

    // Set the UUIDv4 version and RFC 9562 variant bits.
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;

    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

export function useGameChat(gameId: number, onMessageReceived?: (message: ChatMessage) => void) {
    const page = usePage<{ chat: ChatLivePage | null }>();
    const initialChat = page.props.chat?.gameId === gameId ? page.props.chat : null;
    const messages = ref<ChatMessage[]>([...(initialChat?.data ?? [])].sort((first, second) => first.id - second.id));
    const hasMore = ref(initialChat?.hasMore ?? false);
    const loaded = ref(initialChat !== null);
    const historyError = ref('');
    const sendError = ref('');
    const accessDenied = ref(false);
    const synchronizing = ref(false);
    const connectionStatus = useConnectionStatus();
    const form = useHttp<{ body: string; client_message_id: string }, { data: ChatMessage } | undefined>({
        body: '',
        client_message_id: '',
    });
    const historyRequest = useHttp<Record<string, never>, ChatHistoryPage>({});
    const catchUpRequest = useHttp<Record<string, never>, ChatHistoryPage>({});
    let lastAttempt: { body: string; id: string } | null = null;
    let syncedThroughId = Math.max(0, ...messages.value.map((message) => message.id));
    let synchronizeAgain = false;
    let disposed = false;

    function merge(incoming: ChatMessage[]): void {
        if (disposed || accessDenied.value) {
            return;
        }

        const byId = new Map(messages.value.map((message) => [message.id, message]));
        incoming.filter((message) => message.gameId === gameId).forEach((message) => byId.set(message.id, message));
        messages.value = [...byId.values()].sort((first, second) => first.id - second.id);
    }

    const channelName = `games.${gameId}`;
    const channel = echo<'reverb'>().private(channelName);
    const notifiedIds = new Set<number>();
    const stopNotifications = router.on('live', ({ detail }) => {
        if (
            disposed ||
            accessDenied.value ||
            detail.event !== 'chat.message.created' ||
            detail.channel.name !== channelName
        ) {
            return;
        }

        const { message } = detail.payload as { message: ChatMessage };

        if (
            message.gameId === gameId &&
            !notifiedIds.has(message.id) &&
            !messages.value.some((existing) => existing.id === message.id)
        ) {
            notifiedIds.add(message.id);
            onMessageReceived?.(message);
        }
    });

    function denyAccess(): void {
        accessDenied.value = true;
        messages.value = [];
    }

    watch(
        () => page.props.chat,
        (chat) => {
            if (disposed || accessDenied.value || chat === undefined) {
                return;
            }

            if (chat === null) {
                denyAccess();

                return;
            }

            if (chat.gameId !== gameId) {
                return;
            }

            merge(chat.data);

            if (chat.hasMore && !chat.data.some((message) => message.id <= syncedThroughId)) {
                void synchronize();
            }
        },
        { flush: 'sync' },
    );

    function handleDenied(error: unknown): boolean {
        if (error instanceof HttpResponseError && [403, 404].includes(error.response.status)) {
            denyAccess();

            return true;
        }

        return false;
    }

    async function synchronize(): Promise<void> {
        if (disposed || accessDenied.value) {
            return;
        }

        if (!loaded.value || synchronizing.value) {
            synchronizeAgain = true;

            return;
        }

        synchronizing.value = true;
        historyError.value = '';

        try {
            do {
                synchronizeAgain = false;
                let page: ChatHistoryPage;

                do {
                    page = await catchUpRequest.get(index.url(gameId, { query: { after_id: syncedThroughId } }));
                    merge(page.data);
                    syncedThroughId = Math.max(syncedThroughId, ...page.data.map((message) => message.id));
                } while (page.hasMore && !disposed && !accessDenied.value);
            } while (synchronizeAgain && !disposed && !accessDenied.value);
        } catch (error) {
            if (!handleDenied(error)) {
                historyError.value = 'Не удалось обновить чат. Попробуйте ещё раз.';
            }
        } finally {
            synchronizing.value = false;
        }
    }

    async function loadHistory(): Promise<void> {
        if (disposed || accessDenied.value || historyRequest.processing) {
            return;
        }

        historyError.value = '';

        try {
            const beforeId = loaded.value ? messages.value[0]?.id : undefined;
            const page = await historyRequest.get(index.url(gameId, { query: { before_id: beforeId } }));
            merge(page.data);
            hasMore.value = page.hasMore;

            if (!loaded.value) {
                syncedThroughId = Math.max(0, ...page.data.map((message) => message.id));
                loaded.value = true;
                await synchronize();
            }
        } catch (error) {
            if (!handleDenied(error)) {
                historyError.value = 'Не удалось загрузить сообщения. Попробуйте ещё раз.';
            }
        }
    }

    async function refresh(): Promise<void> {
        if (loaded.value) {
            await synchronize();
        } else {
            await loadHistory();
        }
    }

    async function send(): Promise<void> {
        const body = form.body.trim();

        if (!body || form.processing || accessDenied.value || disposed) {
            return;
        }

        sendError.value = '';
        form.clearErrors();

        try {
            if (lastAttempt?.body !== body) {
                lastAttempt = { body, id: createClientMessageId() };
            }

            form.client_message_id = lastAttempt.id;
            form.body = body;

            const response = await form.submit(store(gameId));

            if (!response) {
                return;
            }

            merge([response.data]);
            form.defaults({ body: '', client_message_id: '' });
            form.resetAndClearErrors();
            lastAttempt = null;
        } catch (error) {
            if (!handleDenied(error) && !form.hasErrors) {
                sendError.value = 'Не удалось отправить сообщение. Повторите отправку — текст сохранён.';
            }
        }
    }

    function clearDraft(): void {
        if (form.processing) {
            return;
        }

        form.resetAndClearErrors();
        sendError.value = '';
        lastAttempt = null;
    }

    function onVisibilityChange(): void {
        if (document.visibilityState === 'visible') {
            void refresh();
        }
    }

    onMounted(() => {
        channel.listen('.pusher:subscription_succeeded', refresh);
        window.addEventListener('focus', refresh);
        document.addEventListener('visibilitychange', onVisibilityChange);

        if (
            !page.liveProps?.chat?.listeners.some(
                ({ channel }) => channel.name === channelName && channel.type === 'private',
            )
        ) {
            router.reload({ only: ['chat'] });
        }

        if (!loaded.value) {
            void loadHistory();
        }
    });

    onUnmounted(() => {
        disposed = true;
        stopNotifications();
        channel.stopListening('.pusher:subscription_succeeded', refresh);
        form.cancel();
        historyRequest.cancel();
        catchUpRequest.cancel();
        window.removeEventListener('focus', refresh);
        document.removeEventListener('visibilitychange', onVisibilityChange);
    });

    return {
        messages,
        hasMore,
        loaded,
        historyError,
        sendError,
        accessDenied,
        connectionStatus,
        form,
        loading: computed(() => historyRequest.processing),
        loadHistory,
        refresh,
        send,
        clearDraft,
    };
}
