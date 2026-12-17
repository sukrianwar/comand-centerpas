<?php

namespace Database\Seeders;

use App\Models\InspectionChecklistItem;
use Illuminate\Database\Seeder;

class InspectionChecklistSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'name' => 'Kondisi fisik tangki & kebocoran',
                'description' => 'Periksa badan tangki, tutup, dan kemungkinan kebocoran.',
                'sort_order' => 1,
            ],
            [
                'name' => 'Katup/valve & tutup tangki',
                'description' => 'Pastikan semua katup dan tutup tangki berfungsi dan tertutup rapat.',
                'sort_order' => 2,
            ],
            [
                'name' => 'Selang & sambungan',
                'description' => 'Periksa kondisi selang, pipa, dan sambungan pengisian.',
                'sort_order' => 3,
            ],
            [
                'name' => 'Segel & kunci pengaman',
                'description' => 'Pastikan segel utuh dan sesuai dengan dokumen.',
                'sort_order' => 4,
            ],
            [
                'name' => 'APAR & perlengkapan keselamatan',
                'description' => 'APAR tersedia, masih berlaku, dan perlengkapan keselamatan lengkap.',
                'sort_order' => 5,
            ],
            [
                'name' => 'Dokumen kendaraan & izin',
                'description' => 'STNK, izin angkutan, dan surat jalan tersedia serta sesuai.',
                'sort_order' => 6,
            ],
            [
                'name' => 'Kebersihan & tumpahan bahan bakar',
                'description' => 'Tidak ada tumpahan bahan bakar dan area kendaraan bersih.',
                'sort_order' => 7,
            ],
        ];

        foreach ($items as $item) {
            $checklistItem = InspectionChecklistItem::withTrashed()
                ->firstOrNew(['name' => $item['name']]);

            $checklistItem->fill([
                'description' => $item['description'],
                'sort_order' => $item['sort_order'],
                'is_active' => true,
            ]);

            if ($checklistItem->trashed()) {
                $checklistItem->deleted_at = null;
            }

            $checklistItem->save();
        }
    }
}
