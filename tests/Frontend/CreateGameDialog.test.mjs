import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { compile } from '@vue/compiler-dom';
import { parse } from '@vue/compiler-sfc';
import { renderToString } from '@vue/server-renderer';
import * as Vue from 'vue';

const source = readFileSync(new URL('../../resources/js/components/game/CreateGameDialog.vue', import.meta.url), 'utf8');
const { descriptor } = parse(source);
const { code } = compile(descriptor.template.content, { mode: 'function', prefixIdentifiers: true });

async function renderDialog(canCreateLobby, errors = {}) {
    const app = Vue.createSSRApp({
        render: new Function('Vue', code)(Vue),
        data: () => ({
            GameController: { store: { form: () => ({}) } },
            canCreateLobby,
            isOpen: true,
            showBilling: () => '/settings/billing',
        }),
    });
    const passthrough = {
        render() {
            return Vue.h('div', this.$slots.default?.());
        },
    };

    for (const name of [
        'Alert', 'AlertDescription', 'Dialog', 'DialogClose', 'DialogContent', 'DialogDescription', 'DialogFooter',
        'DialogHeader', 'DialogTitle', 'DialogTrigger', 'InputError', 'TriangleAlert',
    ]) {
        app.component(name, passthrough);
    }

    for (const [name, component] of Object.entries({
        Form: (_, { slots }) => Vue.h('form', slots.default?.({ errors, processing: false })),
        Button: (_, { attrs, slots }) => Vue.h('button', attrs, slots.default?.()),
        Link: (_, { attrs, slots }) => Vue.h('a', attrs, slots.default?.()),
    })) {
        app.component(name, component);
    }

    return renderToString(app);
}

test('the modal opens with a billing link and a disabled submit button when creation is blocked', async () => {
    const html = await renderDialog(false);
    assert.match(html, /<button variant="gold">Новая игра<\/button>/);
    assert.match(html, /Для создания лобби активируйте подписку организатора/);
    assert.match(html, /href="\/settings\/billing"[^>]*>Баланс и подписка/);
    assert.match(html, /<button type="submit"[^>]* disabled/);
    assert.doesNotMatch(html, /name="map_variant"/);
});

test('users with access can select the map and submit the form', async () => {
    const html = await renderDialog(true);
    assert.match(html, /name="map_variant"/);
    assert.match(html, /<button type="submit" variant="gold">Создать игру<\/button>/);
    assert.doesNotMatch(html, /\/settings\/billing/);
});

test('a server rejection also disables submission and shows the billing link', async () => {
    const html = await renderDialog(true, { billing: 'Пробная партия уже использована.' });
    assert.match(html, /Пробная партия уже использована/);
    assert.match(html, /href="\/settings\/billing"/);
    assert.match(html, /<button type="submit"[^>]* disabled/);
});
