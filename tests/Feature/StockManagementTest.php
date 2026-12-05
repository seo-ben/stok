<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\PurchaseReceipt;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StockManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_manage_stock_and_export_pdf(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tableau de bord du stock');

        $this->actingAs($user)
            ->post(route('suppliers.store'), [
                'name' => 'Fournisseur Test',
                'phone' => '770000000',
            ])
            ->assertRedirect(route('suppliers.index'));

        $supplier = Supplier::firstOrFail();

        $this->actingAs($user)
            ->post(route('ingredients.store'), [
                'name' => 'Vanille Bourbon',
                'sku' => 'VAN-001',
                'unit' => 'kg',
                'quantity' => 10,
                'min_quantity' => 3,
                'cost_per_unit' => 5000,
                'category' => 'Arômes',
                'supplier_id' => $supplier->id,
            ])
            ->assertRedirect(route('ingredients.index'));

        $ingredient = Ingredient::where('sku', 'VAN-001')->firstOrFail();
        $this->assertEquals(10.0, $ingredient->quantity);

        $this->actingAs($user)
            ->post(route('movements.store'), [
                'ingredient_id' => $ingredient->id,
                'type' => 'out',
                'quantity' => 4,
                'reason' => 'Production',
            ])
            ->assertRedirect();

        $ingredient->refresh();
        $this->assertEquals(6.0, $ingredient->quantity);

        $this->actingAs($user)
            ->get(route('ingredients.show', $ingredient))
            ->assertOk()
            ->assertSee('Vanille Bourbon');

        $this->actingAs($user)
            ->get(route('movements.index'))
            ->assertOk()
            ->assertSee('Production');

        $this->actingAs($user)
            ->get(route('stock.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_user_can_create_grouped_purchase_receipt_and_update_stock(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);
        $supplier = Supplier::create(['name' => 'Grossiste Laitier']);

        $ing1 = Ingredient::create([
            'name' => 'Lait',
            'unit' => 'L',
            'quantity' => 5,
            'min_quantity' => 2,
            'cost_per_unit' => 800,
        ]);

        $ing2 = Ingredient::create([
            'name' => 'Sucre',
            'unit' => 'kg',
            'quantity' => 10,
            'min_quantity' => 5,
            'cost_per_unit' => 600,
        ]);

        $this->actingAs($user)
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('Nouveau bon d\'achat');

        $response = $this->actingAs($user)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'reference' => 'FAC-2026-100',
            'purchased_at' => '2026-11-29',
            'notes' => 'Payé comptant',
            'items' => [
                ['ingredient_id' => $ing1->id, 'quantity' => 20, 'unit_cost' => 850],
                ['ingredient_id' => $ing2->id, 'quantity' => 15, 'unit_cost' => 650],
            ],
        ]);

        $receipt = PurchaseReceipt::firstOrFail();
        $response->assertRedirect(route('purchases.show', $receipt));

        $this->assertEquals(26750.0, $receipt->total_amount);
        $this->assertEquals(25.0, $ing1->fresh()->quantity);
        $this->assertEquals(850.0, $ing1->fresh()->cost_per_unit);
        $this->assertEquals(25.0, $ing2->fresh()->quantity);
        $this->assertEquals(650.0, $ing2->fresh()->cost_per_unit);

        $this->actingAs($user)
            ->get(route('purchases.index'))
            ->assertOk()
            ->assertSee('FAC-2026-100')
            ->assertSee('26 750 FCFA');

        $this->actingAs($user)
            ->get(route('purchases.show', $receipt))
            ->assertOk()
            ->assertSee('Lait')
            ->assertSee('Sucre');
    }

    public function test_user_can_optionally_upload_invoice_image_on_purchase_receipt(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);
        $ing = Ingredient::create([
            'name' => 'Crème',
            'unit' => 'L',
            'quantity' => 0,
            'min_quantity' => 2,
            'cost_per_unit' => 2500,
        ]);

        $file = UploadedFile::fake()->image('facture.jpg');

        $this->actingAs($user)->post(route('purchases.store'), [
            'purchased_at' => '2026-12-02',
            'reference' => 'FAC-IMG-01',
            'invoice_image' => $file,
            'items' => [
                ['ingredient_id' => $ing->id, 'quantity' => 4, 'unit_cost' => 2500],
            ],
        ])->assertRedirect();

        $receipt = PurchaseReceipt::where('reference', 'FAC-IMG-01')->firstOrFail();
        $this->assertNotNull($receipt->invoice_image);
        Storage::disk('public')->assertExists($receipt->invoice_image);

        $this->actingAs($user)
            ->get(route('purchases.invoice', $receipt))
            ->assertOk();
    }
}
