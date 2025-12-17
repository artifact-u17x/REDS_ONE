import { sveltekit } from '@sveltejs/kit/vite';
import { defineConfig } from 'vite';
import path from "path";
import fs from "fs";

export default defineConfig(({ command }) => {
    const isDev = command === 'serve';

    return {
        plugins: [sveltekit()],
        server: {
            port: 3001,
            ...(isDev && {
                allowedHosts: ['klams.dv'],
                https: {
                    key: fs.readFileSync("../certs/klams.dv-key.pem"),
                    cert: fs.readFileSync("../certs/klams.dv.pem"),
                },
            }),
            preview: {
                port: 3001,
            },
            optimizeDeps: {
                exclude: ['jsts'],
            },
        },
    };
});
