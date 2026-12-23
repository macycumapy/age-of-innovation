<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Подтверждение почты',
        description: 'Перейдите по ссылке в письме, чтобы подтвердить свой адрес электронной почты',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Подтверждение почты" />

    <div class="flex flex-col gap-6">
        <p v-if="$page.props.auth.user?.email" class="text-sm text-muted-foreground">
            Адрес для подтверждения:
            <span class="font-medium break-all text-foreground">{{ $page.props.auth.user.email }}</span>
        </p>

        <p v-if="status === 'verification-link-sent'" role="status" class="text-sm font-medium text-green-400">
            Новая ссылка запрошена. Проверьте почту.
        </p>

        <Form v-bind="send.form()" v-slot="{ processing }">
            <Button type="submit" class="w-full" :disabled="processing">
                <Spinner v-if="processing" />
                Отправить письмо повторно
            </Button>
        </Form>

        <div class="text-center">
            <TextLink :href="logout()" as="button" class="text-sm">Выйти</TextLink>
        </div>
    </div>
</template>
