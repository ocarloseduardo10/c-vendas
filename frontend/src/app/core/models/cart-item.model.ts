import { Product } from './product.model';

/**
 * Item de carrinho / favoritos.
 *
 * No projeto original, sessionStorage guardava apenas `{id}` e os detalhes
 * eram buscados via `GET /api/products/:id`. Aqui guardamos uma referência
 * ao produto já populado para evitar idas ao "backend" (mock) e exibirmos
 * tudo de forma reativa com Signals.
 *
 * Observação: `quantity` é SEMPRE um inteiro >= 1 (validado pelo CartService).
 * Use `priceInCents` do snapshot para cálculos; para uma loja real, reconfirme
 * preço e estoque no servidor antes de criar o pedido.
 */
export interface CartItem {
  /** ID do produto. */
  id: number;
  /** Snapshot do produto no momento em que foi adicionado. */
  product: Product;
  /** Quantidade selecionada pelo usuário (inteiro >= 1, default 1). */
  quantity: number;
}

