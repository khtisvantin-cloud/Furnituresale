<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductSeeder extends Seeder
{
    /**
     * Seed 50 showroom furniture products across core categories.
     */
    public function run(): void
    {
        $categoryDefinitions = [
            'Bed' => ['description' => 'Solid wood, upholstered, and storage bed frames.', 'image' => 'images/furniture/bed.svg'],
            'Chair' => ['description' => 'Dining, accent, lounge, and ergonomic seating.', 'image' => 'images/furniture/chair.svg'],
            'Table' => ['description' => 'Dining tables, coffee tables, and console tables.', 'image' => 'images/furniture/table.svg'],
            'Sofa' => ['description' => 'Sectionals, loveseats, and living room sofas.', 'image' => 'images/furniture/sofa.svg'],
            'Desk' => ['description' => 'Home office writing desks and executive workstations.', 'image' => 'images/furniture/desk.svg'],
            'Cabinet' => ['description' => 'Wardrobes, sideboards, bookcases, and media consoles.', 'image' => 'images/furniture/cabinet.svg'],
        ];

        $categories = [];
        foreach ($categoryDefinitions as $name => $meta) {
            $category = Category::query()->where('name', $name)->first();
            if (! $category instanceof Category) {
                $category = Category::create([
                    'name' => $name,
                    'description' => $meta['description'],
                    'image' => $meta['image'],
                ]);
            }
            $categories[$name] = $category;
        }

        $hasSku = Schema::hasColumn('products', 'sku');
        $hasBarcode = Schema::hasColumn('products', 'barcode');
        $hasDiscount = Schema::hasColumn('products', 'discount_percent');
        $hasReorder = Schema::hasColumn('products', 'reorder_level');
        $hasStockMovements = Schema::hasTable('stock_movements');
        $actor = User::query()->where('role', User::ROLE_ADMIN)->orderBy('id')->first();

        $catalog = $this->catalogItems();

        DB::transaction(function () use (
            $catalog,
            $categories,
            $hasSku,
            $hasBarcode,
            $hasDiscount,
            $hasReorder,
            $hasStockMovements,
            $actor
        ): void {
            foreach ($catalog as $item) {
                $existingQuery = Product::query();
                if ($hasSku) {
                    $existingQuery->where('sku', $item['sku']);
                } else {
                    $existingQuery->where('name', $item['name']);
                }

                if ($existingQuery->exists()) {
                    continue;
                }

                $payload = [
                    'category_id' => $categories[$item['category']]->id,
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'stock' => $item['stock'],
                    'image' => $item['image'],
                ];

                if ($hasSku) {
                    $payload['sku'] = $item['sku'];
                }
                if ($hasBarcode) {
                    $payload['barcode'] = $item['barcode'];
                }
                if ($hasDiscount) {
                    $payload['discount_percent'] = $item['discount'];
                }
                if ($hasReorder) {
                    $payload['reorder_level'] = $item['reorder_level'];
                }

                $product = Product::create($payload);

                if ($hasStockMovements && $product->stock > 0) {
                    StockMovement::create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'user_id' => $actor?->id,
                        'user_name' => $actor?->name ?? 'System',
                        'movement_type' => StockMovement::TYPE_INITIAL_STOCK,
                        'quantity_delta' => $product->stock,
                        'stock_before' => 0,
                        'stock_after' => $product->stock,
                        'reason' => 'Initial catalog stock seeded.',
                        'reference_type' => 'product',
                        'reference_id' => $product->id,
                    ]);
                }
            }
        });
    }

    /**
     * @return list<array{
     *     sku: string,
     *     barcode: string,
     *     category: string,
     *     name: string,
     *     price: string,
     *     discount: string,
     *     stock: int,
     *     reorder_level: int,
     *     image: string,
     *     description: string
     * }>
     */
    private function catalogItems(): array
    {
        return [
            // Beds (8)
            [
                'sku' => 'FS-BED-001',
                'barcode' => '885100000001',
                'category' => 'Bed',
                'name' => 'Nordic Oak King Platform Bed',
                'price' => '890.00',
                'discount' => '10.00',
                'stock' => 14,
                'reorder_level' => 4,
                'image' => 'images/furniture/bed.svg',
                'description' => 'Solid white oak king frame with low-profile slatted support and rounded headboard.',
            ],
            [
                'sku' => 'FS-BED-002',
                'barcode' => '885100000002',
                'category' => 'Bed',
                'name' => 'Linen Tufted Queen Bed Frame',
                'price' => '640.00',
                'discount' => '0.00',
                'stock' => 18,
                'reorder_level' => 5,
                'image' => 'images/furniture/bed.svg',
                'description' => 'Breathable oatmeal linen upholstery with deep button tufting and solid rubberwood legs.',
            ],
            [
                'sku' => 'FS-BED-003',
                'barcode' => '885100000003',
                'category' => 'Bed',
                'name' => 'Teak Hydraulic Storage Bed (Queen)',
                'price' => '980.00',
                'discount' => '15.00',
                'stock' => 4,
                'reorder_level' => 5,
                'image' => 'images/furniture/bed.svg',
                'description' => 'Gas-lift under-bed storage compartment crafted in warm Burmese teak veneer.',
            ],
            [
                'sku' => 'FS-BED-004',
                'barcode' => '885100000004',
                'category' => 'Bed',
                'name' => 'Rattan Cane Headboard Double Bed',
                'price' => '520.00',
                'discount' => '0.00',
                'stock' => 11,
                'reorder_level' => 4,
                'image' => 'images/furniture/bed.svg',
                'description' => 'Handwoven natural rattan cane panel set into an ash timber headboard.',
            ],
            [
                'sku' => 'FS-BED-005',
                'barcode' => '885100000005',
                'category' => 'Bed',
                'name' => 'Junior Pine Bunk Bed with Trundle',
                'price' => '590.00',
                'discount' => '5.00',
                'stock' => 9,
                'reorder_level' => 3,
                'image' => 'images/furniture/bed.svg',
                'description' => 'Space-saving twin-over-twin solid pine bunk bed featuring a roll-out guest trundle.',
            ],
            [
                'sku' => 'FS-BED-006',
                'barcode' => '885100000006',
                'category' => 'Bed',
                'name' => 'Velvet Emerald Wingback King Bed',
                'price' => '1120.00',
                'discount' => '12.00',
                'stock' => 6,
                'reorder_level' => 3,
                'image' => 'images/furniture/bed.svg',
                'description' => 'Signature forest-green performance velvet frame with tall wingback sides.',
            ],
            [
                'sku' => 'FS-BED-007',
                'barcode' => '885100000007',
                'category' => 'Bed',
                'name' => 'Minimalist Acacia Single Bed',
                'price' => '340.00',
                'discount' => '0.00',
                'stock' => 22,
                'reorder_level' => 6,
                'image' => 'images/furniture/bed.svg',
                'description' => 'Compact single bed frame in kiln-dried acacia wood for guest rooms or studios.',
            ],
            [
                'sku' => 'FS-BED-008',
                'barcode' => '885100000008',
                'category' => 'Bed',
                'name' => 'Walnut Four-Poster Canopy Bed',
                'price' => '1350.00',
                'discount' => '0.00',
                'stock' => 0,
                'reorder_level' => 2,
                'image' => 'images/furniture/bed.svg',
                'description' => 'Architectural dark walnut canopy bed with mortise-and-tenon joinery.',
            ],

            // Chairs (9)
            [
                'sku' => 'FS-CHR-009',
                'barcode' => '885100000009',
                'category' => 'Chair',
                'name' => 'Wishbone Ash Dining Chair',
                'price' => '135.00',
                'discount' => '0.00',
                'stock' => 36,
                'reorder_level' => 8,
                'image' => 'images/furniture/chair.svg',
                'description' => 'Steam-bent ash backrest paired with a handwoven Danish paper-cord seat.',
            ],
            [
                'sku' => 'FS-CHR-010',
                'barcode' => '885100000010',
                'category' => 'Chair',
                'name' => 'Boucle Swivel Accent Armchair',
                'price' => '320.00',
                'discount' => '10.00',
                'stock' => 12,
                'reorder_level' => 4,
                'image' => 'images/furniture/chair.svg',
                'description' => '360-degree swivel lounge chair wrapped in soft cream boucle fabric.',
            ],
            [
                'sku' => 'FS-CHR-011',
                'barcode' => '885100000011',
                'category' => 'Chair',
                'name' => 'Ergonomic Mesh Lumbar Office Chair',
                'price' => '245.00',
                'discount' => '15.00',
                'stock' => 19,
                'reorder_level' => 5,
                'image' => 'images/furniture/chair.svg',
                'description' => 'Breathable mesh task chair with adjustable lumbar support and flip-up armrests.',
            ],
            [
                'sku' => 'FS-CHR-012',
                'barcode' => '885100000012',
                'category' => 'Chair',
                'name' => 'Cognac Leather Club Chair',
                'price' => '480.00',
                'discount' => '0.00',
                'stock' => 5,
                'reorder_level' => 5,
                'image' => 'images/furniture/chair.svg',
                'description' => 'Top-grain aniline leather club chair with high-resiliency foam cushion.',
            ],
            [
                'sku' => 'FS-CHR-013',
                'barcode' => '885100000013',
                'category' => 'Chair',
                'name' => 'Teak & Cane Counter Barstool',
                'price' => '165.00',
                'discount' => '0.00',
                'stock' => 24,
                'reorder_level' => 6,
                'image' => 'images/furniture/chair.svg',
                'description' => 'Counter-height kitchen island stool with brass footrest and woven cane back.',
            ],
            [
                'sku' => 'FS-CHR-014',
                'barcode' => '885100000014',
                'category' => 'Chair',
                'name' => 'Velvet Dining Side Chair (Set of 2)',
                'price' => '210.00',
                'discount' => '20.00',
                'stock' => 15,
                'reorder_level' => 4,
                'image' => 'images/furniture/chair.svg',
                'description' => 'Set of two olive velvet dining chairs on matte black powder-coated steel legs.',
            ],
            [
                'sku' => 'FS-CHR-015',
                'barcode' => '885100000015',
                'category' => 'Chair',
                'name' => 'Rattan Papasan Lounge Chair',
                'price' => '260.00',
                'discount' => '0.00',
                'stock' => 8,
                'reorder_level' => 3,
                'image' => 'images/furniture/chair.svg',
                'description' => 'Oversized bowl-shaped rattan lounge frame with deep tufted cotton cushion.',
            ],
            [
                'sku' => 'FS-CHR-016',
                'barcode' => '885100000016',
                'category' => 'Chair',
                'name' => 'Scandinavian Oak Rocking Chair',
                'price' => '295.00',
                'discount' => '0.00',
                'stock' => 3,
                'reorder_level' => 4,
                'image' => 'images/furniture/chair.svg',
                'description' => 'Gentle curved oak runners with high-back nursery and reading support.',
            ],
            [
                'sku' => 'FS-CHR-017',
                'barcode' => '885100000017',
                'category' => 'Chair',
                'name' => 'Stackable Bistro Cafe Chair',
                'price' => '68.00',
                'discount' => '5.00',
                'stock' => 45,
                'reorder_level' => 10,
                'image' => 'images/furniture/chair.svg',
                'description' => 'Lightweight beechwood and molded seat chair stackable up to 6 high.',
            ],

            // Tables (9)
            [
                'sku' => 'FS-TBL-018',
                'barcode' => '885100000018',
                'category' => 'Table',
                'name' => '6-Seater Solid Walnut Dining Table',
                'price' => '790.00',
                'discount' => '10.00',
                'stock' => 10,
                'reorder_level' => 3,
                'image' => 'images/furniture/table.svg',
                'description' => '180cm rectangular dining table in oiled American walnut with tapered legs.',
            ],
            [
                'sku' => 'FS-TBL-019',
                'barcode' => '885100000019',
                'category' => 'Table',
                'name' => 'Travertine Round Coffee Table',
                'price' => '360.00',
                'discount' => '0.00',
                'stock' => 14,
                'reorder_level' => 4,
                'image' => 'images/furniture/table.svg',
                'description' => '90cm honed travertine top resting on a fluted solid oak plinth base.',
            ],
            [
                'sku' => 'FS-TBL-020',
                'barcode' => '885100000020',
                'category' => 'Table',
                'name' => 'Extendable Oak Family Dining Table',
                'price' => '920.00',
                'discount' => '15.00',
                'stock' => 7,
                'reorder_level' => 3,
                'image' => 'images/furniture/table.svg',
                'description' => 'Butterfly-leaf extension expands effortlessly from 6 seats to 10 seats.',
            ],
            [
                'sku' => 'FS-TBL-021',
                'barcode' => '885100000021',
                'category' => 'Table',
                'name' => 'Nesting Marble & Brass Side Tables',
                'price' => '215.00',
                'discount' => '0.00',
                'stock' => 16,
                'reorder_level' => 5,
                'image' => 'images/furniture/table.svg',
                'description' => 'Pair of round Carrera marble accent tables with brushed brass frames.',
            ],
            [
                'sku' => 'FS-TBL-022',
                'barcode' => '885100000022',
                'category' => 'Table',
                'name' => 'Slim Entryway Console Table',
                'price' => '240.00',
                'discount' => '0.00',
                'stock' => 13,
                'reorder_level' => 4,
                'image' => 'images/furniture/table.svg',
                'description' => 'Narrow hallway console with lower slatted shoe shelf and two hidden drawers.',
            ],
            [
                'sku' => 'FS-TBL-023',
                'barcode' => '885100000023',
                'category' => 'Table',
                'name' => 'Round Tulip Bistro Table 4-Seater',
                'price' => '395.00',
                'discount' => '8.00',
                'stock' => 4,
                'reorder_level' => 5,
                'image' => 'images/furniture/table.svg',
                'description' => '110cm matte white pedestal table with weighted cast-aluminum base.',
            ],
            [
                'sku' => 'FS-TBL-024',
                'barcode' => '885100000024',
                'category' => 'Table',
                'name' => 'Acacia Live-Edge Coffee Table',
                'price' => '310.00',
                'discount' => '0.00',
                'stock' => 11,
                'reorder_level' => 4,
                'image' => 'images/furniture/table.svg',
                'description' => 'Organic natural-edge acacia slab on industrial matte black hairpin legs.',
            ],
            [
                'sku' => 'FS-TBL-025',
                'barcode' => '885100000025',
                'category' => 'Table',
                'name' => 'Oak Bedside Nightstand with Drawer',
                'price' => '145.00',
                'discount' => '0.00',
                'stock' => 27,
                'reorder_level' => 6,
                'image' => 'images/furniture/table.svg',
                'description' => 'Soft-close bedside table with open cubby and brass pull handle.',
            ],
            [
                'sku' => 'FS-TBL-026',
                'barcode' => '885100000026',
                'category' => 'Table',
                'name' => 'Outdoor Teak Patio Dining Table',
                'price' => '680.00',
                'discount' => '0.00',
                'stock' => 0,
                'reorder_level' => 3,
                'image' => 'images/furniture/table.svg',
                'description' => 'Weather-resistant slatted teak terrace table with centered umbrella bore.',
            ],

            // Sofas (9)
            [
                'sku' => 'FS-SOF-027',
                'barcode' => '885100000027',
                'category' => 'Sofa',
                'name' => '3-Seater Linen Cloud Sofa',
                'price' => '1150.00',
                'discount' => '10.00',
                'stock' => 9,
                'reorder_level' => 3,
                'image' => 'images/furniture/sofa.svg',
                'description' => 'Deep feather-blend cushions wrapped in washable sand linen slipcovers.',
            ],
            [
                'sku' => 'FS-SOF-028',
                'barcode' => '885100000028',
                'category' => 'Sofa',
                'name' => 'L-Shape Modular Corner Sectional',
                'price' => '1680.00',
                'discount' => '15.00',
                'stock' => 6,
                'reorder_level' => 2,
                'image' => 'images/furniture/sofa.svg',
                'description' => '5-piece reversible chaise sectional with stain-resistant performance weave.',
            ],
            [
                'sku' => 'FS-SOF-029',
                'barcode' => '885100000029',
                'category' => 'Sofa',
                'name' => 'Chesterfield Velvet 3-Seater Sofa',
                'price' => '1290.00',
                'discount' => '0.00',
                'stock' => 5,
                'reorder_level' => 3,
                'image' => 'images/furniture/sofa.svg',
                'description' => 'Classic rolled arms and diamond-tufted backrest in deep forest velvet.',
            ],
            [
                'sku' => 'FS-SOF-030',
                'barcode' => '885100000030',
                'category' => 'Sofa',
                'name' => 'Convertible Pull-Out Sofa Bed',
                'price' => '760.00',
                'discount' => '20.00',
                'stock' => 12,
                'reorder_level' => 4,
                'image' => 'images/furniture/sofa.svg',
                'description' => 'Compact apartment sofa that folds flat into a comfortable double guest bed.',
            ],
            [
                'sku' => 'FS-SOF-031',
                'barcode' => '885100000031',
                'category' => 'Sofa',
                'name' => 'Mid-Century Saddle Leather Loveseat',
                'price' => '940.00',
                'discount' => '0.00',
                'stock' => 7,
                'reorder_level' => 3,
                'image' => 'images/furniture/sofa.svg',
                'description' => 'Two-seater caramel leather loveseat with walnut plinth and bolster pillows.',
            ],
            [
                'sku' => 'FS-SOF-032',
                'barcode' => '885100000032',
                'category' => 'Sofa',
                'name' => 'Curved Boucle 2.5-Seater Sofa',
                'price' => '1080.00',
                'discount' => '0.00',
                'stock' => 3,
                'reorder_level' => 4,
                'image' => 'images/furniture/sofa.svg',
                'description' => 'Sculptural curved silhouette upholstered in ivory textured boucle.',
            ],
            [
                'sku' => 'FS-SOF-033',
                'barcode' => '885100000033',
                'category' => 'Sofa',
                'name' => 'Teak Frame Daybed with Bolsters',
                'price' => '690.00',
                'discount' => '5.00',
                'stock' => 10,
                'reorder_level' => 3,
                'image' => 'images/furniture/sofa.svg',
                'description' => 'Airy living room daybed featuring solid teak rails and woven cushions.',
            ],
            [
                'sku' => 'FS-SOF-034',
                'barcode' => '885100000034',
                'category' => 'Sofa',
                'name' => 'Power Recliner Cinema 3-Seater',
                'price' => '1420.00',
                'discount' => '10.00',
                'stock' => 4,
                'reorder_level' => 4,
                'image' => 'images/furniture/sofa.svg',
                'description' => 'Dual-motor reclining sofa with drop-down cupholder console and USB ports.',
            ],
            [
                'sku' => 'FS-SOF-035',
                'barcode' => '885100000035',
                'category' => 'Sofa',
                'name' => 'Compact Studio 2-Seater Fabric Sofa',
                'price' => '490.00',
                'discount' => '0.00',
                'stock' => 17,
                'reorder_level' => 5,
                'image' => 'images/furniture/sofa.svg',
                'description' => 'Tailored charcoal woven sofa sized for apartments and reception lobbies.',
            ],

            // Desks (8)
            [
                'sku' => 'FS-DSK-036',
                'barcode' => '885100000036',
                'category' => 'Desk',
                'name' => 'Standing Electric Dual-Motor Desk',
                'price' => '540.00',
                'discount' => '15.00',
                'stock' => 15,
                'reorder_level' => 4,
                'image' => 'images/furniture/desk.svg',
                'description' => 'Sit-stand desk with 4 height memory presets and bamboo desktop (140x70cm).',
            ],
            [
                'sku' => 'FS-DSK-037',
                'barcode' => '885100000037',
                'category' => 'Desk',
                'name' => 'Scandinavian Oak Writing Desk',
                'price' => '380.00',
                'discount' => '0.00',
                'stock' => 20,
                'reorder_level' => 5,
                'image' => 'images/furniture/desk.svg',
                'description' => 'Clean-lined oak study desk with two wide under-top stationery drawers.',
            ],
            [
                'sku' => 'FS-DSK-038',
                'barcode' => '885100000038',
                'category' => 'Desk',
                'name' => 'Executive Walnut L-Shaped Desk',
                'price' => '860.00',
                'discount' => '10.00',
                'stock' => 6,
                'reorder_level' => 3,
                'image' => 'images/furniture/desk.svg',
                'description' => 'Spacious corner office workstation with lockable file cabinet return.',
            ],
            [
                'sku' => 'FS-DSK-039',
                'barcode' => '885100000039',
                'category' => 'Desk',
                'name' => 'Compact Ladder Wall Study Desk',
                'price' => '210.00',
                'discount' => '0.00',
                'stock' => 18,
                'reorder_level' => 5,
                'image' => 'images/furniture/desk.svg',
                'description' => 'Vertical shelving desk ideal for bedrooms and small study corners.',
            ],
            [
                'sku' => 'FS-DSK-040',
                'barcode' => '885100000040',
                'category' => 'Desk',
                'name' => 'Architect Drafting Table with Tilt Top',
                'price' => '410.00',
                'discount' => '0.00',
                'stock' => 4,
                'reorder_level' => 4,
                'image' => 'images/furniture/desk.svg',
                'description' => 'Angle-adjustable studio desk with side supply tray and pencil ledge.',
            ],
            [
                'sku' => 'FS-DSK-041',
                'barcode' => '885100000041',
                'category' => 'Desk',
                'name' => 'Mid-Century Vanity & Laptop Desk',
                'price' => '335.00',
                'discount' => '5.00',
                'stock' => 13,
                'reorder_level' => 4,
                'image' => 'images/furniture/desk.svg',
                'description' => 'Dual-purpose dressing and work table with hidden cable management channel.',
            ],
            [
                'sku' => 'FS-DSK-042',
                'barcode' => '885100000042',
                'category' => 'Desk',
                'name' => 'Industrial Steel & Ash Computer Desk',
                'price' => '275.00',
                'discount' => '0.00',
                'stock' => 23,
                'reorder_level' => 6,
                'image' => 'images/furniture/desk.svg',
                'description' => '120cm wide studio desk with steel cross-bracing and monitor riser shelf.',
            ],
            [
                'sku' => 'FS-DSK-043',
                'barcode' => '885100000043',
                'category' => 'Desk',
                'name' => '2-Person Shared Studio Bench Desk',
                'price' => '620.00',
                'discount' => '0.00',
                'stock' => 0,
                'reorder_level' => 2,
                'image' => 'images/furniture/desk.svg',
                'description' => '240cm double workstation with acoustic felt divider and central cable tray.',
            ],

            // Cabinets (7)
            [
                'sku' => 'FS-CAB-044',
                'barcode' => '885100000044',
                'category' => 'Cabinet',
                'name' => '3-Door Oak Wardrobe with Mirror',
                'price' => '950.00',
                'discount' => '10.00',
                'stock' => 8,
                'reorder_level' => 3,
                'image' => 'images/furniture/cabinet.svg',
                'description' => 'Full-height bedroom wardrobe with hanging rail, shelving, and soft-close doors.',
            ],
            [
                'sku' => 'FS-CAB-045',
                'barcode' => '885100000045',
                'category' => 'Cabinet',
                'name' => 'Fluted Teak Media TV Console 180cm',
                'price' => '560.00',
                'discount' => '0.00',
                'stock' => 12,
                'reorder_level' => 4,
                'image' => 'images/furniture/cabinet.svg',
                'description' => 'Low-slung living room TV stand with tambour sliding doors and cord cutouts.',
            ],
            [
                'sku' => 'FS-CAB-046',
                'barcode' => '885100000046',
                'category' => 'Cabinet',
                'name' => '6-Drawer Wide Bedroom Dresser',
                'price' => '610.00',
                'discount' => '12.00',
                'stock' => 11,
                'reorder_level' => 4,
                'image' => 'images/furniture/cabinet.svg',
                'description' => 'Dovetail cedar-lined drawers on smooth ball-bearing metal glides.',
            ],
            [
                'sku' => 'FS-CAB-047',
                'barcode' => '885100000047',
                'category' => 'Cabinet',
                'name' => 'Glass-Door Dining Display China Cabinet',
                'price' => '740.00',
                'discount' => '0.00',
                'stock' => 5,
                'reorder_level' => 5,
                'image' => 'images/furniture/cabinet.svg',
                'description' => 'Tempered glass showcase cabinet with adjustable oak shelves and warm LED strip.',
            ],
            [
                'sku' => 'FS-CAB-048',
                'barcode' => '885100000048',
                'category' => 'Cabinet',
                'name' => '5-Tier Open Ladder Bookshelf',
                'price' => '230.00',
                'discount' => '0.00',
                'stock' => 25,
                'reorder_level' => 6,
                'image' => 'images/furniture/cabinet.svg',
                'description' => 'Open display shelving unit in matte walnut finish for books and decor.',
            ],
            [
                'sku' => 'FS-CAB-049',
                'barcode' => '885100000049',
                'category' => 'Cabinet',
                'name' => 'Rattan Entryway Shoe Cabinet',
                'price' => '290.00',
                'discount' => '25.00',
                'stock' => 16,
                'reorder_level' => 5,
                'image' => 'images/furniture/cabinet.svg',
                'description' => 'Ventilated woven rattan doors storing up to 18 pairs of shoes neatly.',
            ],
            [
                'sku' => 'FS-CAB-050',
                'barcode' => '885100000050',
                'category' => 'Cabinet',
                'name' => 'Dining Room Sideboard Buffet 160cm',
                'price' => '670.00',
                'discount' => '0.00',
                'stock' => 9,
                'reorder_level' => 3,
                'image' => 'images/furniture/cabinet.svg',
                'description' => 'Credenza buffet featuring 3 drawers and 2 wide cabinets for tableware.',
            ],
        ];
    }
}
