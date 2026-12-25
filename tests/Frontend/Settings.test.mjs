import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { parse } from '@vue/compiler-sfc';

function readComponent(path) {
    const source = readFileSync(new URL(`../../resources/js/${path}.vue`, import.meta.url), 'utf8');
    const { descriptor, errors } = parse(source);
    assert.deepEqual(errors, []);

    return descriptor;
}

for (const [page, title] of [
    ['Profile', 'Настройки профиля'],
    ['Security', 'Безопасность'],
    ['Appearance', 'Внешний вид'],
    ['Billing', 'Баланс и подписка'],
]) {
    test(`settings/${page} uses its Russian title in the browser tab and breadcrumb`, () => {
        const { scriptSetup, template } = readComponent(`pages/settings/${page}`);
        assert.ok(scriptSetup.content.includes(`title: '${title}'`));
        assert.ok(template.content.includes(`<Head title="${title}"`));
    });
}

test('settings navigation has Russian labels for each destination', () => {
    const { scriptSetup, template } = readComponent('layouts/settings/Layout');

    assert.match(template.content, /<nav\b[^>]*aria-label="Настройки"/);
    assert.match(scriptSetup.content, /title: 'Профиль',\s*href: editProfile\(\)/);
    assert.match(scriptSetup.content, /title: 'Безопасность',\s*href: editSecurity\(\)/);
    assert.match(scriptSetup.content, /title: 'Внешний вид',\s*href: editAppearance\(\)/);
    assert.match(scriptSetup.content, /title: 'Баланс и подписка',\s*href: showBilling\(\)/);
});

test('theme choices use Russian labels and preserve their saved values', () => {
    const { scriptSetup } = readComponent('components/AppearanceTabs');

    assert.match(scriptSetup.content, /value: 'light', Icon: Sun, label: 'Светлая'/);
    assert.match(scriptSetup.content, /value: 'dark', Icon: Moon, label: 'Тёмная'/);
    assert.match(scriptSetup.content, /value: 'system', Icon: Monitor, label: 'Системная'/);
});

test('password confirmation before opening security settings is in Russian', () => {
    const { template } = readComponent('pages/auth/ConfirmPassword');

    assert.match(template.content, /<Head title="Подтверждение пароля"/);
    assert.match(template.content, /<PasswordInput\b[^>]*autocomplete="current-password"[^>]*placeholder="Пароль"/);
    assert.match(template.content, /<Button type="submit"[^>]*data-test="confirm-password-button"[^>]*>[\s\S]*?Подтвердить пароль/);
    assert.match(template.content, /:message="errors.password"/);
});
