import { defineConfig } from 'vite';
import typo3 from 'vite-plugin-typo3';
import tailwindcss from '@tailwindcss/vite';

// Entry points come from packages/*/Configuration/ViteEntrypoints.json (vite-plugin-typo3).
export default defineConfig({
    build: {
        // Keep small images as files: TYPO3 and the CSS reference them by URL.
        assetsInlineLimit: 0,
    },
    plugins: [
        typo3(),
        tailwindcss(),
        {
            name: 'reload-fluid',
            configureServer({ ws, watcher }) {
                watcher.on('change', (file) => {
                    if (file.endsWith('.html')) {
                        ws.send({ type: 'full-reload' });
                    }
                });
            },
        },
    ],
});
