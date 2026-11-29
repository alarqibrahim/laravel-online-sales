<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    /**
     * Menampilkan daftar pesanan milik pelanggan
     */
    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->latest('ordered_at')
            ->paginate(10);

        return view('orders.index', [
            'orders' => $orders,
        ]);
    }

    /**
     * Menampilkan detail pesanan pelanggan
     */
    public function show(Request $request, Order $order): View
    {
        // Memastikan pesanan hanya dapat dilihat pemiliknya
        abort_unless(
            $order->user_id === $request->user()->id,
            403
        );

        // Memuat detail item pesanan
        $order->load('items');

        return view('orders.show', [
            'order' => $order,
        ]);
    }
}
