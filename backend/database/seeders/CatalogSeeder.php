<?php

namespace Database\Seeders;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            ['Dekoratif/Arsitektural', 'Produk finishing interior dan eksterior untuk tampilan bangunan yang rapi.', ['Ceiling', 'Louvre', 'Pintu', 'Para-Para']],
            ['Roofing & Walling', 'Penutup atap dan dinding berbahan baja lapis untuk rumah, gudang, dan bangunan komersial.', ['Atap', 'Genteng', 'Aksesoris']],
            ['Kerangka Green House', 'Rangka dan aksesori untuk rumah kaca pertanian dan hidroponik.', ['Spring Clip']],
            ['Struktural', 'Rangka dan profil baja untuk struktur atap dan bangunan.', ['Rangka Baja Ringan', 'Rangka Baja Berat', 'Rangka Partisi', 'Rangka Plafon', 'Struktural Decking', 'Pipa Galvanis']],
            ['Pendukung', 'Komponen pendukung pemasangan atap dan rangka.', ['Talang', 'Insulasi']],
        ];

        $categories = [];

        foreach ($tree as $index => [$name, $description, $children]) {
            $root = Category::updateOrCreate(
                ['name' => $name],
                ['description' => $description, 'sort_order' => $index + 1, 'parent_id' => null],
            );

            $categories[$name] = $root;

            foreach ($children as $childIndex => $childName) {
                $categories[$childName] = Category::updateOrCreate(
                    ['name' => $childName],
                    ['parent_id' => $root->id, 'sort_order' => $childIndex + 1],
                );
            }
        }

        $products = [
            ['Atap', 'Atap Baja Ringan Spandek', 68000, 240, ProductStatus::Published, 'Atap spandek baja lapis aluminium-seng, tebal 0,30 mm, panjang efektif per lembar 1 meter. Tahan karat dan ringan dipasang.'],
            ['Genteng', 'Genteng Metal Pasir', 42000, 0, ProductStatus::Published, 'Genteng metal berlapis butiran pasir untuk meredam suara hujan dan panas, dengan tampilan genteng klasik.'],
            ['Atap', 'Panel Dinding Walling', 95000, 4, ProductStatus::Draft, 'Panel dinding baja lapis untuk partisi gudang dan pabrik, mudah dipasang dan bebas perawatan.'],
            ['Rangka Baja Ringan', 'Kanal C75 Baja Ringan', 89000, 180, ProductStatus::Published, 'Profil kanal C75 tebal 0,75 mm untuk kuda-kuda atap. Panjang 6 meter per batang, sudah SNI.'],
            ['Rangka Baja Ringan', 'Reng Baja Ringan R32', 36000, 3, ProductStatus::Published, 'Reng baja ringan tinggi 32 mm untuk dudukan genteng, panjang 6 meter per batang.'],
            ['Pipa Galvanis', 'Pipa Galvanis 2 Inch', 285000, 60, ProductStatus::Archived, 'Pipa galvanis diameter 2 inch, panjang 6 meter, untuk tiang dan konstruksi ringan.'],
            ['Ceiling', 'Plafon PVC Motif Kayu', 55000, 120, ProductStatus::Published, 'Plafon PVC motif serat kayu, lebar 20 cm, panjang 4 meter. Anti rayap dan tahan air.'],
            ['Ceiling', 'Ceiling Panel Metal', 78000, 35, ProductStatus::Published, 'Panel plafon metal untuk area komersial dengan tampilan modern dan bersih.'],
            ['Louvre', 'Lisplang Metal Motif Kayu', 64000, 0, ProductStatus::Draft, 'Lisplang metal motif kayu pengganti lisplang papan, tidak lapuk dan tidak perlu dicat ulang.'],
            ['Kerangka Green House', 'Rangka Green House Tunnel 6 m', 4750000, 8, ProductStatus::Published, 'Paket rangka green house model tunnel lebar 6 meter berbahan pipa galvanis, lengkap dengan sambungan.'],
            ['Kerangka Green House', 'Pipa Hollow Green House', 72000, 2, ProductStatus::Published, 'Pipa hollow galvanis 40x40 mm untuk rangka green house dan rak hidroponik.'],
            ['Spring Clip', 'Klem Penjepit Plastik UV', 12500, 500, ProductStatus::Archived, 'Klem penjepit untuk mengunci plastik UV pada rangka green house.'],
            ['Aksesoris', 'Sekrup Roofing 10x19', 45000, 300, ProductStatus::Published, 'Sekrup roofing dengan karet seal, isi 100 pcs per kotak, untuk pemasangan atap metal.'],
            ['Talang', 'Talang Air Galvalum', 98000, 45, ProductStatus::Published, 'Talang air galvalum lebar 30 cm, panjang 3 meter, tahan karat.'],
            ['Aksesoris', 'Bubungan Spandek', 39000, 5, ProductStatus::Draft, 'Bubungan atap untuk profil spandek, panjang 1,8 meter.'],
        ];

        $createdAt = Carbon::now()->subDays(20);

        foreach ($products as [$categoryName, $name, $price, $stock, $status, $description]) {
            $createdAt = $createdAt->copy()->addHours(30);

            $product = $categories[$categoryName]->products()->firstOrNew(['name' => $name]);
            $product->fill([
                'description' => $description,
                'price' => $price,
                'stock' => $stock,
                'status' => $status,
            ]);
            $product->created_at = $createdAt;
            $product->updated_at = $createdAt;
            $product->save();

            $this->attachImage($product);
        }
    }

    private function attachImage(Product $product): void
    {
        $source = database_path("seeders/images/{$product->slug}.jpg");

        if (! is_file($source)) {
            return;
        }

        $path = "products/seed-{$product->slug}.jpg";

        Storage::disk('public')->put($path, file_get_contents($source));

        Product::whereKey($product->id)->update(['image_path' => $path]);
    }
}
