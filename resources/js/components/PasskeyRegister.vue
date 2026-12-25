<script setup lang="ts">
import { InvalidDomainError, NotSupportedError, PasskeyExistsError, UserCancelledError } from '@laravel/passkeys';
import { usePasskeyRegister } from '@laravel/passkeys/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const emit = defineEmits<{
    success: [];
}>();

const getDefaultPasskeyName = () => {
    const ua = navigator.userAgent;

    const browser = [
        { pattern: /Edg|Edge/, name: 'Edge' },
        { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
        { pattern: /Firefox|FxiOS/, name: 'Firefox' },
        { pattern: /Chrome|CriOS/, name: 'Chrome' },
        { pattern: /Safari/, name: 'Safari' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    const os = [
        { pattern: /iPhone/, name: 'iPhone' },
        { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
        { pattern: /Android/, name: 'Android' },
        { pattern: /Mac/, name: 'Mac' },
        { pattern: /Windows/, name: 'Windows' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    return [browser, os].filter(Boolean).join(' · ') || '';
};

const name = ref(getDefaultPasskeyName());
const showForm = ref(false);

const { register, isLoading, errorInstance, isSupported } = usePasskeyRegister({
    onSuccess: () => {
        name.value = '';
        showForm.value = false;
        emit('success');
    },
});

const errorMessage = computed(() => {
    const error = errorInstance.value;

    if (!error) {
        return undefined;
    }

    if (error instanceof UserCancelledError) {
        return 'Добавление ключа отменено.';
    }

    if (error instanceof PasskeyExistsError) {
        return 'На этом устройстве уже есть ключ для вашего аккаунта.';
    }

    if (error instanceof InvalidDomainError) {
        return 'Ключи входа недоступны по этому адресу.';
    }

    if (error instanceof NotSupportedError) {
        return 'Этот браузер не поддерживает ключи входа.';
    }

    return 'Не удалось добавить ключ входа. Попробуйте ещё раз.';
});

const handleSubmit = async (event: Event) => {
    event.preventDefault();

    if (!name.value.trim()) {
        return;
    }

    await register(name.value);
};

const handleCancel = () => {
    showForm.value = false;
    name.value = '';
};
</script>

<template>
    <div v-if="!isSupported" class="text-sm text-muted-foreground">Этот браузер не поддерживает ключи входа.</div>

    <Button v-else-if="!showForm" variant="outline" @click="showForm = true">Добавить ключ</Button>

    <form v-else @submit="handleSubmit" class="space-y-4 rounded-lg border border-border bg-muted/50 p-4">
        <div class="grid gap-2">
            <Label for="passkey-name">Название ключа</Label>
            <Input
                id="passkey-name"
                type="text"
                v-model="name"
                placeholder="Например, MacBook Pro или iPhone"
                class="mt-1 block w-full border-foreground/20"
                autofocus
            />
            <p class="text-xs text-muted-foreground">Название поможет найти этот ключ в списке.</p>
        </div>

        <InputError v-if="errorMessage" :message="errorMessage" />

        <div class="flex gap-2">
            <Button type="submit" :disabled="isLoading || !name.trim()">
                {{ isLoading ? 'Добавляем…' : 'Добавить ключ' }}
            </Button>
            <Button type="button" variant="ghost" @click="handleCancel">Отмена</Button>
        </div>
    </form>
</template>
