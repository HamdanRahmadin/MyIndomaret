<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\Product;
use Livewire\Livewire;
use App\Livewire\Pos\PosConsole;

class BarcodeScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_to_cart_by_barcode_succeeds()
    {
        // 1. Create a cashier user
        $kasir = User::create([
            'email' => 'kasir@indomaret.test',
            'username' => 'kasir',
            'password' => bcrypt('password'),
            'role' => 'kasir',
            'status' => 'active',
        ]);

        // 2. Create product with barcode
        $category = Category::create(['name' => 'Makanan']);
        $supplier = Supplier::create(['name' => 'PT Supplier']);
        
        $product = Product::create([
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'barcode' => '8998866200225',
            'sku' => 'PRD-TEST-BARCODE',
            'name' => 'Indomie Goreng',
            'harga_beli' => 2000,
            'harga_jual' => 3000,
            'stok' => 10,
            'stok_minimum' => 2,
        ]);

        // 3. Act as Kasir and run Livewire POS Component
        $this->actingAs($kasir);

        // Open shift session first
        Livewire::test(PosConsole::class)
            ->set('kas_awal_input', 100000)
            ->call('bukaShift');

        // Test addToCartByBarcode and check cart values and dispatched event
        Livewire::test(PosConsole::class)
            ->call('addToCartByBarcode', '8998866200225')
            ->assertSet('cart.' . $product->id . '.qty', 1)
            ->assertSet('cart.' . $product->id . '.name', 'Indomie Goreng')
            ->assertDispatched('scanner-success');
    }

    public function test_add_to_cart_by_barcode_fails_for_non_existent_product()
    {
        $kasir = User::create([
            'email' => 'kasir@indomaret.test',
            'username' => 'kasir',
            'password' => bcrypt('password'),
            'role' => 'kasir',
            'status' => 'active',
        ]);

        $this->actingAs($kasir);

        // Open shift session first
        Livewire::test(PosConsole::class)
            ->set('kas_awal_input', 100000)
            ->call('bukaShift');

        // Test with invalid barcode
        Livewire::test(PosConsole::class)
            ->call('addToCartByBarcode', '9999999999999')
            ->assertDispatched('scanner-error');
    }
}
