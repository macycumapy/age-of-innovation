<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';

defineOptions({
    layout: {
        title: 'Подтверждение пароля',
        description: 'Введите пароль от аккаунта, чтобы продолжить.',
    },
});
</script>

<template>
    <Head title="Подтверждение пароля" />

    <Form v-bind="store.form()" reset-on-success v-slot="{ errors, processing }" class="grid gap-6">
        <div class="grid gap-2">
            <Label for="password">Пароль</Label>
            <PasswordInput
                id="password"
                name="password"
                required
                autocomplete="current-password"
                autofocus
                placeholder="Пароль"
            />
            <InputError :message="errors.password" />
        </div>

        <Button type="submit" class="w-full" :disabled="processing" data-test="confirm-password-button">
            <Spinner v-if="processing" />
            Подтвердить пароль
        </Button>
    </Form>
</template>
