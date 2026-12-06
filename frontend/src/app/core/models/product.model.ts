/**
 * Modelo de Produto.
 *
 * Reproduz a tabela `products` do projeto original e-vendas (Laravel),
 * mantendo os mesmos campos do seed. Os preços agora são armazenados em
 * CENTAVOS (inteiro) para evitar problemas de precisão de ponto flutuante
 * e simplificar cálculos. O campo legado `price` (string) ainda existe para
 * compatibilidade visual com o e-vendas original, mas deve ser substituído
 * por `priceInCents` + `ProductService.formatBRL()` em código novo.
 */
export interface Product {
  /** ID único do produto (corresponde ao `id` auto-incremento do Laravel). */
  id: number;
  /**
   * Slug da CATEGORIA comercial do produto (ex.: `camisas`, `vestidos`).
   * Corresponde ao `slug` de uma `Category` do seed — é diferente de `brand`.
   * Usado em rotas como `/home/:categoria`.
   */
  categorySlug: string;
  /** Caminho relativo da imagem (ex.: `images/product1.jpg`). */
  img: string;
  /**
   * Preço em CENTAVOS (inteiro). Ex.: `8990` = R$ 89,90.
   * Este é o campo canônico para cálculos.
   */
  priceInCents: number;
  /**
   * Preço legado em string livre (ex.: `89,90`, `60`).
   * @deprecated Use `priceInCents` + `ProductService.formatBRL()`.
   * Mantido apenas para exibição literal do seed original.
   */
  price: string;
  /** Título curto exibido no card e na página de detalhes. */
  title: string;
  /** Descrição longa exibida na página de detalhes. */
  description: string;
  /**
   * Slug da MARCA do produto (ex.: `gucci`, `nike`).
   * Filtro independente da categoria — uma marca pode ter produtos em
   * várias categorias e uma categoria pode ter produtos de várias marcas.
   */
  brand: string;
  /** Estado do produto: `new`, `sale` ou string vazia. */
  state: '' | 'new' | 'sale';
  /**
   * Preço CHEIO em centavos quando o produto está em oferta (`state === 'sale'`).
   * Exibe o valor riscado no card ao lado do preço promocional.
   */
  listPriceInCents?: number;
  /**
   * Estoque disponível (simulação local). `0` = esgotado.
   * O carrinho respeita esse limite ao adicionar/incrementar itens.
   */
  stock: number;
}
