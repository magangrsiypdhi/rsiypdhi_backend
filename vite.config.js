import { writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

const appVersionToken = '__APP_BUILD_VERSION__';
const constantsPath = resolve(import.meta.dirname, 'resources/js/lib/constants.ts');

function formatAppVersion(date) {
    const pad = (value) => String(value).padStart(2, '0');
    return `${pad(date.getDate())}.${pad(date.getMonth() + 1)}.${date.getFullYear()}.${pad(date.getHours())}${pad(date.getMinutes())}`;
}

/**
 * Replaces the `appVersion` placeholder in `resources/js/lib/constants.ts`
 * with a build timestamp during `vite build`.
 */
function appVersionPlugin() {
    let version;

    return {
        name: 'app-version',
        apply: 'build',
        enforce: 'pre',
        load(id) {
            if (id.split('?')[0] === constantsPath) {
                return `export const appVersion = '${appVersionToken}'`;
            }
        },
        generateBundle(_outputOptions, bundle) {
            if (!version) {
                version = formatAppVersion(new Date());
            }

            const buildVersion = version;

            for (const file of Object.values(bundle)) {
                if (file.type === 'chunk' && file.code.includes(appVersionToken)) {
                    file.code = file.code.replaceAll(appVersionToken, buildVersion);
                } else if (file.type === 'asset' && typeof file.source === 'string' && file.source.includes(appVersionToken)) {
                    file.source = file.source.replaceAll(appVersionToken, buildVersion);
                }
            }

            writeFileSync(constantsPath, `export const appVersion = '${buildVersion}'\n`);
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        appVersionPlugin(),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            '~': resolve(import.meta.dirname, 'resources/js'),
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
    optimizeDeps: {
        include: ['@tanstack/react-table'],
    },
});
