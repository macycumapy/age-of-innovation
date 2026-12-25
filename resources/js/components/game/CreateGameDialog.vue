<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import TriangleAlert from '@lucide/vue/dist/esm/icons/triangle-alert.mjs';
import { ref } from 'vue';
import GameController from '@/actions/App/Http/Controllers/Game/GameController';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { show as showBilling } from '@/routes/billing';

defineProps<{ canCreateLobby: boolean }>();

const isOpen = ref(false);
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogTrigger as-child>
            <Button variant="gold">Новая игра</Button>
        </DialogTrigger>
        <DialogContent class="sm:max-w-lg">
            <Form
                v-bind="GameController.store.form()"
                reset-on-success
                class="contents"
                #default="{ errors, processing }"
                @success="isOpen = false"
            >
                <DialogHeader>
                    <DialogTitle>Новая игра</DialogTitle>
                    <DialogDescription v-if="canCreateLobby && !errors.billing">
                        Выберите сторону игрового поля.
                    </DialogDescription>
                </DialogHeader>

                <fieldset v-if="canCreateLobby && !errors.billing" class="grid gap-2">
                    <legend class="text-sm font-medium">Количество игроков</legend>
                    <div class="flex flex-wrap gap-2">
                        <label
                            class="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm shadow-xs transition-colors has-checked:border-primary has-checked:bg-primary/10 has-checked:text-primary has-focus-visible:ring-3 has-focus-visible:ring-ring/50"
                        >
                            <input
                                type="radio"
                                name="map_variant"
                                value="one_to_three_players"
                                class="size-4 accent-primary"
                                checked
                            />
                            1–3 игрока
                        </label>

                        <label
                            class="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm shadow-xs transition-colors has-checked:border-primary has-checked:bg-primary/10 has-checked:text-primary has-focus-visible:ring-3 has-focus-visible:ring-ring/50"
                        >
                            <input
                                type="radio"
                                name="map_variant"
                                value="three_to_five_players"
                                class="size-4 accent-primary"
                            />
                            3–5 игроков
                        </label>
                    </div>
                    <InputError :message="errors.map_variant" />
                </fieldset>

                <Alert
                    v-else
                    class="border-amber-400 bg-amber-50 text-amber-950 dark:border-amber-500 dark:bg-amber-950/60 dark:text-amber-100"
                >
                    <TriangleAlert aria-hidden="true" />
                    <AlertDescription class="gap-2 text-inherit">
                        <DialogDescription class="text-inherit">
                            {{ errors.billing || 'Для создания лобби активируйте подписку организатора.' }}
                        </DialogDescription>
                        <Link :href="showBilling()" class="font-medium underline underline-offset-4"
                            >Баланс и подписка</Link
                        >
                    </AlertDescription>
                </Alert>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Отмена</Button>
                    </DialogClose>
                    <Button type="submit" variant="gold" :disabled="processing || !canCreateLobby || !!errors.billing">
                        {{ processing ? 'Создание…' : 'Создать игру' }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
