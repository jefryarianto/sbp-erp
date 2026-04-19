@extends('layouts.admin')

@section('title', 'Detail Purchase Order')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Detail PO {{ $order->document_number }}</h1>
            <p class="text-gray-500">Proyek: {{ $order->project?->name }}</p>
        </div>
        <a href="{{ route('admin.procurement.orders.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Kembali ke daftar</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 bg-white rounded-lg shadow p-4">
            <h2 class="text-lg font-semibold mb-3">Informasi Dokumen</h2>
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                <div><dt class="text-gray-500">Status</dt><dd><x-status-badge :status="$order->status" /></dd></div>
                <div><dt class="text-gray-500">Vendor</dt><dd>{{ $order->vendor?->name ?? '-' }}</dd></div>
                <div><dt class="text-gray-500">Order Date</dt><dd>{{ $order->order_date?->format('d F Y') }}</dd></div>
                <div><dt class="text-gray-500">Total Amount</dt><dd>{{ number_format((float) $order->total_amount, 2, '.', ',') }}</dd></div>
                <div><dt class="text-gray-500">Requisition Source</dt>
                    <dd>
                        @if($order->purchaseRequisition)
                            <a class="text-blue-600 hover:text-blue-800" href="{{ route('admin.procurement.requisitions.show', $order->purchaseRequisition) }}">
                                {{ $order->purchaseRequisition->document_number }}
                            </a>
                        @else
                            -
                        @endif
                    </dd>
                </div>
                <div><dt class="text-gray-500">Catatan</dt><dd>{{ $order->notes ?: '-' }}</dd></div>
            </dl>
        </div>
        <div>
            @include('admin.procurement.partials.timeline', ['document' => $order, 'documentType' => 'order'])
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <h2 class="text-lg font-semibold mb-3">Item Purchase Order</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-3 py-2 text-left">Material</th>
                        <th class="px-3 py-2 text-right">Ordered</th>
                        <th class="px-3 py-2 text-right">Received</th>
                        <th class="px-3 py-2 text-right">Unit Price</th>
                        <th class="px-3 py-2 text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($order->items as $item)
                        <tr>
                            <td class="px-3 py-2">{{ $item->material?->name ?? '-' }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format((float) $item->quantity_ordered, 2, '.', ',') }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format((float) $item->quantity_received, 2, '.', ',') }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format((float) $item->unit_price, 2, '.', ',') }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format((float) $item->line_total, 2, '.', ',') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-4">
        <h2 class="text-lg font-semibold mb-3">Goods Receipt Terkait</h2>
        @if($order->goodsReceipts->isEmpty())
            <p class="text-sm text-gray-500">Belum ada goods receipt untuk PO ini.</p>
        @else
            <ul class="space-y-2 text-sm">
                @foreach($order->goodsReceipts as $receipt)
                    <li>
                        <a class="text-blue-600 hover:text-blue-800" href="{{ route('admin.procurement.receipts.show', $receipt) }}">
                            {{ $receipt->document_number }} - {{ ucfirst(str_replace('_', ' ', $receipt->status)) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
