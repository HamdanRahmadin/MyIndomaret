<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\CashierSession;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\StockMutationLog;
use App\Models\StockIn;
use App\Models\StockInItem;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Users
        $admin = User::create([
            'email' => 'admin@indomaret.test',
            'username' => 'admin',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $kasir1 = User::create([
            'email' => 'kasir1@indomaret.test',
            'username' => 'kasir1',
            'password' => Hash::make('password'),
            'role' => 'kasir',
            'status' => 'active',
        ]);

        $kasir2 = User::create([
            'email' => 'kasir2@indomaret.test',
            'username' => 'kasir2',
            'password' => Hash::make('password'),
            'role' => 'kasir',
            'status' => 'active',
        ]);

        $manager = User::create([
            'email' => 'manager@indomaret.test',
            'username' => 'manager',
            'password' => Hash::make('password'),
            'role' => 'manager',
            'status' => 'active',
        ]);

        // 2. Categories
        $catFood = Category::create(['name' => 'Makanan']);
        $catDrink = Category::create(['name' => 'Minuman']);
        $catHousehold = Category::create(['name' => 'Kebutuhan Rumah Tangga']);
        $catHealth = Category::create(['name' => 'Kesehatan']);

        // 3. Suppliers
        $supIndomarco = Supplier::create([
            'name' => 'PT Indomarco Prismatama',
            'kontak_person' => 'Budi Utomo',
            'telepon' => '081234567890',
            'alamat' => 'Kawasan Industri Ancol, Jakarta Utara'
        ]);

        $supUnilever = Supplier::create([
            'name' => 'PT Unilever Indonesia Tbk',
            'kontak_person' => 'Rudi Hermawan',
            'telepon' => '081298765432',
            'alamat' => 'BSD City, Tangerang'
        ]);

        $supNestle = Supplier::create([
            'name' => 'PT Nestle Indonesia',
            'kontak_person' => 'Ani Wijaya',
            'telepon' => '081122334455',
            'alamat' => 'Kawasan Industri Suryacipta, Karawang'
        ]);

        // 4. Products
        $p1 = Product::create([
            'category_id' => $catFood->id,
            'supplier_id' => $supIndomarco->id,
            'barcode' => '8998866200225',
            'sku' => 'PRD-0001',
            'name' => 'Indomie Goreng Spesial',
            'description' => 'Mi instan goreng rasa spesial',
            'harga_beli' => 2500,
            'harga_jual' => 3500,
            'stok' => 150,
            'stok_minimum' => 15,
        ]);

        $p2 = Product::create([
            'category_id' => $catDrink->id,
            'supplier_id' => $supIndomarco->id,
            'barcode' => '8886008101053',
            'sku' => 'PRD-0002',
            'name' => 'Aqua Botol 600ml',
            'description' => 'Air mineral kemasan botol',
            'harga_beli' => 2000,
            'harga_jual' => 3500,
            'stok' => 200,
            'stok_minimum' => 20,
        ]);

        $p3 = Product::create([
            'category_id' => $catHousehold->id,
            'supplier_id' => $supUnilever->id,
            'barcode' => '8999999056265',
            'sku' => 'PRD-0003',
            'name' => 'Pepsodent Pencegah Gigi Berlubang 190g',
            'description' => 'Pasta gigi pencegah gigi berlubang',
            'harga_beli' => 10000,
            'harga_jual' => 14500,
            'stok' => 50,
            'stok_minimum' => 5,
        ]);

        $p4 = Product::create([
            'category_id' => $catHousehold->id,
            'supplier_id' => $supUnilever->id,
            'barcode' => '8999999052069',
            'sku' => 'PRD-0004',
            'name' => 'Lifebuoy Sabun Cair Refill 450ml',
            'description' => 'Sabun mandi cair refill kemasan 450ml',
            'harga_beli' => 18000,
            'harga_jual' => 24000,
            'stok' => 40,
            'stok_minimum' => 8,
        ]);

        $p5 = Product::create([
            'category_id' => $catDrink->id,
            'supplier_id' => $supNestle->id,
            'barcode' => '8992753010411',
            'sku' => 'PRD-0005',
            'name' => 'Milo UHT Kotak 190ml',
            'description' => 'Minuman cokelat bergizi kemasan kotak',
            'harga_beli' => 4000,
            'harga_jual' => 5500,
            'stok' => 80,
            'stok_minimum' => 10,
        ]);

        $p6 = Product::create([
            'category_id' => $catDrink->id,
            'supplier_id' => $supIndomarco->id,
            'barcode' => '8886000100221',
            'sku' => 'PRD-0006',
            'name' => 'Coca Cola Can 330ml',
            'description' => 'Minuman bersoda kemasan kaleng',
            'harga_beli' => 3500,
            'harga_jual' => 5000,
            'stok' => 4,
            'stok_minimum' => 10,
        ]);

        // Stock Mutation Logs for initial stocks
        $products = [$p1, $p2, $p3, $p4, $p5, $p6];
        foreach ($products as $p) {
            StockMutationLog::create([
                'product_id' => $p->id,
                'stok_awal' => 0,
                'jumlah_perubahan' => $p->stok,
                'stok_akhir' => $p->stok,
                'tipe_kejadian' => 'barang_masuk',
                'referensi_id' => null,
                'user_id' => $admin->id,
                'created_at' => Carbon::now()->subDays(5),
            ]);
        }

        // 5. Shift & Cashier Session
        // Cashier session on yesterday
        $sessionYesterday = CashierSession::create([
            'user_id' => $kasir1->id,
            'waktu_buka' => Carbon::now()->subDay()->setTime(8, 0, 0),
            'waktu_tutup' => Carbon::now()->subDay()->setTime(17, 0, 0),
            'kas_awal' => 200000.00,
            'kas_akhir' => 495000.00,
            'total_penjualan_sistem' => 295000.00,
            'selisih' => 0.00,
            'status' => 'closed',
            'created_at' => Carbon::now()->subDay(),
        ]);

        // Cashier session today (still open)
        $sessionToday = CashierSession::create([
            'user_id' => $kasir1->id,
            'waktu_buka' => Carbon::now()->setTime(8, 0, 0),
            'kas_awal' => 200000.00,
            'status' => 'open',
            'created_at' => Carbon::now(),
        ]);

        // 6. Transactions
        // Yesterday's transaction 1
        $t1 = Transaction::create([
            'cashier_session_id' => $sessionYesterday->id,
            'user_id' => $kasir1->id,
            'invoice_number' => 'INV-20260606-0001',
            'subtotal' => 120000.00,
            'diskon' => 10000.00,
            'total_bayar' => 110000.00,
            'nominal_bayar' => 150000.00,
            'kembalian' => 40000.00,
            'metode_pembayaran' => 'tunai',
            'created_at' => Carbon::now()->subDay()->setTime(10, 15, 0),
        ]);

        TransactionItem::create([
            'transaction_id' => $t1->id,
            'product_id' => $p3->id, // Pepsodent, jual 14500, beli 10000
            'harga_beli_snapshot' => $p3->harga_beli,
            'harga_jual_snapshot' => $p3->harga_jual,
            'quantity' => 2,
            'subtotal' => 29000.00,
        ]);

        TransactionItem::create([
            'transaction_id' => $t1->id,
            'product_id' => $p4->id, // Lifebuoy, jual 24000, beli 18000
            'harga_beli_snapshot' => $p4->harga_beli,
            'harga_jual_snapshot' => $p4->harga_jual,
            'quantity' => 3,
            'subtotal' => 72000.00,
        ]);

        TransactionItem::create([
            'transaction_id' => $t1->id,
            'product_id' => $p5->id, // Milo, jual 5500, beli 4000
            'harga_beli_snapshot' => $p5->harga_beli,
            'harga_jual_snapshot' => $p5->harga_jual,
            'quantity' => 3,
            'subtotal' => 165000.00,
            'subtotal' => 19000.00, // Adjusted subtotal to match
        ]);

        // Fix totals: Let's adjust transaction items to match subtotal 120000.00
        // Pepsodent: 2 * 14500 = 29000
        // Lifebuoy: 3 * 24000 = 72000
        // Milo: 3 * 5500 = 16500 (Total 117500.00)
        // Let's just create consistent items:
        // Lifebuoy (24000) * 5 = 120000.00
        $t1->items()->delete();
        TransactionItem::create([
            'transaction_id' => $t1->id,
            'product_id' => $p4->id,
            'harga_beli_snapshot' => 18000,
            'harga_jual_snapshot' => 24000,
            'quantity' => 5,
            'subtotal' => 120000.00,
        ]);

        // Yesterday's transaction 2 (QRIS)
        $t2 = Transaction::create([
            'cashier_session_id' => $sessionYesterday->id,
            'user_id' => $kasir1->id,
            'invoice_number' => 'INV-20260606-0002',
            'subtotal' => 175000.00,
            'diskon' => 0.00,
            'total_bayar' => 175000.00,
            'nominal_bayar' => 175000.00,
            'kembalian' => 0.00,
            'metode_pembayaran' => 'qris',
            'created_at' => Carbon::now()->subDay()->setTime(14, 30, 0),
        ]);

        TransactionItem::create([
            'transaction_id' => $t2->id,
            'product_id' => $p1->id, // Indomie, jual 3500 * 50 = 175000
            'harga_beli_snapshot' => 2500,
            'harga_jual_snapshot' => 3500,
            'quantity' => 50,
            'subtotal' => 175000.00,
        ]);

        // Log stock mutations for yesterday's transactions
        StockMutationLog::create([
            'product_id' => $p4->id,
            'stok_awal' => $p4->stok + 5,
            'jumlah_perubahan' => -5,
            'stok_akhir' => $p4->stok,
            'tipe_kejadian' => 'penjualan',
            'referensi_id' => $t1->id,
            'user_id' => $kasir1->id,
            'created_at' => Carbon::now()->subDay()->setTime(10, 15, 0),
        ]);

        StockMutationLog::create([
            'product_id' => $p1->id,
            'stok_awal' => $p1->stok + 50,
            'jumlah_perubahan' => -50,
            'stok_akhir' => $p1->stok,
            'tipe_kejadian' => 'penjualan',
            'referensi_id' => $t2->id,
            'user_id' => $kasir1->id,
            'created_at' => Carbon::now()->subDay()->setTime(14, 30, 0),
        ]);

        // Today's transaction (Tunai)
        $t3 = Transaction::create([
            'cashier_session_id' => $sessionToday->id,
            'user_id' => $kasir1->id,
            'invoice_number' => 'INV-20260607-0001',
            'subtotal' => 38500.00,
            'diskon' => 3500.00, // 3500 discount
            'total_bayar' => 35000.00,
            'nominal_bayar' => 50000.00,
            'kembalian' => 15000.00,
            'metode_pembayaran' => 'tunai',
            'created_at' => Carbon::now()->setTime(11, 0, 0),
        ]);

        TransactionItem::create([
            'transaction_id' => $t3->id,
            'product_id' => $p2->id, // Aqua, jual 3500 * 11 = 38500
            'harga_beli_snapshot' => 2000,
            'harga_jual_snapshot' => 3500,
            'quantity' => 11,
            'subtotal' => 38500.00,
        ]);

        StockMutationLog::create([
            'product_id' => $p2->id,
            'stok_awal' => $p2->stok + 11,
            'jumlah_perubahan' => -11,
            'stok_akhir' => $p2->stok,
            'tipe_kejadian' => 'penjualan',
            'referensi_id' => $t3->id,
            'user_id' => $kasir1->id,
            'created_at' => Carbon::now()->setTime(11, 0, 0),
        ]);

        // 7. Settings
        Setting::create(['key' => 'scanner_fps', 'value' => '20']);
        Setting::create(['key' => 'scanner_box_width', 'value' => '400']);
        Setting::create(['key' => 'scanner_box_height', 'value' => '200']);
        Setting::create(['key' => 'scanner_cooldown', 'value' => '3000']);
        Setting::create(['key' => 'scanner_beep', 'value' => '1']);
        Setting::create(['key' => 'allow_username_login', 'value' => '1']);
    }
}

