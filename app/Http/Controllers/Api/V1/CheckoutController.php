<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validasi data checkout
        $data = $request->validate([
            'recipient_name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'address' => 'required|string',
            'shipping_service_id' => 'required|exists:shipping_services,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        // 2. Proses checkout menggunakan database transaction
        $orderId = DB::transaction(function () use ($data, $request) {

            // Ambil layanan pengiriman
            $shipping = DB::table('shipping_services')
                ->where('id', $data['shipping_service_id'])
                ->lockForUpdate()
                ->first();

            if (!$shipping || !$shipping->is_active) {
                throw ValidationException::withMessages([
                    'shipping_service_id' => 'Layanan pengiriman tidak tersedia.',
                ]);
            }

            // Hitung total jumlah produk
            $quantities = [];

            foreach ($data['items'] as $item) {
                $id = $item['product_id'];

                $quantities[$id] = ($quantities[$id] ?? 0)
                    + $item['quantity'];
            }

            // Periksa stok semua produk
            $products = [];
            $subtotal = 0;

            foreach ($quantities as $productId => $quantity) {
                $product = DB::table('products')
                    ->where('id', $productId)
                    ->lockForUpdate()
                    ->first();

                if (!$product || !$product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'Produk tidak tersedia.',
                    ]);
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok produk tidak mencukupi.',
                    ]);
                }

                $products[$productId] = $product;
                $subtotal += $product->price * $quantity;
            }

            // 3. Simpan pesanan
            $orderCode = 'ORD-' . now()->format('YmdHis')
                . '-' . Str::upper(Str::random(5));

            $shippingCost = $shipping->cost;

            $orderId = DB::table('orders')->insertGetId([
                'code' => $orderCode,
                'user_id' => $request->user()->id,
                'shipping_service_id' => $shipping->id,
                'recipient_name' => $data['recipient_name'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'shipping_courier' => $shipping->courier,
                'shipping_service' => $shipping->service,
                'shipping_eta' => $shipping->eta,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'grand_total' => $subtotal + $shippingCost,
                'status' => 'pending',
                'ordered_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 4. Simpan detail pesanan dan kurangi stok
            foreach ($quantities as $productId => $quantity) {
                $product = $products[$productId];
                $itemSubtotal = $product->price * $quantity;

                DB::table('order_items')->insert([
                    'order_id' => $orderId,
                    'product_id' => $productId,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $quantity,
                    'subtotal' => $itemSubtotal,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Kurangi stok produk
                DB::table('products')
                    ->where('id', $productId)
                    ->decrement('stock', $quantity);

                // 5. Catat pergerakan stok
                DB::table('stock_movements')->insert([
                    'product_id' => $productId,
                    'user_id' => $request->user()->id,
                    'type' => 'OUT',
                    'quantity' => $quantity,
                    'unit_cost' => $product->price,
                    'reference' => $orderCode,
                    'note' => 'Checkout pesanan',
                    'movement_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $orderId;
        });

        // 6. Kirim response berhasil
        $order = DB::table('orders')
            ->where('id', $orderId)
            ->first();

        return response()->json([
            'message' => 'Checkout berhasil.',
            'data' => $order,
        ], 201);
    }
}
