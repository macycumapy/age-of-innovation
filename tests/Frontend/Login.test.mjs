import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { parse } from '@vue/compiler-sfc';

test('login offers the password reset link when password resets are enabled', () => {
    const source = readFileSync(new URL('../../resources/js/pages/auth/Login.vue', import.meta.url), 'utf8');
    const { descriptor } = parse(source);

    assert.match(descriptor.scriptSetup.content, /import \{ request \} from '@\/routes\/password'/);
    assert.match(
        descriptor.template.content,
        /<TextLink\s+v-if="canResetPassword"\s+:href="request\(\)"[^>]*>\s*Забыли пароль\?\s*<\/TextLink>/,
    );
});
