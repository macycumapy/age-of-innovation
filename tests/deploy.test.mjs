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

for (const failure of ['none', 'standalone', 'no-compose', 'missing-ssr', 'startup', 'redis-health', 'database', 'permissions', 'composer', 'migration', 'ssr-service']) {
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

            const composeCommands = `
printf '%s %s\\n' "$compose" "$*" >> commands.log
if [ "$DEPLOY_TEST_FAILURE" = startup ] && [ "$1" = up ]; then
    exit 1
fi
if [ "$DEPLOY_TEST_FAILURE" = database ] && [ "$1" = exec ]; then
    exit 1
fi
if [ "$1" = ps ]; then
    printf '%s-container\\n' "$3"
fi
`;
            writeFileSync(join(directory, 'bin/docker'), `#!/usr/bin/env bash
set -eu
if [ "$*" = 'compose version' ]; then
    [[ "$DEPLOY_TEST_FAILURE" != standalone && "$DEPLOY_TEST_FAILURE" != no-compose ]]
    exit
fi
if [ "$1" = inspect ]; then
    printf 'docker %s\\n' "$*" >> commands.log
    if [[ "$DEPLOY_TEST_FAILURE:$4" == 'redis-health:redis-container' || "$DEPLOY_TEST_FAILURE:$4" == 'ssr-service:ssr-container' ]]; then
        printf 'unhealthy\\n'
    else
        printf 'healthy\\n'
    fi
    exit
fi
test "$1" = compose
shift
compose='docker compose'
${composeCommands}
`, { mode: 0o755 });
            writeFileSync(join(directory, 'bin/docker-compose'), `#!/usr/bin/env bash
set -eu
if [ "$1" = version ]; then
    [ "$DEPLOY_TEST_FAILURE" = standalone ]
    exit
fi
compose=docker-compose
${composeCommands}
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
`, { mode: 0o755 });
            const succeeded = ['none', 'standalone'].includes(failure);
            const compose = failure === 'standalone' ? 'docker-compose' : 'docker compose';
            const result = spawnSync('bash', ['deploy.sh', '.deploy/release'], {
                cwd: directory,
                env: { ...process.env, PATH: `${join(directory, 'bin')}:${process.env.PATH}`, DEPLOY_TEST_FAILURE: failure },
            });
            assert.equal(result.status, succeeded ? 0 : 1, result.stderr.toString());

            if (['missing-ssr', 'no-compose'].includes(failure)) {
                assert.match(result.stderr.toString(), failure === 'missing-ssr' ? /SSR build is missing/ : /Docker Compose is not available/);
                assert.equal(existsSync(join(directory, 'commands.log')), false);

                return;
            }

            const commands = readFileSync(join(directory, 'commands.log'), 'utf8');
            const operations = commands.trimEnd().split('\n');
            assert.equal(operations[0], `${compose} up -d --no-build mysql redis app`);

            if (failure === 'startup') {
                assert.equal(operations.length, 1);
                assert.ok(existsSync(join(directory, '.deploy/release')));

                return;
            }

            assert.equal(operations[1], `${compose} ps -q redis`);
            assert.equal(operations[2], 'docker inspect --format {{.State.Health.Status}} redis-container');

            if (failure === 'redis-health') {
                assert.equal(operations.length, 3);
                assert.match(result.stderr.toString(), /redis did not become healthy during deployment/);
                assert.ok(existsSync(join(directory, '.deploy/release')));

                return;
            }

            assert.equal(operations[3], `${compose} exec -T mysql mysqladmin --protocol=TCP --host=127.0.0.1 --connect-timeout=2 --wait=15 --silent ping`);

            if (failure === 'database') {
                assert.equal(operations.length, 4);
                assert.match(result.stderr.toString(), /MySQL did not become ready for deployment/);
                assert.ok(existsSync(join(directory, '.deploy/release')));

                return;
            }

            assert.equal(operations[4], 'exec -T --user root app chown -R sail:sail vendor bootstrap/cache storage');
            assert.equal(commands.includes('composer install --no-dev --no-interaction'), failure !== 'permissions');
            assert.equal(commands.includes('artisan down --retry=60'), succeeded || ['migration', 'ssr-service'].includes(failure));

            if (succeeded || ['migration', 'ssr-service'].includes(failure)) {
                assert.ok(commands.trimEnd().endsWith('artisan up'));
            }

            const installed = succeeded || failure === 'ssr-service';
            assert.equal(existsSync(join(directory, 'public/build/manifest.json')), installed);
            assert.equal(existsSync(join(directory, 'bootstrap/ssr/app.js')), installed);
            const ssrStartup = operations.indexOf(`${compose} up -d --no-deps --force-recreate ssr`);
            assert.equal(ssrStartup !== -1, installed);

            if (installed) {
                assert.equal(operations[ssrStartup + 1], `${compose} ps -q ssr`);
                assert.equal(operations[ssrStartup + 2], 'docker inspect --format {{.State.Health.Status}} ssr-container');
            }

            assert.equal(operations.includes('restart app'), succeeded);
            const servicesStartup = operations.indexOf('up -d --no-deps --force-recreate horizon reverb mcp nginx pulse');
            assert.equal(servicesStartup !== -1, succeeded);

            if (succeeded) {
                const migration = operations.indexOf('artisan migrate --seed --force --no-interaction');
                assert.ok(migration !== -1 && migration < servicesStartup);
                assert.doesNotMatch(commands, /\bscheduler\b/);
            }

            assert.equal(existsSync(join(directory, '.deploy/release')), !succeeded);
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
