import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtempSync, mkdirSync, writeFileSync, copyFileSync, readFileSync, existsSync, rmSync } from 'node:fs';
import { createRequire } from 'node:module';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import test from 'node:test';

const require = createRequire(import.meta.url);
const workflow = require('js-yaml').load(readFileSync(new URL('../.github/workflows/ci-cd.yml', import.meta.url), 'utf8'));

for (const failure of ['none', 'fetch', 'revision', 'deploy']) {
    test(`remote script executes deployment and propagates errors (${failure})`, () => {
        const directory = mkdtempSync(join(tmpdir(), 'remote-deployment-'));
        const project = join(directory, 'project with spaces');
        const bin = join(directory, 'bin');
        const marker = join(project, 'deployed-build');

        try {
            mkdirSync(project);
            mkdirSync(bin);
            writeFileSync(join(bin, 'git'), `#!/usr/bin/env bash
set -eu
if [ "$1" = fetch ] && [ "$DEPLOY_TEST_FAILURE" = fetch ]; then
    exit 23
fi
if [ "$1" = rev-parse ]; then
    if [ "$DEPLOY_TEST_FAILURE" = revision ]; then
        echo unexpected-revision
    else
        echo expected-revision
    fi
fi
`, { mode: 0o755 });
            writeFileSync(join(project, 'deploy.sh'), `#!/usr/bin/env bash
set -eu
if [ "$DEPLOY_TEST_FAILURE" = deploy ]; then
    exit 24
fi
printf '%s' "$1" > deployed-build
`);
            const remote = workflow.jobs.deploy.steps.find(step => step.name === 'Run command on remote server');
            assert.equal(typeof remote.with.script, 'string');
            const script = remote.with.script
                .replaceAll('${{ vars.PROJECT_FOLDER }}', project)
                .replaceAll('${{ github.sha }}', 'expected-revision')
                .replaceAll('${{ github.run_id }}', '123');
            const result = spawnSync('bash', ['-c', script], {
                cwd: directory,
                env: { ...process.env, PATH: `${bin}:${process.env.PATH}`, DEPLOY_TEST_FAILURE: failure },
            });
            assert.equal(result.status, { none: 0, fetch: 23, revision: 1, deploy: 24 }[failure], result.stderr.toString());
            assert.equal(existsSync(marker), failure === 'none');

            if (failure === 'none') {
                assert.equal(readFileSync(marker, 'utf8'), '.deploy/123');
            }
        } finally {
            rmSync(directory, { recursive: true, force: true });
        }
    });
}

for (const failure of ['none', 'missing-ssr', 'startup', 'database', 'permissions', 'composer', 'migration', 'ssr-service']) {
    test(`deployment starts its dependencies before Composer and handles failures (${failure})`, () => {
        const directory = mkdtempSync(join(tmpdir(), 'deployment-'));

        try {
            mkdirSync(join(directory, 'bin'));
            mkdirSync(join(directory, 'vendor/bin'), { recursive: true });
            mkdirSync(join(directory, '.deploy/release/public/build'), { recursive: true });
            mkdirSync(join(directory, '.deploy/release/bootstrap/ssr'), { recursive: true });
            copyFileSync(new URL('../deploy.sh', import.meta.url), join(directory, 'deploy.sh'));
            writeFileSync(join(directory, '.deploy/release/public/build/manifest.json'), '{}');

            if (failure !== 'missing-ssr') {
                writeFileSync(join(directory, '.deploy/release/bootstrap/ssr/app.js'), 'export {};');
            }

            writeFileSync(join(directory, 'bin/docker'), `#!/usr/bin/env bash
set -eu
printf 'docker %s\\n' "$*" >> commands.log
if [ "$DEPLOY_TEST_FAILURE" = startup ] && [ "$2" = up ]; then
    exit 1
fi
if [ "$DEPLOY_TEST_FAILURE" = database ] && [ "$2" = exec ]; then
    exit 1
fi
`, { mode: 0o755 });
            writeFileSync(join(directory, 'vendor/bin/sail'), `#!/usr/bin/env bash
set -eu
test "$APP_SERVICE" = app
printf '%s\\n' "$*" >> commands.log
if [ "$DEPLOY_TEST_FAILURE" = permissions ] && [ "$1" = exec ]; then
    exit 1
fi
if [ "$DEPLOY_TEST_FAILURE" = composer ] && [ "$1" = composer ]; then
    exit 1
fi
if [ "$DEPLOY_TEST_FAILURE" = migration ] && [[ "$*" == artisan\\ migrate* ]]; then
    exit 1
fi
if [ "$DEPLOY_TEST_FAILURE" = ssr-service ] && [[ "$*" == up*'--wait ssr' ]]; then
    exit 1
fi
`, { mode: 0o755 });
            const result = spawnSync('bash', ['deploy.sh', '.deploy/release'], {
                cwd: directory,
                env: { ...process.env, PATH: `${join(directory, 'bin')}:${process.env.PATH}`, DEPLOY_TEST_FAILURE: failure },
            });
            assert.equal(result.status, failure === 'none' ? 0 : 1, result.stderr.toString());

            if (failure === 'missing-ssr') {
                assert.match(result.stderr.toString(), /SSR build is missing/);
                assert.equal(existsSync(join(directory, 'commands.log')), false);

                return;
            }

            const commands = readFileSync(join(directory, 'commands.log'), 'utf8');
            const operations = commands.trimEnd().split('\n');
            assert.equal(operations[0], 'docker compose up -d --no-build --wait --wait-timeout 60 mysql redis app');

            if (failure === 'startup') {
                assert.equal(operations.length, 1);
                assert.ok(existsSync(join(directory, '.deploy/release')));

                return;
            }

            assert.equal(operations[1], 'docker compose exec -T mysql mysqladmin --protocol=TCP --host=127.0.0.1 --connect-timeout=2 --wait=15 --silent ping');

            if (failure === 'database') {
                assert.equal(operations.length, 2);
                assert.match(result.stderr.toString(), /MySQL did not become ready for deployment/);
                assert.ok(existsSync(join(directory, '.deploy/release')));

                return;
            }

            assert.equal(operations[2], 'exec -T --user root app chown -R sail:sail vendor bootstrap/cache storage');
            assert.equal(commands.includes('composer install --no-dev --no-interaction'), failure !== 'permissions');
            assert.equal(commands.includes('artisan down --retry=60'), ['none', 'migration', 'ssr-service'].includes(failure));

            if (failure === 'none' || failure === 'migration') {
                assert.ok(commands.trimEnd().endsWith('artisan up'));
            }

            const installed = ['none', 'ssr-service'].includes(failure);
            assert.equal(existsSync(join(directory, 'public/build/manifest.json')), installed);
            assert.equal(existsSync(join(directory, 'bootstrap/ssr/app.js')), installed);
            assert.equal(commands.includes('up -d --no-deps --force-recreate --wait ssr'), installed);
            assert.equal(operations.includes('restart app'), failure === 'none');

            const servicesStartup = operations.indexOf('up -d --no-deps --force-recreate horizon reverb mcp nginx pulse');
            assert.equal(servicesStartup !== -1, failure === 'none');

            if (failure === 'none') {
                const migration = operations.indexOf('artisan migrate --seed --force --no-interaction');
                assert.ok(migration !== -1 && migration < servicesStartup);
                assert.doesNotMatch(commands, /\bscheduler\b/);
            }

            assert.equal(existsSync(join(directory, '.deploy/release')), failure !== 'none');
        } finally {
            rmSync(directory, { recursive: true, force: true });
        }
    });
}

test('Sail is available in production dependencies', () => {
    const composer = JSON.parse(readFileSync(new URL('../composer.json', import.meta.url), 'utf8'));
    const lock = JSON.parse(readFileSync(new URL('../composer.lock', import.meta.url), 'utf8'));
    assert.ok(composer.require['laravel/sail']);
    assert.equal(composer['require-dev']['laravel/sail'], undefined);
    assert.ok(lock.packages.some(item => item.name === 'laravel/sail'));
    assert.ok(!lock['packages-dev'].some(item => item.name === 'laravel/sail'));
});

test('Mailpit runs in the same profile as the test database and publishes only a local web UI', () => {
    const compose = require('js-yaml').load(readFileSync(new URL('../docker-compose.yml', import.meta.url), 'utf8'));
    const { app, mailpit, mysql_test: testDatabase } = compose.services;

    assert.deepEqual(mailpit.profiles, ['dev']);
    assert.ok(testDatabase.profiles.includes('dev'));
    assert.ok(mailpit.networks.some(network => app.networks.includes(network)));
    assert.deepEqual(mailpit.ports, ['127.0.0.1:${FORWARD_MAILPIT_DASHBOARD_PORT:-8025}:8025']);
});
