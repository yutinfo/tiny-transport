import { cpSync, existsSync, mkdirSync, realpathSync, rmSync, statSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const require = createRequire(import.meta.url);
const root = realpathSync(fileURLToPath(new URL('..', import.meta.url)));
const adminLte = dirname(require.resolve('admin-lte/package.json'));
const publicPlugins = resolve(root, 'public/plugins');

const plugins = [
    'chart.js',
    'datatables',
    'datatables-bs4',
    'datatables-buttons',
    'datatables-responsive',
    'daterangepicker',
    'fontawesome-free',
    'icheck-bootstrap',
    'jquery',
    'jszip',
    'moment',
    'pdfmake',
    'select2',
    'sweetalert2',
];

// These mappings point at package roots. Publish only their browser assets.
const browserFiles = {
    daterangepicker: ['daterangepicker.css', 'daterangepicker.js'],
    'icheck-bootstrap': ['icheck-bootstrap.css', 'icheck-bootstrap.min.css', 'LICENSE'],
};

function pluginFiles(name) {
    const published = resolve(adminLte, 'plugins', name);
    if (existsSync(published)) {
        return [{ source: published, target: resolve(publicPlugins, name) }];
    }

    // AdminLTE's npm tarball omits plugins/ but ships its publish mappings.
    const mappings = require('admin-lte/build/npm/Plugins.js').filter(({ to }) =>
        to === `plugins/${name}` || to.startsWith(`plugins/${name}/`)
    );
    if (mappings.length === 0) {
        throw new Error(`No AdminLTE publish mapping for ${name}`);
    }

    return mappings.flatMap(({ from, to }) => {
        const source = resolve(root, from);
        const target = resolve(root, 'public', to);
        const files = browserFiles[name];

        return files
            ? files.map(file => ({ source: resolve(source, file), target: resolve(target, file) }))
            : [{ source, target }];
    });
}

const copies = plugins.flatMap(pluginFiles);
for (const { source } of copies) {
    statSync(source);
}

mkdirSync(publicPlugins, { recursive: true });
const pluginDirectories = [publicPlugins, ...plugins.map(name => resolve(publicPlugins, name))];
for (const directory of pluginDirectories) {
    if (existsSync(directory) && realpathSync(directory) !== directory) {
        throw new Error(`Unexpected plugin directory location: ${directory}`);
    }
}

for (const directory of pluginDirectories.slice(1)) {
    rmSync(directory, { recursive: true, force: true });
}
for (const { source, target } of copies) {
    cpSync(source, target, { recursive: true });
}

console.log(`Synced ${plugins.length} AdminLTE plugins to public/plugins`);
