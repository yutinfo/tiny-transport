// Runs the e2e suite with DOCS_SCREENSHOTS=1 (portable across Windows/macOS/Linux shells).
import { spawnSync } from 'node:child_process';

const result = spawnSync('npx', ['playwright', 'test', ...process.argv.slice(2)], {
    stdio: 'inherit',
    shell: true,
    env: { ...process.env, DOCS_SCREENSHOTS: '1' },
});
process.exit(result.status ?? 1);
