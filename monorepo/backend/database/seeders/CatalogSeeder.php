<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Catálogo renovado — fotos reais em alta resolução (Unsplash/Pixabay,
 * processadas 800×1000), nomes coerentes com cada imagem e preços
 * realistas para o mercado brasileiro. Paridade total com o seed da loja
 * Angular (seed.data.ts).
 */
class CatalogSeeder extends Seeder
{
    /** Selo 'sale' + preço promocional coerente (−15% do cheio). */
    private const SALE_DISCOUNT = 0.15;

    public function run(): void
    {
        // ------------------------------------------------------------------
        // Categorias (mesmas do seed Angular).
        // ------------------------------------------------------------------
        $categories = [
            ['id' => 1, 'slug' => 'camisas', 'name' => 'Camisas'],
            ['id' => 2, 'slug' => 'polos', 'name' => 'Camisas Polo'],
            ['id' => 3, 'slug' => 'camisetas', 'name' => 'Camisetas'],
            ['id' => 4, 'slug' => 'vestidos', 'name' => 'Vestidos'],
            ['id' => 5, 'slug' => 'ternos', 'name' => 'Ternos'],
            ['id' => 6, 'slug' => 'calcados', 'name' => 'Calçados'],
        ];

        foreach ($categories as $i => $cat) {
            Category::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'id' => $cat['id'],
                    'name' => $cat['name'],
                    'description' => "Coleção de {$cat['name']} da C-Vendas.",
                    'sort_order' => $i,
                    'is_active' => true,
                ],
            );
        }

        // ------------------------------------------------------------------
        // Marcas (mesmas do seed Angular, com rótulos corretos).
        // ------------------------------------------------------------------
        $brands = [
            'valentino' => 'Valentino',
            'polo' => 'Polo',
            'gucci' => 'Gucci',
            'dolce-e-cabbana' => 'Dolce e Cabbana',
            'armani' => 'Armani',
            'ralph-lauren' => 'Ralph Lauren',
            'calvin-klein' => 'Calvin Klein',
            'orient' => 'Orient',
            'nike' => 'Nike',
            'adidas' => 'Adidas',
            'puma' => 'Puma',
        ];

        foreach ($brands as $slug => $name) {
            Brand::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'is_active' => true],
            );
        }

        // ------------------------------------------------------------------
        // Produtos — 12 itens com fotos reais 800×1000 e preços BRL.
        // ------------------------------------------------------------------
        $products = [
            ['id' => 1, 'cat' => 'camisas', 'img' => 'images/product1.jpg', 'price' => 18990, 'title' => 'Camisa Social Azul Claro Slim Fit', 'desc' => 'Camisa social em tom azul claro com corte slim fit. Tecido leve com toque acetinado, colarinho estruturado e botões discretos — do escritório ao jantar.', 'brand' => 'valentino', 'state' => 'new', 'stock' => 12],
            ['id' => 2, 'cat' => 'polos', 'img' => 'images/product2.jpg', 'price' => 12990, 'title' => 'Camisa Polo Branca Piquet Classic', 'desc' => 'Polo branca em piquet de algodão, caimento reto e gola reforçada. Peça atemporal que combina com jeans, alfaiataria leve e fim de semana.', 'brand' => 'polo', 'state' => 'sale', 'stock' => 8],
            ['id' => 3, 'cat' => 'vestidos', 'img' => 'images/product3.jpg', 'price' => 24990, 'title' => 'Vestido Preto Midi Elegance', 'desc' => 'O clássico little black dress em versão midi: tecido com elasticidade, cintura marcada e caimento fluido. Perfeito para casamentos, jantares e eventos.', 'brand' => 'gucci', 'state' => 'sale', 'stock' => 5],
            ['id' => 4, 'cat' => 'vestidos', 'img' => 'images/product4.jpg', 'price' => 21990, 'title' => 'Vestido Midi Floral Rosé', 'desc' => 'Vestido midi com estampa floral em tons rosé sobre fundo claro. Manga curta, decote suave e barra fluida — leveza para os dias de sol.', 'brand' => 'dolce-e-cabbana', 'state' => '', 'stock' => 4],
            ['id' => 5, 'cat' => 'camisetas', 'img' => 'images/product5.jpg', 'price' => 7990, 'title' => 'Camiseta Branca Essencial 100% Algodão', 'desc' => 'A camiseta branca perfeita: 100% algodão penteado, gola reforçada que não deforma e corte reto. Base de guarda-roupa, do básico ao look elaborado.', 'brand' => 'gucci', 'state' => '', 'stock' => 20],
            ['id' => 6, 'cat' => 'ternos', 'img' => 'images/product6.jpg', 'price' => 89990, 'title' => 'Terno Slim Fit Bege Alfaiataria', 'desc' => 'Terno slim fit em bege, paletó de caimento ajustado com forro respirável e calça de vinco marcado. Elegância contemporânea para cerimônias e negócios.', 'brand' => 'armani', 'state' => 'new', 'stock' => 3],
            ['id' => 7, 'cat' => 'polos', 'img' => 'images/product7.jpg', 'price' => 13990, 'title' => 'Camisa Listrada Azul Marítimo Feminina', 'desc' => 'Camisa com listras em azul marítimo, modelagem fluida e botões de madrepérola. Um clássico francês revisitado para o dia a dia elegante.', 'brand' => 'ralph-lauren', 'state' => '', 'stock' => 10],
            ['id' => 8, 'cat' => 'camisas', 'img' => 'images/product8.jpg', 'price' => 15990, 'title' => 'Blusa Bordeaux Seda Toque', 'desc' => 'Blusa em tom bordô com toque de seda, mangas longas e punhos discretos. Cor profunda que eleva qualquer produção de outono/inverno.', 'brand' => 'calvin-klein', 'state' => 'sale', 'stock' => 7],
            ['id' => 9, 'cat' => 'camisas', 'img' => 'images/product9.jpg', 'price' => 27990, 'title' => 'Trench Coat Bege Clássico', 'desc' => 'O trench coat atemporal em bege: cinto na cintura, ombreiras suaves e tecido de caimento estruturado. Investimento para estações inteiras.', 'brand' => 'orient', 'state' => 'new', 'stock' => 0],
            ['id' => 10, 'cat' => 'camisetas', 'img' => 'images/product10.jpg', 'price' => 16990, 'title' => 'Jaqueta Esportiva Reflective Run', 'desc' => 'Jaqueta de performance com detalhes refletivos, tecido leve respirável e corte ergonômico. Feita para treinos ao ar livre e dias dinâmicos.', 'brand' => 'nike', 'state' => '', 'stock' => 15],
            ['id' => 11, 'cat' => 'camisetas', 'img' => 'images/product11.jpg', 'price' => 19990, 'title' => 'Jaqueta Couro Sintético Urban Black', 'desc' => 'Jaqueta preta estilo motoqueiro em couro sintético premium, zíperes metálicos e forro acetinado. O toque rocker que faltava no seu look.', 'brand' => 'adidas', 'state' => 'sale', 'stock' => 11],
            ['id' => 12, 'cat' => 'calcados', 'img' => 'images/product12.jpg', 'price' => 29990, 'title' => 'Tênis Casual Monochrome Black', 'desc' => 'Tênis preto e branco com solado de alta durabilidade e cabedal respirável. Design minimalista que acompanha do jeans ao alfaiataria casual.', 'brand' => 'puma', 'state' => '', 'stock' => 6],
        ];

        foreach ($products as $p) {
            // Preço promocional com terminação ,90 (padrão de varejo BR).
            $salePrice = $p['state'] === 'sale'
                ? (int) (floor($p['price'] * (1 - self::SALE_DISCOUNT) / 100) * 100 + 90)
                : null;

            $product = Product::updateOrCreate(
                ['id' => $p['id']],
                [
                    'category_id' => Category::where('slug', $p['cat'])->value('id'),
                    'brand_id' => Brand::where('slug', $p['brand'])->value('id'),
                    'sku' => sprintf('CV-%04d', $p['id']),
                    'slug' => Str::slug($p['title']).'-'.$p['id'],
                    'title' => $p['title'],
                    'description' => $p['desc'],
                    'detailed_description' => $p['desc'].' Peça original com garantia da C-Vendas. Consulte a tabela de medidas na página do produto.',
                    'price_cents' => $p['price'],
                    'sale_price_cents' => $salePrice,
                    'image_path' => $p['img'],
                    'state' => $p['state'],
                    'stock' => $p['stock'],
                    'min_stock' => 5,
                    'is_active' => true,
                    // Itens Recomendados da home: mesmos IDs do seed Angular (7, 8, 10).
                    'is_recommended' => in_array($p['id'], [7, 8, 10], true),
                    'seo_title' => $p['title'].' | C-Vendas',
                    'seo_description' => Str::limit($p['desc'], 155),
                    'seo_keywords' => Str::slug($p['title'], ', '),
                    'published_at' => now()->subDays(15),
                ],
            );

            // Variações de tamanho para alguns produtos (demonstração do controle).
            if (in_array($p['id'], [1, 5, 10], true)) {
                $this->seedVariants($product, $p['stock']);
            }

            // Galeria para dois produtos (usa imagens do bundle).
            if (in_array($p['id'], [3, 4], true)) {
                $this->seedGallery($product);
            }
        }

        $this->command?->info('Catálogo: 6 categorias, 11 marcas, 12 produtos.');
    }

    private function seedVariants(Product $product, int $totalStock): void
    {
        $variants = [
            ['name' => 'Tamanho P', 'share' => 0.2],
            ['name' => 'Tamanho M', 'share' => 0.5],
            ['name' => 'Tamanho G', 'share' => 0.3],
        ];

        foreach ($variants as $i => $variant) {
            ProductVariant::updateOrCreate(
                ['product_id' => $product->id, 'name' => $variant['name']],
                [
                    'sku' => $product->sku.'-'.['P', 'M', 'G'][$i],
                    'stock' => (int) round($totalStock * $variant['share']),
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedGallery(Product $product): void
    {
        $images = ['images/gallery1.jpg', 'images/gallery2.jpg', 'images/gallery3.jpg'];

        foreach ($images as $i => $path) {
            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'path' => $path],
                ['alt' => $product->title.' — imagem '.($i + 1), 'sort_order' => $i],
            );
        }
    }
}
