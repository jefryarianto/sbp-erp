@extends('layouts.admin')

@section('title', 'Detail Purchase Requisition')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Detail PR {{ $requisition->document_number }}</h1>
            <p class="text-gray-500">Proyek: {{ $requisition->project?->name }}</p>
        </div>
        <a href="{{ route('admin.procurement.requisitions.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Kembali ke daftar</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 bg-white rounded-lg shadow p-4">
            <h2 class="text-lg font-semibold mb-3">Informasi Dokumen</h2>
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                <div><dt class="text-gray-500">Status</dt><dd><x-status-badge :status="$requisition->status" /></dd></div>
                <div><dt class="text-gray-500">Requester</dt><dd>{{ $requisition->requester?->name ?? '-' }}</dd></div>
                <div><dt class="text-gray-500">Tanggal Buat</dt><dd>{{ $requisition->created_at?->format('d F Y H:i') }}</dd></div>
                <div><dt class="text-gray-500">Catatan</dt><dd>{{ $requisition->notes ?: '-' }}</dd></div>
            </dl>
        </div>
        <div>
            @include('admin.procurement.partials.timeline', ['document' => $requisition, 'documentType' => 'requisition'])
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <h2 class="text-lg font-semibold mb-3">Item Requisition</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-3 py-2 text-left">Material</th>
                        <th class="px-3 py-2 text-right">Requested</th>
                        <th class="px-3 py-2 text-right">Ordered</th>
                        <th class="px-3 py-2 text-left">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($requisition->items as $item)
                        <tr>
                            <td class="px-3 py-2">{{ $item->material?->name ?? '-' }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format((float) $item->quantity_requested, 2, '.', ',') }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format((float) $item->quantity_ordered, 2, '.', ',') }}</td>
                            <td class="px-3 py-2">{{ $item->notes ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-4">
        <h2 class="text-lg font-semibold mb-3">Purchase Order Terkait</h2>
        @if($requisition->purchaseOrders->isEmpty())
            <p class="text-sm text-gray-500">Belum ada PO dari PR ini.</p>
        @else
            <ul class="space-y-2 text-sm">
                @foreach($requisition->purchaseOrders as $order)
                    <li>
                        <a class="text-blue-600 hover:text-blue-800" href="{{ route('admin.procurement.orders.show', $order) }}">
                            {{ $order->document_number }} - {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
