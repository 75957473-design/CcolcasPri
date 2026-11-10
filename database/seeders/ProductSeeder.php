<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $productos = [
            // ============================================
            // CATEGORÍA: Productos para la casa
            // ============================================
            [
                'nombre' => 'Desinfectante Multiusos CClas 1L',
                'descripcion' => 'Desinfectante de amplio espectro para todas las superficies del hogar. Elimina 99.9% de bacterias y virus. Aroma fresco a limón.',
                'precio' => 25.00,
                'precio_oferta' => 19.90,
                'categoria' => 'Productos para la casa',
                'imagen' => 'desinfectante_multiusos.png',
                'stock' => 50,
                'destacado' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Limpiavidrios Cristal Brillante 750ml',
                'descripcion' => 'Limpiavidrios de secado rápido sin dejar rayas. Fórmula anti-vaho para espejos y ventanas. Apto para cristales templados.',
                'precio' => 18.50,
                'precio_oferta' => null,
                'categoria' => 'Productos para la casa',
                'imagen' => 'limpiavidrios.png',
                'stock' => 40,
                'destacado' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Desengrasante Cocina y Hogar 1L',
                'descripcion' => 'Potente desengrasante para campanas, hornos, azulejos y superficies grasientas. Fórmula biodegradable.',
                'precio' => 22.00,
                'precio_oferta' => 17.50,
                'categoria' => 'Productos para la casa',
                'imagen' => 'desengrasante_hogar.png',
                'stock' => 35,
                'destacado' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Ambientador Hogar Lavanda 300ml',
                'descripcion' => 'Ambientador en spray de larga duración. Neutraliza olores y perfuma con esencia natural de lavanda.',
                'precio' => 15.00,
                'precio_oferta' => null,
                'categoria' => 'Productos para la casa',
                'imagen' => 'ambientador_lavanda.png',
                'stock' => 60,
                'destacado' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Limpiador Muebles Madera 500ml',
                'descripcion' => 'Limpiador y abrillantador para muebles de madera. Nutre, protege y realza el brillo natural. Con cera de abejas.',
                'precio' => 28.00,
                'precio_oferta' => 23.00,
                'categoria' => 'Productos para la casa',
                'imagen' => 'limpiador_muebles.png',
                'stock' => 25,
                'destacado' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Eliminador de Olores Textiles 400ml',
                'descripcion' => 'Elimina olores persistentes en sofás, alfombras, cortinas y tapicería. No mancha, seca rápido.',
                'precio' => 20.00,
                'precio_oferta' => null,
                'categoria' => 'Productos para la casa',
                'imagen' => 'eliminador_olores.png',
                'stock' => 30,
                'destacado' => false,
                'activo' => true,
            ],

            // ============================================
            // CATEGORÍA: Productos para la cocina
            // ============================================
            [
                'nombre' => 'Detergente Lavavajillas Manual 1L',
                'descripcion' => 'Detergente concentrado para lavado a mano. Elimina grasa difícil, cuida las manos con glicerina. Rendimiento: 500 platos.',
                'precio' => 16.00,
                'precio_oferta' => 12.90,
                'categoria' => 'Productos para la cocina',
                'imagen' => 'lavavajillas_manual.png',
                'stock' => 80,
                'destacado' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Pastillas Lavavajillas Máquina 40uds',
                'descripcion' => 'Pastillas todo en 1 para lavavajillas: detergente, abrillantador y sal. Poder desengrasante en ciclos cortos.',
                'precio' => 45.00,
                'precio_oferta' => 38.00,
                'categoria' => 'Productos para la cocina',
                'imagen' => 'pastillas_lavavajillas.png',
                'stock' => 45,
                'destacado' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Limpiador Hornos y Parrillas 500ml',
                'descripcion' => 'Gel limpiador para hornos, parrillas y barbacoas. Actúa en frío, sin humos tóxicos. Elimina carbonilla incrustada.',
                'precio' => 24.00,
                'precio_oferta' => null,
                'categoria' => 'Productos para la cocina',
                'imagen' => 'limpiador_hornos.png',
                'stock' => 20,
                'destacado' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Desinfectante Frutas y Verduras 250ml',
                'descripcion' => 'Solución desinfectante para alimentos crudos. Elimina pesticidas, bacterias y parásitos. Sin sabor residual.',
                'precio' => 19.00,
                'precio_oferta' => 15.50,
                'categoria' => 'Productos para la cocina',
                'imagen' => 'desinfectante_frutas.png',
                'stock' => 40,
                'destacado' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Limpiador Acero Inoxidable 300ml',
                'descripcion' => 'Limpiador y protector para acero inoxidable: neveras, hornos, campanas. Anti-huellas, brillo espejo.',
                'precio' => 21.00,
                'precio_oferta' => null,
                'categoria' => 'Productos para la cocina',
                'imagen' => 'limpiador_acero.png',
                'stock' => 30,
                'destacado' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Quitamanchas Alfombras y Tapicerías 500ml',
                'descripcion' => 'Espuma activa para manchas de café, vino, grasa, tinta en alfombras y tapicería. Cepillo incorporado.',
                'precio' => 26.00,
                'precio_oferta' => 21.00,
                'categoria' => 'Productos para la cocina',
                'imagen' => 'quitamanchas_tapiceria.png',
                'stock' => 25,
                'destacado' => false,
                'activo' => true,
            ],

            // ============================================
            // CATEGORÍA: Productos para el baño
            // ============================================
            [
                'nombre' => 'Limpiador Baños Antical 1L',
                'descripcion' => 'Elimina cal, jabón y óxido en azulejos, grifería, mamparas y sanitarios. Fórmula gel que se adhiere a superficies verticales.',
                'precio' => 23.00,
                'precio_oferta' => 18.50,
                'categoria' => 'Productos para el baño',
                'imagen' => 'limpiador_banos_antical.png',
                'stock' => 55,
                'destacado' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Desinfectante Inodoros Gel 750ml',
                'descripcion' => 'Gel desinfectante para inodoros con aplicador cuello de cisne. Elimina 99.9% gérmenes. Aroma pino fresco.',
                'precio' => 17.00,
                'precio_oferta' => null,
                'categoria' => 'Productos para el baño',
                'imagen' => 'desinfectante_inodoros.png',
                'stock' => 65,
                'destacado' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Limpiador Mamparas y Cristales 500ml',
                'descripcion' => 'Especial para mamparas de ducha: repele el agua, evita cal y jabón. Efecto duradero 4 semanas.',
                'precio' => 20.00,
                'precio_oferta' => 16.00,
                'categoria' => 'Productos para el baño',
                'imagen' => 'limpiador_mamparas.png',
                'stock' => 30,
                'destacado' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Desatascador Tuberías Líquido 1L',
                'descripcion' => 'Desatascador profesional para fregaderos, lavabos, duchas. Disuelve pelo, grasa, papel. Seguro para tuberías PVC.',
                'precio' => 28.00,
                'precio_oferta' => 23.00,
                'categoria' => 'Productos para el baño',
                'imagen' => 'desatascador_tuberias.png',
                'stock' => 40,
                'destacado' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Ambientador Baño Automático 250ml',
                'descripcion' => 'Dispensador automático con sensor de movimiento. 3 intensidades. Recambio dura 60 días. Aroma océano.',
                'precio' => 35.00,
                'precio_oferta' => 29.00,
                'categoria' => 'Productos para el baño',
                'imagen' => 'ambientador_bano_auto.png',
                'stock' => 20,
                'destacado' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Limpiador Juntas y Silicona 250ml',
                'descripcion' => 'Blanqueador de juntas de azulejos y silicona. Elimina moho negro y hongos. Con pincel aplicador.',
                'precio' => 18.00,
                'precio_oferta' => null,
                'categoria' => 'Productos para el baño',
                'imagen' => 'limpiador_juntas.png',
                'stock' => 35,
                'destacado' => false,
                'activo' => true,
            ],

            // ============================================
            // CATEGORÍA: Productos para la limpieza del suelo
            // ============================================
            [
                'nombre' => 'Limpiador Suelos Madera y Parquet 1L',
                'descripcion' => 'Limpiador neutro para suelos de madera, parquet y laminados. No necesita aclarado. Protege y nutre la madera.',
                'precio' => 24.00,
                'precio_oferta' => 19.90,
                'categoria' => 'Productos para la limpieza del suelo',
                'imagen' => 'limpiador_suelos_madera.png',
                'stock' => 45,
                'destacado' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Limpiador Suelos Cerámicos y Porcelanato 1L',
                'descripcion' => 'Concentrado para baldosas, gres, porcelanato. Elimina manchas difíciles, no deja residuos. Alto rendimiento.',
                'precio' => 22.00,
                'precio_oferta' => null,
                'categoria' => 'Productos para la limpieza del suelo',
                'imagen' => 'limpiador_suelos_ceramicos.png',
                'stock' => 50,
                'destacado' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Cera Abrillantadora Suelos 750ml',
                'descripcion' => 'Cera líquida auto-brillante para todo tipo de suelos: terrazo, mármol, gres. Protege y da brillo espejo.',
                'precio' => 30.00,
                'precio_oferta' => 25.00,
                'categoria' => 'Productos para la limpieza del suelo',
                'imagen' => 'cera_abrillantadora.png',
                'stock' => 25,
                'destacado' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Detergente Suelos Industriales 5L',
                'descripcion' => 'Formato profesional 5L para garajes, talleres, naves. Desengrasante potente. Dilución 1:50.',
                'precio' => 55.00,
                'precio_oferta' => 48.00,
                'categoria' => 'Productos para la limpieza del suelo',
                'imagen' => 'detergente_suelos_industrial.png',
                'stock' => 15,
                'destacado' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Limpiador a Vapor Multisuperficie 1L',
                'descripcion' => 'Solución para limpiadoras a vapor. Desinfecta sin químicos: suelos, alfombras, tapicerías, colchones.',
                'precio' => 26.00,
                'precio_oferta' => null,
                'categoria' => 'Productos para la limpieza del suelo',
                'imagen' => 'limpiador_vapor.png',
                'stock' => 20,
                'destacado' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Eliminador Moho Suelos Exterior 1L',
                'descripcion' => 'Para patios, terrazas, piscinas. Elimina verdín, moho, musgo en piedra, cemento, baldosas exteriores.',
                'precio' => 29.00,
                'precio_oferta' => 24.00,
                'categoria' => 'Productos para la limpieza del suelo',
                'imagen' => 'eliminador_moho_exterior.png',
                'stock' => 30,
                'destacado' => true,
                'activo' => true,
            ],
        ];

        foreach ($productos as $producto) {
            Product::create($producto);
        }

        $this->command->info('✅ Se crearon ' . count($productos) . ' productos CColcas en las 4 categorías oficiales.');
    }
}