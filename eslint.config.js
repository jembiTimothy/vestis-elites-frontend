import js from '@eslint/js';
import globals from 'globals';

export default [
  {
    ignores: ['.validation/**', 'node_modules/**', 'playwright-report/**', 'test-results/**'],
  },
  {
    files: ['.validation/**/*.js'],
    languageOptions: {
      ecmaVersion: 'latest',
      sourceType: 'script',
      globals: { ...globals.browser },
    },
    rules: {
      ...js.configs.recommended.rules,
      'no-unused-vars': ['error', { args: 'none', caughtErrors: 'none' }],
    },
  },
];
