<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\CashierSession;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\StockMutationLog;
use Livewire\Livewire;
use App\Livewire\Pos\PosConsole;

class PosTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_transaction_checkout_succeeds_and_updates_stock_atomically()
    {
        // 1. Create a cashier user
        $kasir = User::create([
            'email' => 'kasir@indomaret.test',
            'username' => 'kasir',
            'password' => bcrypt('password'),
            'role' => 'kasir',
            'status' => 'active',
        ]);

        // 2. Create products
        $category = Category::create(['name' => 'Makanan']);
        $supplier = Supplier::create(['name' => 'PT Supplier']);
        
        $product = Product::create([
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'barcode' => '12345678',
            'sku' => 'PRD-TEST',
            'name' => 'Produk Test',
            'harga_beli' => 1000,
            'harga_jual' => 1500,
            'stok' => 50,
            'stok_minimum' => 5,
        ]);

        // 3. Act as Kasir and run Livewire POS Component
        $this->actingAs($kasir);

        // Open shift session first
        Livewire::test(PosConsole::class)
            ->set('kas_awal_input', 100000)
            ->call('bukaShift')
            ->assertSet('activeSession.kas_awal', 100000)
            ->assertSet('activeSession.status', 'open');

        // Retrieve active session
        $activeSession = CashierSession::where('user_id', $kasir->id)->where('status', 'open')->first();
        $this->assertNotNull($activeSession);

        // Run transaction: add to cart, set discount, input cash, checkout
        Livewire::test(PosConsole::class)
            ->call('addToCart', $product->id)
            ->assertSet('cart.' . $product->id . '.qty', 1)
            ->set('diskon_input', 200) // 200 Rp discount
            ->set('nominal_bayar', 2000) // customer pays with 2000 Rp
            ->call('checkout')
            ->assertHasNoErrors()
            ->assertSet('showReceiptModal', true);

        // 4. Verify Database results
        $this->assertDatabaseCount('transactions', 1);
        
        $transaction = Transaction::first();
        $this->assertEquals(1500, $transaction->subtotal);
        $this->assertEquals(200, $transaction->diskon);
        $this->assertEquals(1300, $transaction->total_bayar); // 1500 - 200 = 1300
        $this->assertEquals(2000, $transaction->nominal_bayar);
        $this->assertEquals(700, $transaction->kembalian); // 2000 - 1300 = 700

        // Verify items snapshots
        $this->assertDatabaseCount('transaction_items', 1);
        $item = TransactionItem::first();
        $this->assertEquals($product->id, $item->product_id);
        $this->assertEquals(1000, $item->harga_beli_snapshot);
        $this->assertEquals(1500, $item->harga_jual_snapshot);
        $this->assertEquals(1, $item->quantity);

        // Verify product stock is reduced (50 - 1 = 49)
        $product->refresh();
        $this->assertEquals(49, $product->stok);

        // Verify stock mutation logs
        $this->assertDatabaseCount('stock_mutation_logs', 1);
        $log = StockMutationLog::first();
        $this->assertEquals($product->id, $log->product_id);
        $this->assertEquals(50, $log->stok_awal);
        $this->assertEquals(-1, $log->jumlah_perubahan);
        $this->assertEquals(49, $log->stok_akhir);
        $this->assertEquals('penjualan', $log->tipe_kejadian);
        $this->assertEquals($transaction->id, $log->referensi_id);
        $this->assertEquals($kasir->id, $log->user_id);
    }
}
