import skipFormatting from '@vue/eslint-config-prettier/skip-formatting';
import {
    defineConfigWithVueTs,
    vueTsConfigs,
} from '@vue/eslint-config-typescript';
import pluginVue from 'eslint-plugin-vue';

export default defineConfigWithVueTs(
    {
        name: 'app/files',
        files: ['resources/js/**/*.{js,ts,vue}'],
    },
    {
        name: 'app/ignores',
        ignores: ['vendor/**', 'public/**', 'bootstrap/**', 'storage/**'],
    },
    pluginVue.configs['flat/essential'],
    vueTsConfigs.base,
    skipFormatting,
    {
        rules: {
            'vue/multi-word-component-names': 'off',
            // Een deel van de componenten is gewoon JavaScript
            'vue/block-lang': 'off',
        },
    },
);
