import { defineConfigWithVueTs, vueTsConfigs } from '@vue/eslint-config-typescript';
import skipFormatting from '@vue/eslint-config-prettier/skip-formatting';
import pluginVue from 'eslint-plugin-vue';

// Linting for the Vue + TypeScript frontend. Formatting is left to Prettier.
export default defineConfigWithVueTs(
    {
        name: 'exoatlas/files',
        files: ['resources/js/**/*.{ts,vue}'],
    },
    {
        name: 'exoatlas/ignores',
        ignores: ['vendor/**', 'node_modules/**', 'public/**', 'bootstrap/ssr/**', 'storage/**'],
    },
    pluginVue.configs['flat/recommended'],
    vueTsConfigs.recommended,
    {
        name: 'exoatlas/rules',
        rules: {
            // Inertia page components use single-word names, such as Home.
            'vue/multi-word-component-names': 'off',
        },
    },
    skipFormatting,
);
