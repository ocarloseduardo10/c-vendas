import { defineConfig, devices } from '@playwright/test';

/**
 * Configuração do Playwright — C-Vendas (correção 6: testes E2E).
 *
 * Para ativar: `npm install` (as deps estão em package.json), depois
 * `npm run e2e`. Os testes assumem o dev server em http://localhost:4200
 * (iniciado automaticamente pelo `webServer` abaixo).
 */
export default defineConfig({
  testDir: './e2e',
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  reporter: 'html',
  use: {
    baseURL: 'http://localhost:4200',
    trace: 'on-first-retry',
    locale: 'pt-BR',
  },
  projects: [
    { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
    { name: 'mobile-chrome', use: { ...devices['Pixel 5'] } },
  ],
  webServer: {
    command: 'npm run start',
    url: 'http://localhost:4200',
    reuseExistingServer: !process.env.CI,
    timeout: 120_000,
  },
});
