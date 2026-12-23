<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Восстановление пароля',
        description: 'Введите адрес электронной почты, на который отправить ссылку для сброса пароля',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Восстановление пароля" />

    <div v-if="status" role="status" class="mb-4 text-center text-sm font-medium text-green-400">
        {{ status }}
    </div>

    <Form v-bind="email.form()" v-slot="{ errors, processing }" class="flex flex-col gap-6">
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">Электронная почта</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    required
                    autofocus
                    placeholder="email@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <Button
                type="submit"
                class="mt-4 w-full"
                :disabled="processing"
                data-test="email-password-reset-link-button"
            >
                <Spinner v-if="processing" />
                Отправить ссылку
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            <TextLink :href="login()">Вернуться ко входу</TextLink>
        </div>
    </Form>
</template>
