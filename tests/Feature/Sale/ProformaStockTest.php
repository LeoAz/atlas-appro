<?php

namespace Tests\Feature\Sale;

use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Models\Appro\Loading;
use App\Models\Exploitation\Client;
use App\Models\Exploitation\Product;
use App\Models\Sale\Item;
use App\Models\Sale\Sale;
use App\Livewire\Forms\Sale\ProformaForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Livewire\Livewire;

class ProformaStockTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function proforma_crud_logic_works_and_does_not_affect_stock()
    {
        // 1. Création des données de base
        $product = Product::factory()->create(['unit_price' => 1000]);
        $client = Client::factory()->create();

        // Création d'un chargement pour vérifier qu'il n'est pas affecté
        $loading = Loading::factory()->create([
            'product_id' => $product->id,
            'quantity' => 10000,
        ]);

        $initialRemaining = $loading->remaining_quantity;
        $this->assertEquals(10000, $initialRemaining);

        // 2. Test direct de la création de Sale et Items (ce que fait le Form)
        $sale = Sale::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'code' => 'PROF-TEST',
            'type' => SaleType::PROFORMA->value,
            'sale_date' => now(),
            'client_id' => $client->id,
            'sale_total' => 600000,
            'sale_status' => \App\Enums\SaleStatus::OPENED->value,
        ]);

        $item = $sale->items()->create([
            'product_id' => $product->id,
            'quantity' => 500,
            'unit_price' => 1200,
            'total_price' => 600000,
        ]);

        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'type' => SaleType::PROFORMA->value]);
        $this->assertDatabaseHas('items', ['id' => $item->id, 'loading_id' => null]);

        // 3. Vérifier que le stock du chargement n'a pas bougé
        $this->assertEquals($initialRemaining, $loading->fresh()->remaining_quantity);

        // 4. Test Update
        $item->update(['quantity' => 1000, 'total_price' => 1200000]);
        $sale->update(['sale_total' => 1200000]);

        $this->assertEquals(1200000, $sale->fresh()->sale_total);
        $this->assertEquals($initialRemaining, $loading->fresh()->remaining_quantity);

        // 5. Test Suppression
        $sale->items()->delete();
        $sale->delete();

        $this->assertSoftDeleted($sale);
        $this->assertEquals($initialRemaining, $loading->fresh()->remaining_quantity);
    }

    /** @test */
    public function proforma_items_are_excluded_from_loading_stock_calculations()
    {
        $product = Product::factory()->create();
        $loading = Loading::factory()->create(['quantity' => 5000, 'product_id' => $product->id]);

        // Créer une vente réelle liée au chargement
        $realSale = Sale::factory()->create(['type' => 'Vente chargement']);
        Item::factory()->create([
            'sale_id' => $realSale->id,
            'loading_id' => $loading->id,
            'quantity' => 1000,
        ]);

        $this->assertEquals(4000, $loading->fresh()->remaining_quantity);

        // Créer une proforma avec le même produit
        $proforma = Sale::factory()->create(['type' => SaleType::PROFORMA->value]);
        Item::factory()->create([
            'sale_id' => $proforma->id,
            'product_id' => $product->id,
            'loading_id' => null,
            'quantity' => 2000,
        ]);

        // La quantité restante du chargement doit RESTER à 4000
        $this->assertEquals(4000, $loading->fresh()->remaining_quantity);
    }
}
