<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Shop;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_shops_are_strictly_isolated(): void
    {
        $shopA = Shop::create(['name' => 'Boutique A', 'type' => 'restaurant', 'active' => true]);
        $shopB = Shop::create(['name' => 'Boutique B', 'type' => 'boutique', 'active' => true]);

        $userA = User::create([
            'shop_id' => $shopA->id,
            'name' => 'Admin A',
            'email' => 'a@example.com',
            'role' => 'admin',
            'password' => 'secret123',
        ]);

        $userB = User::create([
            'shop_id' => $shopB->id,
            'name' => 'Admin B',
            'email' => 'b@example.com',
            'role' => 'admin',
            'password' => 'secret123',
        ]);

        $supplierB = Supplier::create(['shop_id' => $shopB->id, 'name' => 'Fournisseur B']);
        $ingredientB = Ingredient::create([
            'shop_id' => $shopB->id,
            'supplier_id' => $supplierB->id,
            'name' => 'Sucre B',
            'sku' => 'SKU-001',
            'unit' => 'kg',
            'quantity' => 10,
            'min_quantity' => 2,
            'cost_per_unit' => 500,
            'active' => true,
        ]);

        // Boutique A peut créer un article avec le même SKU dans sa propre boutique
        $this->actingAs($userA)
            ->post(route('ingredients.store'), [
                'name' => 'Sucre A',
                'sku' => 'SKU-001',
                'unit' => 'kg',
                'quantity' => 5,
            ])
            ->assertRedirect(route('ingredients.index'));

        $this->actingAs($userA)
            ->get(route('ingredients.index'))
            ->assertOk()
            ->assertSee('Sucre A')
            ->assertDontSee('Sucre B');

        // Boutique A ne peut pas accéder à l'article de Boutique B
        $this->actingAs($userA)
            ->get(route('ingredients.show', $ingredientB))
            ->assertNotFound();

        // Boutique B ne voit pas Sucre A
        $this->actingAs($userB)
            ->get(route('ingredients.index'))
            ->assertOk()
            ->assertSee('Sucre B')
            ->assertDontSee('Sucre A');
    }

    public function test_hidden_platform_page_is_invisible_to_regular_users_and_works_for_super_admin(): void
    {
        $shop = Shop::create(['name' => 'Boutique Test', 'type' => 'restaurant', 'active' => true]);
        $regularUser = User::create([
            'shop_id' => $shop->id,
            'name' => 'Client',
            'email' => 'client@example.com',
            'role' => 'admin',
            'password' => 'secret123',
        ]);

        $superAdmin = User::create([
            'shop_id' => null,
            'name' => 'Plateforme',
            'email' => 'boss@example.com',
            'role' => 'super_admin',
            'password' => 'secret123',
        ]);

        // Invisible (404) pour un utilisateur normal
        $this->actingAs($regularUser)
            ->get('/plateforme-gestion')
            ->assertNotFound();

        // Accessible au super-admin pour créer une nouvelle boutique
        $this->actingAs($superAdmin)
            ->get('/plateforme-gestion')
            ->assertOk()
            ->assertSee('Enregistrer une nouvelle boutique');

        $this->actingAs($superAdmin)
            ->post('/plateforme-gestion/boutiques', [
                'name' => 'Nouveau Resto',
                'type' => 'restaurant',
                'phone' => '01020304',
                'address' => 'Cotonou',
                'admin_name' => 'Gérant Resto',
                'admin_email' => 'nouveau@example.com',
                'admin_password' => 'password123',
            ])
            ->assertRedirect('/plateforme-gestion');

        $newShop = Shop::where('name', 'Nouveau Resto')->firstOrFail();
        $this->assertTrue($newShop->active);
        $this->assertDatabaseHas('users', [
            'email' => 'nouveau@example.com',
            'shop_id' => $newShop->id,
        ]);

        // Modification d'une boutique
        $this->actingAs($superAdmin)
            ->put("/plateforme-gestion/boutiques/{$newShop->id}", [
                'name' => 'Nouveau Resto VIP',
                'type' => 'glacier',
                'phone' => '99887766',
                'address' => 'Akpakpa',
            ])
            ->assertRedirect('/plateforme-gestion');

        $this->assertSame('Nouveau Resto VIP', $newShop->fresh()->name);
        $this->assertSame('glacier', $newShop->fresh()->type);

        // Suspension de la boutique empêche la connexion
        $this->actingAs($superAdmin)
            ->patch("/plateforme-gestion/boutiques/{$newShop->id}/toggle")
            ->assertRedirect('/plateforme-gestion');

        $this->assertFalse($newShop->fresh()->active);

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'nouveau@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
    }
}
