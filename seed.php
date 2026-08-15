<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once 'db_connection.php';

$success = 0;
$status = 200;
$msg = "";

try {
    // 1. Disable Foreign Key Checks to safely truncate tables
    mysqli_query($db_conn, "SET FOREIGN_KEY_CHECKS = 0");
    mysqli_query($db_conn, "TRUNCATE TABLE `transaction_details`");
    mysqli_query($db_conn, "TRUNCATE TABLE `transactions`");
    mysqli_query($db_conn, "TRUNCATE TABLE `products`");
    mysqli_query($db_conn, "TRUNCATE TABLE `categories`");
    mysqli_query($db_conn, "TRUNCATE TABLE `settings`");
    mysqli_query($db_conn, "SET FOREIGN_KEY_CHECKS = 1");

    // 2. Insert Categories
    $categories = [
        1 => 'Sembako',
        2 => 'Makanan & Snack',
        3 => 'Minuman',
        4 => 'Sabun & Kebutuhan Mandi',
        5 => 'Bumbu & Bahan Dapur',
        6 => 'Lain-lain'
    ];

    foreach ($categories as $id => $name) {
        $insertCat = mysqli_query($db_conn, "INSERT INTO `categories` (`id`, `name`) VALUES ($id, '$name')");
        if (!$insertCat) {
            throw new Exception("Gagal menyisipkan kategori: " . mysqli_error($db_conn));
        }
    }

    // 3. Insert Products
    // hpp: Harga Pokok Pembelian (modal)
    // price: Harga Jual
    $products = [
        ['sku' => '8998866200225', 'name' => 'Indomie Goreng Spesial', 'hpp' => 2800, 'price' => 3500, 'stock' => 80, 'category_id' => 2, 'unit' => 'pcs'],
        ['sku' => '8998866200218', 'name' => 'Indomie Rasa Ayam Bawang', 'hpp' => 2800, 'price' => 3500, 'stock' => 60, 'category_id' => 2, 'unit' => 'pcs'],
        ['sku' => '8990001103212', 'name' => 'Aqua Botol Air Mineral 600ml', 'hpp' => 2200, 'price' => 3500, 'stock' => 48, 'category_id' => 3, 'unit' => 'pcs'],
        ['sku' => '8990001301229', 'name' => 'Coca-Cola 390ml', 'hpp' => 4200, 'price' => 5500, 'stock' => 24, 'category_id' => 3, 'unit' => 'pcs'],
        ['sku' => '8992696404458', 'name' => 'Teh Botol Sosro Sosro 350ml', 'hpp' => 2500, 'price' => 4000, 'stock' => 36, 'category_id' => 3, 'unit' => 'pcs'],
        ['sku' => '8991234567890', 'name' => 'Beras Pandan Wangi Super 5kg', 'hpp' => 67000, 'price' => 74500, 'stock' => 12, 'category_id' => 1, 'unit' => 'pack'],
        ['sku' => '8990002234123', 'name' => 'Minyak Goreng Bimoli 1L', 'hpp' => 16500, 'price' => 19500, 'stock' => 20, 'category_id' => 1, 'unit' => 'liter'],
        ['sku' => '8993214567890', 'name' => 'Gula Pasir Gulaku Premium 1kg', 'hpp' => 14800, 'price' => 17000, 'stock' => 25, 'category_id' => 1, 'unit' => 'kg'],
        ['sku' => '8999999001234', 'name' => 'Rinso Bubuk Anti Noda 800g', 'hpp' => 17800, 'price' => 21000, 'stock' => 10, 'category_id' => 4, 'unit' => 'pack'],
        ['sku' => '8999999002345', 'name' => 'Pepsodent Pencegah Gigi Berlubang 190g', 'hpp' => 11200, 'price' => 13500, 'stock' => 15, 'category_id' => 4, 'unit' => 'pcs'],
        ['sku' => '8999999003456', 'name' => 'Lifebuoy Sabun Mandi Lemon Fresh 110g', 'hpp' => 3200, 'price' => 4500, 'stock' => 40, 'category_id' => 4, 'unit' => 'pcs'],
        ['sku' => '8990003345123', 'name' => 'Kopi Kapal Api Mix Renteng', 'hpp' => 12500, 'price' => 15000, 'stock' => 15, 'category_id' => 2, 'unit' => 'pack'],
        ['sku' => '8992741987654', 'name' => 'Kecap Manis Bango 550ml', 'hpp' => 21000, 'price' => 24500, 'stock' => 8, 'category_id' => 5, 'unit' => 'pcs'],
        ['sku' => '8992741987600', 'name' => 'Garam Dapur Cap Kapal 250g', 'hpp' => 1500, 'price' => 2500, 'stock' => 30, 'category_id' => 5, 'unit' => 'pcs'],
        ['sku' => '', 'name' => 'Telur Ayam Negeri', 'hpp' => 23500, 'price' => 26000, 'stock' => 20, 'category_id' => 1, 'unit' => 'kg'],
        ['sku' => '', 'name' => 'Gas Elpiji 3kg (Isi Ulang)', 'hpp' => 18000, 'price' => 22000, 'stock' => 10, 'category_id' => 6, 'unit' => 'tabung'],
    ];

    $product_ids = [];
    foreach ($products as $p) {
        $sku = !empty($p['sku']) ? "'" . mysqli_real_escape_string($db_conn, $p['sku']) . "'" : "NULL";
        $name = mysqli_real_escape_string($db_conn, $p['name']);
        $hpp = $p['hpp'];
        $price = $p['price'];
        $stock = $p['stock'];
        $cat_id = $p['category_id'];
        $unit = mysqli_real_escape_string($db_conn, $p['unit']);

        $insertProd = mysqli_query($db_conn, "
            INSERT INTO `products` (`sku`, `name`, `hpp`, `price`, `stock`, `category_id`, `unit`) 
            VALUES ($sku, '$name', $hpp, $price, $stock, $cat_id, '$unit')
        ");
        
        if (!$insertProd) {
            throw new Exception("Gagal menyisipkan produk '$name': " . mysqli_error($db_conn));
        }
        
        // Store product inserted ID and its details for transaction simulation
        $p_id = mysqli_insert_id($db_conn);
        $product_ids[] = [
            'id' => $p_id,
            'name' => $p['name'],
            'hpp' => $hpp,
            'price' => $price,
            'unit' => $p['unit']
        ];
    }

    // 4. Generate Simulation Transactions for the past 7 days
    $payment_methods = ['Tunai', 'QRIS', 'Tunai'];
    
    // Loop through the last 7 days (including today)
    for ($i = 6; $i >= 0; $i--) {
        $date_str = date("Y-m-d", strtotime("-$i days"));
        
        // Randomize number of transactions per day (between 3 and 7)
        $num_transactions = rand(3, 7);
        
        for ($j = 1; $j <= $num_transactions; $j++) {
            $invoice_no = "TRX-" . date("Ymd", strtotime("-$i days")) . "-" . str_pad($j, 3, "0", STR_PAD_LEFT);
            
            // Random hour between 08:00 and 21:00
            $hour = str_pad(rand(8, 21), 2, "0", STR_PAD_LEFT);
            $minute = str_pad(rand(0, 59), 2, "0", STR_PAD_LEFT);
            $second = str_pad(rand(0, 59), 2, "0", STR_PAD_LEFT);
            $created_at = "$date_str $hour:$minute:$second";
            
            // Determine transaction details (buy 1 to 4 distinct items)
            $num_items = rand(1, 4);
            $selected_keys = array_rand($product_ids, $num_items);
            if (!is_array($selected_keys)) {
                $selected_keys = [$selected_keys];
            }
            
            $subtotal = 0.0;
            $items_to_insert = [];
            
            foreach ($selected_keys as $key) {
                $prod = $product_ids[$key];
                
                // Random quantity depending on unit type
                if ($prod['unit'] === 'pcs' || $prod['unit'] === 'sachet') {
                    $qty = rand(1, 6);
                } else if ($prod['unit'] === 'kg') {
                    $qty = rand(1, 3); // 1-3 kg
                } else {
                    $qty = rand(1, 2);
                }
                
                $item_total = $prod['price'] * $qty;
                $subtotal += $item_total;
                
                $items_to_insert[] = [
                    'product_id' => $prod['id'],
                    'product_name' => $prod['name'],
                    'hpp' => $prod['hpp'],
                    'price' => $prod['price'],
                    'qty' => $qty,
                    'total' => $item_total
                ];
            }
            
            // Apply occasional discount (e.g. 10% chance to have a discount between Rp 1,000 and Rp 5,000)
            $discount = 0.0;
            if (rand(1, 10) === 1 && $subtotal > 10000) {
                $discount = rand(1, 5) * 1000;
            }
            
            $total = $subtotal - $discount;
            $payment_method = $payment_methods[array_rand($payment_methods)];
            
            // Calculate paid amount and change
            if ($payment_method === 'QRIS') {
                $paid_amount = $total;
                $change_amount = 0.0;
            } else {
                // For cash, round up payment to next Rp 5,000 or Rp 10,000, or Rp 50,000 / Rp 100,000
                if ($total <= 10000) {
                    $possible_paid = [10000, 20000];
                } else if ($total <= 20000) {
                    $possible_paid = [20000, 50000];
                } else if ($total <= 50000) {
                    $possible_paid = [50000, 100000];
                } else {
                    $possible_paid = [ceil($total / 50000) * 50000, ceil($total / 100000) * 100000];
                }
                $paid_amount = $possible_paid[array_rand($possible_paid)];
                if ($paid_amount < $total) {
                    $paid_amount = $total;
                }
                $change_amount = $paid_amount - $total;
            }
            
            // Insert into transactions table
            $insertTrx = mysqli_query($db_conn, "
                INSERT INTO `transactions` (`invoice_no`, `subtotal`, `discount`, `total`, `paid_amount`, `change_amount`, `payment_method`, `created_at`) 
                VALUES ('$invoice_no', $subtotal, $discount, $total, $paid_amount, $change_amount, '$payment_method', '$created_at')
            ");
            
            if (!$insertTrx) {
                throw new Exception("Gagal menyisipkan transaksi '$invoice_no': " . mysqli_error($db_conn));
            }
            
            $transaction_id = mysqli_insert_id($db_conn);
            
            // Insert items into transaction_details table
            foreach ($items_to_insert as $item) {
                $p_id = $item['product_id'];
                $p_name = mysqli_real_escape_string($db_conn, $item['product_name']);
                $hpp = $item['hpp'];
                $price = $item['price'];
                $qty = $item['qty'];
                $item_total = $item['total'];
                
                $insertDetail = mysqli_query($db_conn, "
                    INSERT INTO `transaction_details` (`transaction_id`, `product_id`, `product_name`, `hpp`, `price`, `qty`, `total`) 
                    VALUES ($transaction_id, $p_id, '$p_name', $hpp, $price, $qty, $item_total)
                ");
                
                if (!$insertDetail) {
                    throw new Exception("Gagal menyisipkan detail transaksi untuk '$invoice_no': " . mysqli_error($db_conn));
                }
                
                // Reduce the product stock by the purchased qty to make it realistic
                mysqli_query($db_conn, "UPDATE `products` SET `stock` = `stock` - $qty WHERE `id` = $p_id");
            }
        }
    }

    // 5. Insert Settings
    $settings = [
        'store_name' => 'Warung Twins',
        'store_address' => 'Jl. Raya Kebon Jeruk No. 12, Jakarta',
        'store_phone' => '081234567890',
        'logo_path' => '',
        'is_tax_enabled' => '1',
        'tax_rate' => '11.0',
        'currency' => 'Rp',
        'payment_method_cash' => '1',
        'payment_method_qris' => '1',
        'payment_method_transfer' => '0',
        'payment_method_debit' => '0',
        'is_cash_rounding_enabled' => '0',
        'cash_rounding_type' => '00 - Ratusan',
        'cash_rounding_value' => '60'
    ];

    foreach ($settings as $key => $val) {
        $insertSet = mysqli_query($db_conn, "INSERT INTO `settings` (`key_name`, `key_value`) VALUES ('$key', '$val')");
        if (!$insertSet) {
            throw new Exception("Gagal menyisipkan setting '$key': " . mysqli_error($db_conn));
        }
    }

    $success = 1;
    $status = 200;
    $msg = "Seeder Berhasil: Database berhasil diisi dengan data simulasi warung/toko kelontong siap pakai beserta riwayat transaksi 7 hari terakhir.";

} catch (Exception $e) {
    $success = 0;
    $status = 500;
    $msg = "Error Seeder: " . $e->getMessage();
}

http_response_code($status);
echo json_encode([
    "success" => $success,
    "status" => $status,
    "msg" => $msg
]);
?>
