import { Product, Category, Brand } from '../models';

/**
 * Helper para declarar preço em centavos de forma legível.
 * Ex.: `cents(89.90)` => `8990`.
 */
const cents = (reais: number): number => Math.round(reais * 100);

/**
 * CATEGORIAS comerciais — modelo independente com identificador, nome e slug.
 */
export const SEED_CATEGORIES: Category[] = [
  { id: 1, slug: 'camisas', name: 'Camisas' },
  { id: 2, slug: 'polos', name: 'Camisas Polo' },
  { id: 3, slug: 'camisetas', name: 'Camisetas' },
  { id: 4, slug: 'vestidos', name: 'Vestidos' },
  { id: 5, slug: 'ternos', name: 'Ternos' },
  { id: 6, slug: 'calcados', name: 'Calçados' },
];

/**
 * Seed de produtos — catálogo renovado com fotos reais de alta resolução
 * (Unsplash/Pixabay, processadas em 800×1000) e nomes coerentes com cada
 * imagem. Preços realistas para o mercado brasileiro de moda.
 */
export const SEED_PRODUCTS: Product[] = [
  {
    id: 1,
    categorySlug: 'camisas',
    img: 'images/product1.jpg',
    priceInCents: cents(189.9),
    price: '189,90',
    title: 'Camisa Social Azul Claro Slim Fit',
    description:
      'Camisa social em tom azul claro com corte slim fit. Tecido leve com toque acetinado, colarinho estruturado e botões discretos — do escritório ao jantar.',
    brand: 'valentino',
    state: 'new',
    stock: 12,
  },
  {
    id: 2,
    categorySlug: 'polos',
    img: 'images/product2.jpg',
    priceInCents: cents(110.9),
    listPriceInCents: cents(129.9),
    price: '110,90',
    title: 'Camisa Polo Branca Piquet Classic',
    description:
      'Polo branca em piquet de algodão, caimento reto e gola reforçada. Peça atemporal que combina com jeans, alfaiataria leve e fim de semana.',
    brand: 'polo',
    state: 'sale',
    stock: 8,
  },
  {
    id: 3,
    categorySlug: 'vestidos',
    img: 'images/product3.jpg',
    priceInCents: cents(212.9),
    listPriceInCents: cents(249.9),
    price: '212,90',
    title: 'Vestido Preto Midi Elegance',
    description:
      'O clássico little black dress em versão midi: tecido com elasticidade, cintura marcada e caimento fluido. Perfeito para casamentos, jantares e eventos.',
    brand: 'gucci',
    state: 'sale',
    stock: 5,
  },
  {
    id: 4,
    categorySlug: 'vestidos',
    img: 'images/product4.jpg',
    priceInCents: cents(219.9),
    price: '219,90',
    title: 'Vestido Midi Floral Rosé',
    description:
      'Vestido midi com estampa floral em tons rosé sobre fundo claro. Manga curta, decote suave e barra fluida — leveza para os dias de sol.',
    brand: 'dolce-e-cabbana',
    state: '',
    stock: 4,
  },
  {
    id: 5,
    categorySlug: 'camisetas',
    img: 'images/product5.jpg',
    priceInCents: cents(79.9),
    price: '79,90',
    title: 'Camiseta Branca Essencial 100% Algodão',
    description:
      'A camiseta branca perfeita: 100% algodão penteado, gola reforçada que não deforma e corte reto. Base de guarda-roupa, do básico ao look elaborado.',
    brand: 'gucci',
    state: '',
    stock: 20,
  },
  {
    id: 6,
    categorySlug: 'ternos',
    img: 'images/product6.jpg',
    priceInCents: cents(899.9),
    price: '899,90',
    title: 'Terno Slim Fit Bege Alfaiataria',
    description:
      'Terno slim fit em bege, paletó de caimento ajustado com forro respirável e calça de vinco marcado. Elegância contemporânea para cerimônias e negócios.',
    brand: 'armani',
    state: 'new',
    stock: 3,
  },
  {
    id: 7,
    categorySlug: 'polos',
    img: 'images/product7.jpg',
    priceInCents: cents(139.9),
    price: '139,90',
    title: 'Camisa Listrada Azul Marítimo Feminina',
    description:
      'Camisa com listras em azul marítimo, modelagem fluida e botões de madrepérola. Um clássico francês revisitado para o dia a dia elegante.',
    brand: 'ralph-lauren',
    state: '',
    stock: 10,
  },
  {
    id: 8,
    categorySlug: 'camisas',
    img: 'images/product8.jpg',
    priceInCents: cents(135.9),
    listPriceInCents: cents(159.9),
    price: '135,90',
    title: 'Blusa Bordeaux Seda Toque',
    description:
      'Blusa em tom bordô com toque de seda, mangas longas e punhos discretos. Cor profunda que eleva qualquer produção de outono/inverno.',
    brand: 'calvin-klein',
    state: 'sale',
    stock: 7,
  },
  {
    id: 9,
    categorySlug: 'camisas',
    img: 'images/product9.jpg',
    priceInCents: cents(279.9),
    price: '279,90',
    title: 'Trench Coat Bege Clássico',
    description:
      'O trench coat atemporal em bege: cinto na cintura, ombreiras suaves e tecido de caimento estruturado. Investimento para estações inteiras.',
    brand: 'orient',
    state: 'new',
    stock: 0,
  },
  {
    id: 10,
    categorySlug: 'camisetas',
    img: 'images/product10.jpg',
    priceInCents: cents(169.9),
    price: '169,90',
    title: 'Jaqueta Esportiva Reflective Run',
    description:
      'Jaqueta de performance com detalhes refletivos, tecido leve respirável e corte ergonômico. Feita para treinos ao ar livre e dias dinâmicos.',
    brand: 'nike',
    state: '',
    stock: 15,
  },
  {
    id: 11,
    categorySlug: 'camisetas',
    img: 'images/product11.jpg',
    priceInCents: cents(169.9),
    listPriceInCents: cents(199.9),
    price: '169,90',
    title: 'Jaqueta Couro Sintético Urban Black',
    description:
      'Jaqueta preta estilo motoqueiro em couro sintético premium, zíperes metálicos e forro acetinado. O toque rocker que faltava no seu look.',
    brand: 'adidas',
    state: 'sale',
    stock: 11,
  },
  {
    id: 12,
    categorySlug: 'calcados',
    img: 'images/product12.jpg',
    priceInCents: cents(299.9),
    price: '299,90',
    title: 'Tênis Casual Monochrome Black',
    description:
      'Tênis preto e branco com solado de alta durabilidade e cabedal respirável. Design minimalista que acompanha do jeans ao alfaiataria casual.',
    brand: 'puma',
    state: '',
    stock: 6,
  },
];

/**
 * Itens recomendados do carousel — referenciam IDs reais do catálogo.
 */
export const RECOMMENDED_IDS: number[] = [7, 8, 10];

/**
 * Marcas exibidas na sidebar de marcas.
 */
export const SEED_BRANDS: Brand[] = [
  { slug: 'armani', label: 'Armani', count: 0 },
  { slug: 'dolce-e-cabbana', label: 'Dolce e Cabbana', count: 0 },
  { slug: 'orient', label: 'Orient', count: 0 },
  { slug: 'ralph-lauren', label: 'Ralph Lauren', count: 0 },
  { slug: 'calvin-klein', label: 'Calvin Klein', count: 0 },
  { slug: 'gucci', label: 'Gucci', count: 0 },
  { slug: 'valentino', label: 'Valentino', count: 0 },
];

/**
 * Posts do blog — conteúdo completo (`body`) usado pela página do post.
 */
export interface BlogPost {
  id: number;
  slug: string;
  title: string;
  excerpt: string;
  body: string[];
  author: string;
  date: string;
  img: string;
  tag: string;
  createdAt?: string;
}

export const BLOG_POSTS: BlogPost[] = [
  {
    id: 1,
    slug: 'tendencias-de-moda-para-o-verao-2026',
    title: 'Tendências de Moda para o Verão 2026',
    excerpt:
      'Descubra as cores, cortes e estampas que vão dominar as vitrines nesta estação. Looks leves e cheios de personalidade.',
    body: [
      'O verão 2026 chega com uma paleta vibrante: laranja queimado, verde limão e tons terrosos dividem o protagonismo nas passarelas. Os cortes são fluidos e confortáveis, com tecidos leves que valorizam o movimento do corpo.',
      'As estampas florais ganham versões oversized e aparecem também em acessórios, como bolsas e lenços. Outra aposta forte é o retorno da alfaiataria casual: blazers estruturados combinados com peças despojadas criam um equilíbrio perfeito entre elegante e confortável.',
      'Na C-Vendas você já encontra peças que seguem essas tendências. Explore nossa seleção de camisas leves e vestidos fluidos e monte um guarda-roupa pronto para a estação mais quente do ano.',
    ],
    author: 'Equipe C-Vendas',
    date: '20 Nov 2026',
    img: 'images/blog1.jpg',
    tag: 'Tendências',
  },
  {
    id: 2,
    slug: 'como-combinar-pecas-neutras-com-acessorios-chamativos',
    title: 'Como combinar peças neutras com acessórios chamativos',
    excerpt:
      'Looks minimalistas ganham vida com o acessório certo. Veja como equilibrar o básico e o ousado no mesmo visual.',
    body: [
      'Peças neutras — branco, preto, cinza e bege — são a base de qualquer guarda-roupa versátil. O segredo para não cair na monotonia está nos acessórios: um colar statement, um cinto colorido ou um par de brincos grandes transformam completamente a produção.',
      'A regra de ouro é escolher UM ponto de destaque por look. Se o acessório for grande e colorido, mantenha o restante discreto. Se a roupa tiver algum detalhe ousado, prefira acessórios minimalistas.',
      'Experimente combinar nossa Camiseta Branca Essencial com um lenço estampado no pescoço ou na alça da bolsa. É uma mudança simples, barata e de impacto imediato.',
    ],
    author: 'Estilo C-Vendas',
    date: '15 Nov 2026',
    img: 'images/blog2.jpg',
    tag: 'Estilo',
  },
  {
    id: 3,
    slug: '5-pecas-atemporais-que-toda-mulher-deveria-ter-no-guarda-roupa',
    title: '5 peças atemporais que toda mulher deveria ter no guarda-roupa',
    excerpt:
      'Um clássico nunca sai de moda. Listamos as cinco peças curingas que duram décadas e sempre funcionam.',
    body: [
      'Moda passageira existe aos montes, mas algumas peças sobrevivem a décadas sem perder a relevância. A camisa branca de corte reto é a primeira delas: funciona no trabalho, no jantar e até na praia por cima do biquíni.',
      'O vestido preto básico, o terninho estruturado, a calça de alfaiataria e um bom par de tênis brancos completam a lista. Com essas cinco peças é possível montar looks para praticamente qualquer ocasião.',
      'Investir em qualidade nessas peças é economizar no longo prazo: elas caem bem com tudo e dispensam trocas constantes. Confira as opções de camisas e vestidos no nosso catálogo.',
    ],
    author: 'Editorial C-Vendas',
    date: '08 Nov 2026',
    img: 'images/blog3.jpg',
    tag: 'Capsule Wardrobe',
  },
  {
    id: 4,
    slug: 'guia-completo-como-escolher-a-calca-jeans-perfeita',
    title: 'Guia completo: como escolher a calça jeans perfeita',
    excerpt:
      'Corte, caimento, lavagem e tipo de tecido. Tudo o que você precisa saber antes de comprar sua próxima jeans.',
    body: [
      'A primeira regra para acertar na compra de um jeans é conhecer seu corpo e quais cortes valorizam sua silhueta. Modelos retos e bootcut equilibram quadris mais largos; skinny e slim alongam pernas mais curtas; a cintura alta é amiga de quem quer marcar a cintura.',
      'Sobre a lavagem: tons escuros são mais formais e emagrecem; médios são versáteis; claros e desgastados têm cara casual e combinam com o verão. O tecido com elastano oferece conforto, mas perde o formato mais rápido — prefira pelo menos 98% algodão para peças de uso duradouro.',
      'Antes de levar, sente-se, ande e agache na prova. Se a costura puxar ou o cós cortar, o caimento não é o certo. Um bom jeans deve acompanhar o corpo sem apertar.',
    ],
    author: 'Equipe C-Vendas',
    date: '01 Nov 2026',
    img: 'images/blog4.jpg',
    tag: 'Guias',
  },
  {
    id: 5,
    slug: 'moda-sustentavel-marcas-que-respeitam-o-planeta',
    title: 'Moda sustentável: marcas que respeitam o planeta',
    excerpt:
      'Conheça iniciativas de marcas que apostam em materiais reciclados, produções éticas e transparência total.',
    body: [
      'A indústria da moda é uma das mais poluentes do mundo, mas um movimento crescente de marcas está mudando essa realidade. Algodão orgânico, fibras recicladas e tingimentos de baixo impacto já são realidade em várias coleções.',
      'Além do material, a produção ética importa: empresas que garantem salários justos e condições seguras aos artesãos provam que moda e respeito podem andar juntos. Certificações como GOTS e Fair Trade ajudam a identificar quem leva o assunto a sério.',
      'Do lado do consumidor, a maior contribuição é consumir menos e melhor: peças duráveis consertadas em vez de descartadas. Um guarda-roupa cápsula é o primeiro passo.',
    ],
    author: 'Sustentabilidade C-Vendas',
    date: '25 Out 2026',
    img: 'images/blog5.jpg',
    tag: 'Sustentável',
  },
  {
    id: 6,
    slug: 'look-do-dia-do-trabalho-ao-happy-hour-sem-trocar-de-roupa',
    title: 'Look do dia: do trabalho ao happy hour sem trocar de roupa',
    excerpt:
      'Aprenda a montar um look versátil que funciona tanto no escritório quanto em um encontro descontraído.',
    body: [
      'A peça-chave dessa transição é a terceira peça: um blazer bem cortado dá seriedade no escritório e, ao ser trocado por uma jaqueta de couro (ou simplesmente removido), muda completamente a vibe do look para a noite.',
      'Outra estratégia é trabalhar com acessórios intercambiáveis: scarpin durante o expediente, tênis branco ou ankle boot no after work. Um batom mais marcante e brincos maiores finalizam a transformação em segundos.',
      'Vestidos de corte reto em tecidos estruturados são ótimos candidatos — como o nosso Vestido Preto Midi Elegance. Na meia-estação, complemente com uma alfaiataria leve e pronto: um só look, dois momentos.',
    ],
    author: 'Look C-Vendas',
    date: '18 Out 2026',
    img: 'images/blog6.jpg',
    tag: 'Look do Dia',
  },
];

/**
 * Conta de demonstração da loja (modo offline, sem backend).
 *
 * Nenhuma senha fica gravada no código-fonte: no modo offline a conta demo
 * aceita qualquer senha de 6+ caracteres — apenas simulação local. A
 * autenticação real acontece no backend (Laravel Sanctum).
 */
export const SEED_USERS = [
  {
    id: 1,
    name: 'Cliente Demo',
    email: 'demo@cvendas.local',
  },
];
