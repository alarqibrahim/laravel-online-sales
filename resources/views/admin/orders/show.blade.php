@extends('layouts.admin')

@section('title', 'Detail Pesanan ' . $order->code)

@section('content')
    <div class="container">
        <h1>Detail Pesanan {{ $order->code }}</h1>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        {{-- Informasi Pesanan --}}
        <div class="card">
            <h3>Informasi Pesanan</h3>

            <p>
                Status:
                <strong>{{ strtoupper($order->status) }}</strong>
            </p>

            <p>
                Pelanggan:
                {{ $order->user->name ?? '-' }}
            </p>

            <p>
                Penerima:
                {{ $order->recipient_name }}
            </p>

            <p>
                Nomor Telepon:
                {{ $order->phone }}
            </p>

            <p>
                Alamat:
                {{ $order->address }}
            </p>

            <p>
                Pengiriman:
                {{ $order->shipping_courier }}
                {{ $order->shipping_service }}
                @if (!empty($order->shipping_eta))
                    - {{ $order->shipping_eta }}
                @endif
            </p>

            <p>
                Tanggal Pesanan:
                {{ $order->ordered_at
                    ? $order->ordered_at->format('d-m-Y H:i')
                    : '-' }}
            </p>
        </div>

        {{-- Detail Produk --}}
        <h3>Produk yang Dipesan</h3>

        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td>Rp{{ number_format($item->price, 2, ',', '.') }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>Rp{{ number_format($item->subtotal, 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">Belum ada detail produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Ringkasan Pembayaran --}}
        <div class="card" style="margin-top: 16px;">
            <h3>Ringkasan Pembayaran</h3>

            <p>
                Subtotal:
                Rp{{ number_format($order->subtotal, 2, ',', '.') }}
            </p>

            <p>
                Ongkos Kirim:
                Rp{{ number_format($order->shipping_cost, 2, ',', '.') }}
            </p>

            <hr>

            <h3>
                Total Pembayaran:
                Rp{{ number_format($order->grand_total, 2, ',', '.') }}
            </h3>
        </div>

         {{-- Aksi Admin --}}
        <div class="card" style="margin-top: 16px;">
            <h3>Aksi Pesanan</h3>

            <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
                {{-- 1. Validasi Pesanan (pending -> confirmed) --}}
                @if ($order->status === 'pending')
                    <form action="{{ route('admin.orders.confirm', $order) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn">Validasi Pesanan</button>
                    </form>
                @endif

                {{-- 2. Ubah Status Berurutan (confirmed -> processed -> shipped -> completed) --}}
                @php
                    $nextStatuses = match ($order->status) {
                        'confirmed' => ['processed' => 'Proses Pesanan (Processed)'],
                        'processed' => ['shipped' => 'Kirim Pesanan (Shipped)'],
                        'shipped' => ['completed' => 'Selesaikan Pesanan (Completed)'],
                        default => [],
                    };
                @endphp

                @if (!empty($nextStatuses))
                    <form action="{{ route('admin.orders.status', $order) }}" method="POST" style="display: flex; gap: 8px; align-items: center;">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="input" style="max-width: 240px;">
                            @foreach ($nextStatuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn">Update Status</button>
                    </form>
                @endif

                {{-- 3. Batalkan Pesanan (pending / confirmed) --}}
                @if (in_array($order->status, ['pending', 'confirmed'], true))
                    <form action="{{ route('admin.orders.cancel', $order) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn">Batalkan Pesanan</button>
                    </form>
                @endif

                @if ($order->status !== 'pending' && empty($nextStatuses) && !in_array($order->status, ['pending', 'confirmed'], true))
                    <span>Tidak ada aksi lanjutan untuk status {{ strtoupper($order->status) }}.</span>
                @endif
            </div>
        </div>

        {{-- Tombol Kembali --}}
        <div style="margin-top: 18px;">
            <a href="{{ route('admin.orders.index') }}" class="btn">
                Kembali ke Daftar Transaksi
            </a>
        </div>
    </div>
@endsection