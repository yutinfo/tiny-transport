import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';

const compose = (args) => execFileSync('docker', ['compose', 'exec', '-T', 'app-e2e', ...args], {
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe'],
});

/** Reset the e2e database to the seeded demo data and record ids the tests need. */
export default async function globalSetup() {
    if (process.env.E2E_SKIP_RESET === '1') {
        return;
    }

    compose(['php', 'artisan', 'migrate:fresh', '--seed', '--force']);
    compose(['php', 'artisan', 'optimize:clear']);

    const json = compose(['php', 'e2e/seed-state.php']);

    mkdirSync('e2e/.state', { recursive: true });
    writeFileSync('e2e/.state/seed.json', json.trim().split('\n').pop());
}
