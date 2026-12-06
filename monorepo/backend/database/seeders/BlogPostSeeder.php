<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Blog inicial — os 6 posts do seed Angular + 2 posts novos com imagens do
 * Unsplash, publicados e visíveis na loja.
 */
class BlogPostSeeder extends Seeder
{
    public function run(): void
    {
        $posts = [
            [
                'slug' => 'tendencias-de-moda-para-o-verao-2026',
                'title' => 'Tendências de Moda para o Verão 2026',
                'excerpt' => 'Descubra as cores, cortes e estampas que vão dominar as vitrines nesta estação. Looks leves e cheios de personalidade.',
                'body' => [
                    'O verão 2026 chega com uma paleta vibrante: laranja queimado, verde limão e tons terrosos dividem o protagonismo nas passarelas. Os cortes são fluidos e confortáveis, com tecidos leves que valorizam o movimento do corpo.',
                    'As estampas florais ganham versões oversized e aparecem também em acessórios, como bolsas e lenços. Outra aposta forte é o retorno do alfaiataria casual: blazers estruturados combinados com peças despojadas criam um equilíbrio perfeito entre elegante e confortável.',
                    'Na C-Vendas você já encontra peças que seguem essas tendências. Explore nossa seleção de camisas leves e vestidos fluidos e monte um guarda-roupa pronto para a estação mais quente do ano.',
                ],
                'author' => 'Equipe C-Vendas',
                'date' => now()->subDays(11),
                'img' => 'images/blog1.jpg',
                'tag' => 'Tendências',
            ],
            [
                'slug' => 'como-combinar-pecas-neutras-com-acessorios-chamativos',
                'title' => 'Como combinar peças neutras com acessórios chamativos',
                'excerpt' => 'Looks minimalistas ganham vida com o acessório certo. Veja como equilibrar o básico e o ousado no mesmo visual.',
                'body' => [
                    'Peças neutras — branco, preto, cinza e bege — são a base de qualquer guarda-roupa versátil. O segredo para não cair na monotonia está nos acessórios: um colar statement, um cinto colorido ou um par de brincos grandes transformam completamente a produção.',
                    'A regra de ouro é escolher UM ponto de destaque por look. Se o acessório for grande e colorido, mantenha o restante discreto. Se a roupa tiver algum detalhe ousado, prefira acessórios minimalistas.',
                    'Experimente combinar nossa Camiseta Branca com um lenço estampado no pescoço ou na alça da bolsa. É uma mudança simples, barata e de impacto imediato.',
                ],
                'author' => 'Estilo C-Vendas',
                'date' => now()->subDays(16),
                'img' => 'images/blog2.jpg',
                'tag' => 'Estilo',
            ],
            [
                'slug' => '5-pecas-atemporais-que-toda-mulher-deveria-ter-no-guarda-roupa',
                'title' => '5 peças atemporais que toda mulher deveria ter no guarda-roupa',
                'excerpt' => 'Um clássico nunca sai de moda. Listamos as cinco peças curingas que duram décadas e sempre funcionam.',
                'body' => [
                    'Moda passageira existe aos montes, mas algumas peças sobrevivem a décadas sem perder a relevância. A camisa branca de corte reto é a primeira delas: funciona no trabalho, no jantar e até na praia por cima do biquíni.',
                    'O vestido preto básico, o terninho estruturado, a calça de alfaiataria e um bom par de tênis brancos completam a lista. Com essas cinco peças é possível montar looks para praticamente qualquer ocasião.',
                    'Investir em qualidade nessas peças é economizar no longo prazo: elas caem bem com tudo e dispensam trocas constantes. Confira as opções de camisas e vestidos no nosso catálogo.',
                ],
                'author' => 'Editorial C-Vendas',
                'date' => now()->subDays(23),
                'img' => 'images/blog3.jpg',
                'tag' => 'Capsule Wardrobe',
            ],
            [
                'slug' => 'guia-completo-como-escolher-a-calca-jeans-perfeita',
                'title' => 'Guia completo: como escolher a calça jeans perfeita',
                'excerpt' => 'Corte, caimento, lavagem e tipo de tecido. Tudo o que você precisa saber antes de comprar sua próxima jeans.',
                'body' => [
                    'A primeira regra para acertar na compra de um jeans é conhecer seu corpo e quais cortes valorizam sua silhueta. Modelos retos e bootcut equilibram quadris mais largos; skinny e slim alongam pernas mais curtas; a cintura alta é amiga de quem quer marcar a cintura.',
                    'Sobre a lavagem: tons escuros são mais formais e emagrecem; médios são versáteis; claros e desgastados têm cara casual e combinam com o verão. O tecido com elastano oferece conforto, mas perde o formato mais rápido — prefira pelo menos 98% algodão para peças de uso duradouro.',
                    'Antes de levar, sente-se, ande e agache na prova. Se a costura puxar ou o cós cortar, o caimento não é o certo. Um bom jeans deve acompanhar o corpo sem apertar.',
                ],
                'author' => 'Equipe C-Vendas',
                'date' => now()->subDays(30),
                'img' => 'images/blog4.jpg',
                'tag' => 'Guias',
            ],
            [
                'slug' => 'moda-sustentavel-marcas-que-respeitam-o-planeta',
                'title' => 'Moda sustentável: marcas que respeitam o planeta',
                'excerpt' => 'Conheça iniciativas de marcas que apostam em materiais reciclados, produções éticas e transparência total.',
                'body' => [
                    'A indústria da moda é uma das mais poluentes do mundo, mas um movimento crescente de marcas está mudando essa realidade. Algodão orgânico, fibras recicladas e tingimentos de baixo impacto já são realidade em várias coleções.',
                    'Além do material, a produção ética importa: empresas que garantem salários justos e condições seguras aos artesãos provam que moda e respeito podem andar juntos. Certificações como GOTS e Fair Trade ajudam a identificar quem leva o assunto a sério.',
                    'Do lado do consumidor, a maior contribuição é consumir menos e melhor: peças duráveis consertadas em vez de descartadas. Um guarda-roupa cápsula é o primeiro passo.',
                ],
                'author' => 'Sustentabilidade C-Vendas',
                'date' => now()->subDays(37),
                'img' => 'images/blog5.jpg',
                'tag' => 'Sustentável',
            ],
            [
                'slug' => 'look-do-dia-do-trabalho-ao-happy-hour-sem-trocar-de-roupa',
                'title' => 'Look do dia: do trabalho ao happy hour sem trocar de roupa',
                'excerpt' => 'Aprenda a montar um look versátil que funciona tanto no escritório quanto em um encontro descontraído.',
                'body' => [
                    'A peça-chave dessa transição é a terceira peça: um blazer bem cortado dá seriedade no escritório e, ao ser trocado por uma jaqueta de couro (ou simplesmente removido), muda completamente a vibe do look para a noite.',
                    'Outra estratégia é trabalhar com acessórios intercambiáveis: scarpin durante o expediente, tênis branco ou ankle boot no after work. Um batom mais marcante e brincos maiores finalizam a transformação em segundos.',
                    'Vestidos de corte reto em tecidos estruturados são ótimos candidatos — como o nosso Vestido Preto. Na meia-estação, complemente com uma alfaiataria leve e pronto: um só look, dois momentos.',
                ],
                'author' => 'Look C-Vendas',
                'date' => now()->subDays(44),
                'img' => 'images/blog6.jpg',
                'tag' => 'Look do Dia',
            ],

            // ---- Posts novos (imagens do Unsplash) ----
            [
                'slug' => 'guia-de-estilo-como-usar-alfaiataria-no-inverno',
                'title' => 'Guia de estilo: como usar alfaiataria no inverno',
                'excerpt' => 'Do escritório ao fim de semana: como compor looks de alfaiataria com camadas, tecidos e cores de inverno.',
                'body' => [
                    'A alfaiataria deixou de ser exclusividade do escritório. O truque do inverno é trabalhar em camadas: um suéter de gola alta sob o blazer cria profundidade visual e mantém o conforto nas temperaturas baixas.',
                    'Sobre tecidos, aposte em lã fria, tweed e veludo cotelê — eles absorvem melhor a luz e dão aquela aparência sofisticada da estação. Nos pés, botinas de cano curto ou sapatênis escuros completam a silhueta alongada.',
                    'A paleta de inverno pede tons terrosos, grafite e um toque de cor queimada — muito parecida com a identidade da C-Vendas. Um cachecol laranja-queimado sobre um look cinza resolve o visual inteiro.',
                ],
                'author' => 'Editorial C-Vendas',
                'date' => now()->subDays(5),
                'img' => 'images/blog5.jpg',
                'tag' => 'Estilo',
            ],
            [
                'slug' => 'checklist-de-compras-como-montar-um-guarda-roupa-capsula',
                'title' => 'Checklist de compras: como montar um guarda-roupa cápsula',
                'excerpt' => 'Menos peças, mais combinações. O passo a passo para montar um closet funcional com 25 itens.',
                'body' => [
                    'Guarda-roupa cápsula é uma seleção enxuta de peças que combinam entre si — o objetivo é reduzir o número de itens e multiplicar o número de looks. Comece pelo closet real: separe o que você usa de verdade do que só ocupa espaço.',
                    'A proporção clássica é 3 peças de base (neutras) para cada peça de destaque. Camisas brancas e pretas, uma calça de alfaiataria escura, um jeans reto e um vestido preto formam o núcleo — as estampas e cores entram como tempero.',
                    'Antes de comprar qualquer peça nova, faça o teste das três combinações: se você não consegue montar pelo menos três looks diferentes com ela dentro do seu closet atual, deixe na loja.',
                ],
                'author' => 'Equipe C-Vendas',
                'date' => now()->subDays(2),
                'img' => 'images/blog6.jpg',
                'tag' => 'Capsule Wardrobe',
            ],
        ];

        foreach ($posts as $post) {
            BlogPost::updateOrCreate(
                ['slug' => $post['slug']],
                [
                    'title' => $post['title'],
                    'excerpt' => $post['excerpt'],
                    'body' => $post['body'],
                    'author_name' => $post['author'],
                    'image_path' => $post['img'],
                    'tag' => $post['tag'],
                    'is_published' => true,
                    'published_at' => $post['date'],
                    'seo_title' => $post['title'].' | C-Vendas',
                    'seo_description' => Str::limit((string) $post['excerpt'], 155),
                ],
            );
        }

        // Um rascunho para demonstrar o controle de publicação
        // (não aparece na loja enquanto não for publicado).
        BlogPost::updateOrCreate(
            ['slug' => 'rascunho-behind-the-scenes-da-nova-colecao'],
            [
                'title' => 'Bastidores: a nova coleção C-Vendas está chegando',
                'excerpt' => 'Um raio-x da produção da próxima coleção — rascunho visível apenas no painel.',
                'body' => [
                    'Estamos finalizando a próxima coleção. Este post está em RASCUNHO: aparece no painel administrativo, mas NÃO na loja Angular até ser publicado.',
                ],
                'author_name' => 'Equipe C-Vendas',
                'image_path' => 'images/gallery4.jpg',
                'tag' => 'Bastidores',
                'is_published' => false,
                'published_at' => null,
            ],
        );

        $this->command?->info('Blog: '.count($posts).' posts publicados + 1 rascunho (não visível na loja).');
    }
}
