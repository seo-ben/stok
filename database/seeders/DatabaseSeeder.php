<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'stokadmin@cigusta.com'],
            [
                'name' => 'Administrateur Stock',
                'role' => 'admin',
                'password' => Hash::make('Stok@2026!!'),
            ]
        );

        if (Supplier::count() === 0) {
            $supplier1 = Supplier::create([
                'name' => 'Fournisseur Principal',
                'phone' => '+221 77 000 00 00',
                'email' => 'contact@fournisseur.local',
                'address' => 'Dakar',
            ]);

            $supplier2 = Supplier::create([
                'name' => 'Laiterie & Crèmerie',
                'phone' => '+221 77 111 22 33',
                'address' => 'Zone Industrielle',
            ]);

            $items = [
                [
                    'supplier_id' => $supplier2->id,
                    'name' => 'Lait entier',
                    'sku' => 'ING-001',
                    'unit' => 'L',
                    'quantity' => 45,
                    'min_quantity' => 15,
                    'cost_per_unit' => 850,
                    'category' => 'Produits laitiers',
                ],
                [
                    'supplier_id' => $supplier2->id,
                    'name' => 'Crème liquide 35%',
                    'sku' => 'ING-002',
                    'unit' => 'L',
                    'quantity' => 8,
                    'min_quantity' => 10,
                    'cost_per_unit' => 2800,
                    'category' => 'Produits laitiers',
                ],
                [
                    'supplier_id' => $supplier1->id,
                    'name' => 'Sucre blanc',
                    'sku' => 'ING-003',
                    'unit' => 'kg',
                    'quantity' => 60,
                    'min_quantity' => 20,
                    'cost_per_unit' => 650,
                    'category' => 'Épicerie',
                ],
                [
                    'supplier_id' => $supplier1->id,
                    'name' => 'Gobelets Glace Royale',
                    'sku' => 'EMB-001',
                    'unit' => 'pièce',
                    'quantity' => 0,
                    'min_quantity' => 100,
                    'cost_per_unit' => 75,
                    'category' => 'Emballages',
                ],
            ];

            foreach ($items as $item) {
                $ingredient = Ingredient::create($item);

                if ($ingredient->quantity > 0) {
                    StockMovement::create([
                        'ingredient_id' => $ingredient->id,
                        'user_id' => $admin->id,
                        'type' => 'in',
                        'quantity' => $ingredient->quantity,
                        'quantity_before' => 0,
                        'quantity_after' => $ingredient->quantity,
                        'unit_cost' => $ingredient->cost_per_unit,
                        'reason' => 'Stock initial',
                        'reference' => 'INIT-001',
                    ]);
                }
            }
        }
    }
}
