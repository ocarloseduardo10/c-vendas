/**
 * Pedido de demonstração — criado localmente pelo checkout.
 *
 * IMPORTANTE: o pedido é persistido apenas no `localStorage` do navegador
 * como parte do modo demonstração da loja. O número gerado (`DEMO-XXXXXX`)
 * não corresponde a nenhuma transação financeira real.
 */
export interface OrderItem {
  /** Snapshot do produto no momento do pedido. */
  id: number;
  title: string;
  img: string;
  priceInCents: number;
  quantity: number;
}

export interface Order {
  /** Número local de demonstração (ex.: `DEMO-123456`). */
  number: string;
  /** Data de criação em ISO 8601. */
  createdAt: string;
  /** Itens (snapshot) do pedido. */
  items: OrderItem[];
  /** Total em centavos já com desconto aplicado. */
  totalCents: number;
  /** Forma de pagamento escolhida. */
  paymentMethod: 'cartao' | 'boleto' | 'pix';
  /**
   * ID do usuário autenticado no momento do pedido (null = convidado).
   *
   * Correção 2.2: o histórico deixou de ser compartilhado entre contas no
   * mesmo navegador — "Minha Conta" lista apenas os pedidos cujo `userId`
   * coincide com o usuário autenticado. O tipo é `number` (não `string`)
   * para casar com `User.id` usado pelo `AuthService`.
   */
  userId: number | null;
  /** Nome do usuário autenticado no momento do pedido. */
  userName: string;
}
