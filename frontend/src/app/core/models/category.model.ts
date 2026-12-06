/**
 * Categoria comercial do catálogo (ex.: Camisas, Calçados, Vestidos).
 *
 * Modelo INDEPENDENTE de marca: antes deste modelo, o seed usava o mesmo
 * valor para `categoria` e `brand` (ex.: `gucci`), o que impedia distinguir
 * "o que o produto é" (categoria) de "quem fabrica" (marca) e fazia as
 * recomendações de produtos relacionados serem, na prática, por marca.
 */
export interface Category {
  /** Identificador único da categoria. */
  id: number;
  /** Slug usado em rotas como `/home/:slug` (ex.: `camisas`). */
  slug: string;
  /** Nome exibido para o cliente (ex.: `Camisas`). */
  name: string;
  /** Quantidade de produtos da categoria (calculada pelo ProductService). */
  count?: number;
}

/** Marca com contagem de produtos, exibida na sidebar de marcas. */
export interface Brand {
  slug: string;
  label: string;
  /** Quantidade de produtos dessa marca. */
  count: number;
}
