import { inject } from '@angular/core';
import { ResolveFn, Routes } from '@angular/router';

import { authGuard } from './core/guards/auth.guard';
import { ProductService } from './core/services/product.service';
import { BLOG_POSTS } from './core/data/seed.data';

/**
 * Resolve o título da rota `/home/:slug` a partir do catálogo —
 * categoria comercial ou marca, o que fizer sentido para o slug.
 */
const categoryTitleResolver: ResolveFn<string> = (route) => {
  const slug = route.paramMap.get('categoria');
  if (!slug || slug === 'all') return 'Início';
  const products = inject(ProductService);
  const brand = products.brands().find((b) => b.slug === slug);
  if (brand) return brand.label;
  const category = products.categories().find((c) => c.slug === slug);
  if (category) return category.name;
  return 'Categoria';
};

/** Resolve o título da página de detalhes com o nome real do produto. */
const productTitleResolver: ResolveFn<string> = (route) => {
  const id = Number(route.paramMap.get('id'));
  const product = inject(ProductService).findById(id);
  return product ? product.title : 'Detalhes do Produto';
};

/** Resolve o título do post do blog a partir do slug da URL. */
const blogTitleResolver: ResolveFn<string> = (route) => {
  const slug = route.paramMap.get('slug');
  if (!slug) return 'Blog';
  const post = BLOG_POSTS.find((p) => p.slug === slug);
  return post ? post.title : 'Blog';
};

/**
 * Rotas da aplicação C-Vendas.
 *
 * Cada feature é carregada de forma LAZY (loadComponent) — só baixa o JS
 * daquela rota quando o usuário acessar, reduzindo o bundle inicial.
 *
 * Correção 2.2: os títulos das rotas NÃO incluem mais a marca "C-Vendas" —
 * a `PageTitleStrategy` do app.config.ts é a única responsável por compor
 * `<título da página> | C-Vendas`. Rotas dinâmicas usam `resolveTitle`.
 *
 * Mapeamento direto das rotas do projeto Laravel original:
 *   /                          → home.index  (slider + categorias + produtos)
 *   /home                      → home.home   (alias para a home completa)
 *   /home/:categoria           → home.home com filtro por categoria ou marca
 *   /blog e /blog/:id          → home.blog + leitura do post (antigo "Ler mais")
 *   /contatos                  → home.contatos
 *   /moda-do-momento           → home.modaDoMomento
 *   /login                     → home.login (login + signup lado a lado)
 *   /list-products             → home.listProducts
 *   /cart                      → home.cart
 *   /product-details/:id       → home.productDetails
 *   /favorites                 → home.favorites
 *   /payment                   → home.payment (protegido por auth)
 *   /account                   → AccountController@index (protegido por auth)
 */
export const routes: Routes = [
  {
    path: '',
    loadComponent: () =>
      import('./features/home/home.component').then((m) => m.HomeComponent),
    title: 'Início',
  },
  {
    path: 'home',
    loadComponent: () =>
      import('./features/home/home.component').then((m) => m.HomeComponent),
    title: 'Início',
  },
  {
    path: 'home/:categoria',
    loadComponent: () =>
      import('./features/home/home.component').then((m) => m.HomeComponent),
    title: categoryTitleResolver,
  },
  {
    path: 'rastreamento',
    loadComponent: () =>
      import('./features/tracking/tracking.component').then(
        (m) => m.TrackingComponent,
      ),
    title: 'Acompanhe seu pedido',
  },
  {
    path: 'rastreamento/:codigo',
    loadComponent: () =>
      import('./features/tracking/tracking.component').then(
        (m) => m.TrackingComponent,
      ),
    title: 'Acompanhe seu pedido',
  },
  {
    path: 'list-products',
    loadComponent: () =>
      import('./features/products/product-list.component').then(
        (m) => m.ProductListComponent,
      ),
    title: 'Todos os Produtos',
  },
  {
    path: 'product-details/:id',
    loadComponent: () =>
      import('./features/products/product-details.component').then(
        (m) => m.ProductDetailsComponent,
      ),
    title: productTitleResolver,
  },
  {
    path: 'cart',
    loadComponent: () =>
      import('./features/cart/cart.component').then((m) => m.CartComponent),
    title: 'Carrinho',
  },
  {
    path: 'favorites',
    loadComponent: () =>
      import('./features/cart/favorites.component').then(
        (m) => m.FavoritesComponent,
      ),
    title: 'Favoritos',
  },
  {
    path: 'payment',
    loadComponent: () =>
      import('./features/payment/payment.component').then(
        (m) => m.PaymentComponent,
      ),
    title: 'Pagamento',
    canActivate: [authGuard],
  },
  {
    path: 'login',
    loadComponent: () =>
      import('./features/auth/login.component').then((m) => m.LoginComponent),
    title: 'Login',
  },
  {
    path: 'account',
    loadComponent: () =>
      import('./features/account/account.component').then(
        (m) => m.AccountComponent,
      ),
    title: 'Minha Conta',
    canActivate: [authGuard],
  },
  {
    path: 'contatos',
    loadComponent: () =>
      import('./features/contact/contact.component').then(
        (m) => m.ContactComponent,
      ),
    title: 'Contatos',
  },
  {
    path: 'blog',
    loadComponent: () =>
      import('./features/blog/blog.component').then((m) => m.BlogComponent),
    title: 'Blog',
  },
  {
    path: 'blog/:slug',
    loadComponent: () =>
      import('./features/blog/blog-post.component').then(
        (m) => m.BlogPostComponent,
      ),
    title: blogTitleResolver,
  },
  {
    path: 'moda-do-momento',
    loadComponent: () =>
      import('./features/moda/moda-do-momento.component').then(
        (m) => m.ModaDoMomentoComponent,
      ),
    title: 'Moda do Momento',
  },
  // ---- Páginas institucionais do footer (componente reutilizável) ----
  // withComponentInputBinding liga `data.slug` ao input `slug` do componente.
  {
    path: 'sobre',
    loadComponent: () =>
      import('./features/info/info-page.component').then((m) => m.InfoPageComponent),
    title: 'Sobre a C-Vendas',
    data: { slug: 'sobre' },
  },
  {
    path: 'termos',
    loadComponent: () =>
      import('./features/info/info-page.component').then((m) => m.InfoPageComponent),
    title: 'Termos de Uso',
    data: { slug: 'termos' },
  },
  {
    path: 'privacidade',
    loadComponent: () =>
      import('./features/info/info-page.component').then((m) => m.InfoPageComponent),
    title: 'Política de Privacidade',
    data: { slug: 'privacidade' },
  },
  {
    path: 'reembolso',
    loadComponent: () =>
      import('./features/info/info-page.component').then((m) => m.InfoPageComponent),
    title: 'Política de Reembolso',
    data: { slug: 'reembolso' },
  },
  {
    path: 'faq',
    loadComponent: () =>
      import('./features/info/info-page.component').then((m) => m.InfoPageComponent),
    title: 'Perguntas Frequentes',
    data: { slug: 'faq' },
  },
  {
    path: 'ajuda',
    loadComponent: () =>
      import('./features/info/info-page.component').then((m) => m.InfoPageComponent),
    title: 'Central de Ajuda',
    data: { slug: 'ajuda' },
  },
  { path: '**', redirectTo: '' },
];
