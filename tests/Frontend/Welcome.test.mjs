import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import test from 'node:test';
import { parse } from '@vue/compiler-sfc';

const source = readFileSync(new URL('../../resources/js/pages/Welcome.vue', import.meta.url), 'utf8');
const { descriptor } = parse(source);
const publicLayout = readFileSync(new URL('../../resources/js/layouts/PublicLayout.vue', import.meta.url), 'utf8');
const publicPanorama = readFileSync(
    new URL('../../resources/js/components/PublicPanorama.vue', import.meta.url),
    'utf8',
);

test('the landing page presents the game logo, original title and Terra Mystica connection', () => {
    const template = descriptor.template.content;
    const heading = template.match(/<h1\b[^>]*>([\s\S]*?)<\/h1>/)?.[1];

    assert.match(publicLayout, /import logo from ['"]\.\.\/\.\.\/images\/logo\.png['"]/);
    assert.match(
        publicLayout,
        /<header\b[^>]*>[\s\S]*?<Link\s+:href="home\(\)"[^>]*>\s*<img\b[^>]*:src="logo"[^>]*>\s*Age of Innovation\s*<\/Link>/,
    );
    assert.match(template, /<Head title="Age of Innovation">/);
    assert.equal(
        heading
            ?.replace(/<[^>]+>/g, '')
            .replace(/\s+/g, ' ')
            .trim(),
        'Age of Innovation',
    );
    assert.doesNotMatch(template, /\bfont-serif\b/);
    assert.match(
        template,
        /<\/h1>\s*<p\b[^>]*>\s*Самостоятельная игра во вселенной культовой\s+<strong\b[^>]*>Terra Mystica<\/strong>\./,
    );
});

test('the first screen uses the panorama while the atlas illustrates the map mechanics below', () => {
    const template = descriptor.template.content;
    const hero = template.match(/<PublicPanorama\b[^>]*>([\s\S]*?)<\/PublicPanorama>/)?.[1];

    assert.match(publicPanorama, /import landscape from ['"]\.\.\/\.\.\/images\/background\.jpg['"]/);
    assert.match(publicPanorama, /<img\s+:src="landscape"\s+alt=""/);
    assert.ok(hero);
    assert.doesNotMatch(hero, /terrainAtlas/);
    assert.match(template, /<section aria-labelledby="mechanics-title"[\s\S]*?<img\s+:src="terrainAtlas"/);
    assert.ok(existsSync(new URL('../../resources/images/terrain_atlas.webp', import.meta.url)));
});

test('the header sticks to the top and the gameplay anchor allows for its height', () => {
    const template = descriptor.template.content;

    assert.match(publicLayout, /<header class="[^"]*\bsticky top-0\b/);
    assert.match(template, /href="#gameplay"/);
    assert.match(template, /<section\s+id="gameplay"[^>]*class="[^"]*\bscroll-mt-28\b/);
});

test('the landing page presents both play modes, key mechanics and a closing call to action', () => {
    const template = descriptor.template.content;

    assert.match(descriptor.scriptSetup.content, /title: 'С другими игроками'/);
    assert.match(descriptor.scriptSetup.content, /title: 'С ботами'/);
    assert.match(template, /aria-labelledby="modes-title"[\s\S]*?v-for="mode in gameModes"/);
    assert.match(template, /aria-labelledby="mechanics-title"[\s\S]*?v-for="mechanic in mechanics"/);
    assert.match(
        template,
        /aria-labelledby="start-title"[\s\S]*?\$page\.props\.auth\.user \? gamesIndex\(\) : register\(\)/,
    );
});

test('each mechanic card uses its own local illustration', () => {
    const script = descriptor.scriptSetup.content;
    const artworkPaths = [...script.matchAll(/import (\w+) from ['"](\.\.\/\.\.\/images\/landing\/[^'"]+\.webp)['"]/g)];

    assert.equal(artworkPaths.length, 6);
    assert.equal(new Set(artworkPaths.map(([, , path]) => path)).size, 6);

    for (const [, name, path] of artworkPaths) {
        assert.match(script, new RegExp(`artwork: ${name},`));
        assert.ok(existsSync(new URL(`../../resources/js/pages/${path}`, import.meta.url)));
    }

    assert.match(descriptor.template.content, /<img\s+:src="mechanic.artwork"[^>]*loading="lazy"/);
});

test('the footer provides a clickable feedback email address', () => {
    const footer = publicLayout.match(/<footer\b[^>]*>([\s\S]*?)<\/footer>/)?.[1];

    assert.ok(footer);
    assert.match(footer, /class="[^"]*\bjustify-center\b[^"]*\btext-center\b/);
    assert.match(footer, /Предложения и замечания/);
    assert.match(footer, /<a\s+href="mailto:kopperphild@gmail\.com"[^>]*>\s*kopperphild@gmail\.com\s*<\/a>/);
});

test('the landing page and auth forms share a color transition that respects reduced motion', () => {
    const css = readFileSync(new URL('../../resources/css/app.css', import.meta.url), 'utf8');
    const authLayout = readFileSync(
        new URL('../../resources/js/layouts/auth/AuthPublicLayout.vue', import.meta.url),
        'utf8',
    );

    assert.match(css, /@utility color-transition\s*\{\s*@apply transition-colors duration-300 ease-out;/);
    assert.match(css, /@media \(prefers-reduced-motion: reduce\)\s*\{\s*transition: none;/);
    assert.match(authLayout, /\[&_:is\(a,button,input\)\]:color-transition/);

    for (const markup of [descriptor.template.content, publicLayout]) {
        const hoverClasses = [...markup.matchAll(/class="([^"]*\bhover:(?:text|bg|border)-[^"]*)"/g)];

        assert.ok(hoverClasses.length > 0);

        for (const [, classes] of hoverClasses) {
            assert.match(classes, /\bcolor-transition\b/);
        }
    }
});

test('the landing page and game list share the gold primary button style', () => {
    const gameList = readFileSync(new URL('../../resources/js/pages/games/Index.vue', import.meta.url), 'utf8');
    const createGameDialog = readFileSync(
        new URL('../../resources/js/components/game/CreateGameDialog.vue', import.meta.url),
        'utf8',
    );

    assert.equal([...descriptor.template.content.matchAll(/<Button as-child variant="gold" size="cta">/g)].length, 2);
    assert.match(gameList, /<Button as-child variant="gold" size="cta"[^>]*>\s*<Link :href="show\(game.id\)">/);
    assert.match(createGameDialog, /<Button variant="gold" size="cta">Новая игра<\/Button>/);
    assert.match(createGameDialog, /<Button type="submit" variant="gold" size="cta"/);
    assert.match(createGameDialog, /<Button type="button" variant="outline" size="cta">Отмена<\/Button>/);
});

test('login and registration share the landing page shell and panorama', () => {
    const entry = readFileSync(new URL('../../resources/js/app.ts', import.meta.url), 'utf8');
    const authLayout = readFileSync(
        new URL('../../resources/js/layouts/auth/AuthPublicLayout.vue', import.meta.url),
        'utf8',
    );

    assert.match(descriptor.template.content, /<PublicLayout>[\s\S]*?<PublicPanorama shade="gradient"/);
    assert.match(publicPanorama, /shade === 'gradient'\s+\? 'bg-linear-to-r[^']+'\s+: 'bg-\[#121811\]\/50'/);
    assert.match(
        authLayout,
        /<PublicLayout>[\s\S]*?<PublicPanorama shade="uniform" class="[^"]*items-center justify-center[^"]*">/,
    );
    assert.match(entry, /case name === 'auth\/Login':\s*case name === 'auth\/Register':\s*return AuthPublicLayout;/);
    assert.match(entry, /case name\.startsWith\('auth\/'\):\s*return AuthLayout;/);
});
