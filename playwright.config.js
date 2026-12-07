import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: './tests/e2e',
  fullyParallel: true,
  reporter: 'list',
  timeout: 15000,
  use: {
    browserName: 'chromium',
    headless: true,
    viewport: { width: 1365, height: 900 },
  },
});
