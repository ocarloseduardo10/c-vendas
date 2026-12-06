import { test, expect } from '@playwright/test';

/**
 * Smoke test E2E da C-Vendas (correção 6: testes automatizados).
 *
 * Verifica os fluxos públicos mais críticos sem depender de dados de
 * usuário. Para rodar: `npm run e2e` (o dev server sobe automaticamente).
 */
test.describe('C-Vendas — smoke', () => {
  test('home carrega com slider e produtos', async ({ page }) => {
    await page.goto('/');
    await expect(page.getByRole('heading', { name: /C-Vendas/i }).first()).toBeVisible();
    // O catálogo do seed sempre renderiza ao menos um card de produto.
    await expect(page.locator('app-product-card').first()).toBeVisible();
  });

  test('busca por "gucci" leva à listagem filtrada', async ({ page }) => {
    // A busca do header só é visível em viewports lg+ (desktop): garante o
    // tamanho antes de interagir — o teste roda nos dois projects (chromium
    // e mobile-chrome) com viewport desktop.
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/');
    await page.getByRole('combobox', { name: /buscar produtos/i }).fill('gucci');
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/list-products\?q=gucci/);
  });

  test('detalhes do produto exibem preço e botão de adicionar', async ({ page }) => {
    await page.goto('/product-details/1');
    await expect(page.getByText(/R\$/).first()).toBeVisible();
    await expect(page.getByRole('button', { name: /adicionar ao carrinho/i })).toBeVisible();
  });
});
