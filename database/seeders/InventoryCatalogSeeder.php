<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\InventoryModule\Models\AssetBrand;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetLocation;
use Illuminate\Database\Seeder;

class InventoryCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCategories();
        $this->seedBrands();
        $this->seedLocations();
    }

    private function seedCategories(): void
    {
        $order = 0;
        $ids = [];

        $create = function (string $code, string $name, ?string $parentCode = null) use (&$order, &$ids): void {
            $ids[$code] = AssetCategory::query()->firstOrCreate(
                ['code' => $code],
                [
                    'parent_id' => $parentCode !== null ? ($ids[$parentCode] ?? null) : null,
                    'name' => $name,
                    'is_active' => true,
                    'sort_order' => $order += 10,
                ]
            )->id;
        };

        $create('TEC', 'Equipos tecnológicos');
        $create('TEC-COM', 'Computadoras', 'TEC');
        $create('TEC-PRN', 'Impresoras', 'TEC');
        $create('TEC-MON', 'Monitores', 'TEC');
        $create('MOB', 'Mobiliario');
        $create('MOB-SIL', 'Sillas', 'MOB');
        $create('MOB-ESC', 'Escritorios', 'MOB');
        $create('COM', 'Comunicaciones');
        $create('OFI', 'Equipos de oficina');
    }

    private function seedBrands(): void
    {
        foreach (['Dell', 'HP', 'Lenovo', 'Cisco', 'Samsung', 'Epson', 'Logitech'] as $name) {
            AssetBrand::query()->firstOrCreate(
                ['name' => $name],
                ['is_active' => true]
            );
        }
    }

    private function seedLocations(): void
    {
        $order = 0;
        $ids = [];

        $create = function (string $code, string $name, string $type, ?string $parentCode = null) use (&$order, &$ids): void {
            $ids[$code] = AssetLocation::query()->firstOrCreate(
                ['code' => $code],
                [
                    'parent_id' => $parentCode !== null ? ($ids[$parentCode] ?? null) : null,
                    'name' => $name,
                    'location_type' => $type,
                    'is_active' => true,
                    'sort_order' => $order += 10,
                ]
            )->id;
        };

        $create('SITE-CEN', 'Sede Central', 'site');
        $create('BLDG-ADM', 'Edificio Administrativo', 'building', 'SITE-CEN');
        $create('FLR-PB', 'Planta Baja', 'floor', 'BLDG-ADM');
        $create('OFF-RECEP', 'Recepción', 'office', 'FLR-PB');
        $create('OFF-101', 'Oficina 101', 'office', 'FLR-PB');
        $create('FLR-P1', 'Piso 1', 'floor', 'BLDG-ADM');
        $create('OFF-201', 'Oficina 201', 'office', 'FLR-P1');
        $create('ROOM-REU', 'Sala de Reuniones', 'room', 'FLR-P1');
        $create('FLR-P2', 'Piso 2', 'floor', 'BLDG-ADM');
        $create('OFF-OPS', 'Área de Operaciones', 'office', 'FLR-P2');
        $create('OFF-BACK', 'Backoffice', 'office', 'FLR-P2');
        $create('OFF-WEB', 'Área Web', 'office', 'FLR-P2');
    }
}
