<?php

namespace Database\Seeders;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Roofing & Walling' => [
                'description' => 'Penutup atap dan dinding berbahan baja lapis untuk rumah, gudang, dan bangunan komersial.',
                'products' => [
                    ['Atap Baja Ringan Spandek', 68000, 240, ProductStatus::Published, 'Atap spandek baja lapis aluminium-seng, tebal 0,30 mm, panjang efektif per lembar 1 meter. Tahan karat dan ringan dipasang.'],
                    ['Genteng Metal Pasir', 42000, 0, ProductStatus::Published, 'Genteng metal berlapis butiran pasir untuk meredam suara hujan dan panas, dengan tampilan genteng klasik.'],
                    ['Panel Dinding Walling', 95000, 4, ProductStatus::Draft, 'Panel dinding baja lapis untuk partisi gudang dan pabrik, mudah dipasang dan bebas perawatan.'],
                ],
            ],
            'Struktural' => [
                'description' => 'Rangka dan profil baja ringan untuk struktur atap dan bangunan.',
                'products' => [
                    ['Kanal C75 Baja Ringan', 89000, 180, ProductStatus::Published, 'Profil kanal C75 tebal 0,75 mm untuk kuda-kuda atap. Panjang 6 meter per batang, sudah SNI.'],
                    ['Reng Baja Ringan R32', 36000, 3, ProductStatus::Published, 'Reng baja ringan tinggi 32 mm untuk dudukan genteng, panjang 6 meter per batang.'],
                    ['Pipa Galvanis 2 Inch', 285000, 60, ProductStatus::Archived, 'Pipa galvanis diameter 2 inch, panjang 6 meter, untuk tiang dan konstruksi ringan.'],
                ],
            ],
            'Dekoratif / Arsitektural' => [
                'description' => 'Produk finishing interior dan eksterior untuk tampilan bangunan yang rapi.',
                'products' => [
                    ['Plafon PVC Motif Kayu', 55000, 120, ProductStatus::Published, 'Plafon PVC motif serat kayu, lebar 20 cm, panjang 4 meter. Anti rayap dan tahan air.'],
                    ['Ceiling Panel Metal', 78000, 35, ProductStatus::Published, 'Panel plafon metal untuk area komersial dengan tampilan modern dan bersih.'],
                    ['Lisplang Metal Motif Kayu', 64000, 0, ProductStatus::Draft, 'Lisplang metal motif kayu pengganti lisplang papan, tidak lapuk dan tidak perlu dicat ulang.'],
                ],
            ],
            'Kerangka Green House' => [
                'description' => 'Rangka dan aksesori untuk rumah kaca pertanian dan hidroponik.',
                'products' => [
                    ['Rangka Green House Tunnel 6 m', 4750000, 8, ProductStatus::Published, 'Paket rangka green house model tunnel lebar 6 meter berbahan pipa galvanis, lengkap dengan sambungan.'],
                    ['Pipa Hollow Green House', 72000, 2, ProductStatus::Published, 'Pipa hollow galvanis 40x40 mm untuk rangka green house dan rak hidroponik.'],
                    ['Klem Penjepit Plastik UV', 12500, 500, ProductStatus::Archived, 'Klem penjepit untuk mengunci plastik UV pada rangka green house.'],
                ],
            ],
            'Pendukung' => [
                'description' => 'Aksesori dan komponen pendukung pemasangan atap dan rangka.',
                'products' => [
                    ['Sekrup Roofing 10x19', 45000, 300, ProductStatus::Published, 'Sekrup roofing dengan karet seal, isi 100 pcs per kotak, untuk pemasangan atap metal.'],
                    ['Talang Air Galvalum', 98000, 45, ProductStatus::Published, 'Talang air galvalum lebar 30 cm, panjang 3 meter, tahan karat.'],
                    ['Bubungan Spandek', 39000, 5, ProductStatus::Draft, 'Bubungan atap untuk profil spandek, panjang 1,8 meter.'],
                ],
            ],
        ];

        $createdAt = Carbon::now()->subDays(20);

        foreach ($catalog as $categoryName => $data) {
            $category = Category::updateOrCreate(
                ['name' => $categoryName],
                ['description' => $data['description']],
            );

            foreach ($data['products'] as [$name, $price, $stock, $status, $description]) {
                $createdAt = $createdAt->copy()->addHours(30);

                $product = $category->products()->firstOrNew(['name' => $name]);
                $product->fill([
                    'description' => $description,
                    'price' => $price,
                    'stock' => $stock,
                    'status' => $status,
                ]);
                $product->created_at = $createdAt;
                $product->updated_at = $createdAt;
                $product->save();
            }
        }
    }
}
