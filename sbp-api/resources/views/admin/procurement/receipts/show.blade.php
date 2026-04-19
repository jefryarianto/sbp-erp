@extends('layouts.admin')

@section('title', 'Detail Goods Receipt')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Detail GR {{ $receipt->document_number }}</h1>
            <p class="text-gray-500">Proyek: {{ $receipt->project?->name }}</p>
        </div>
        <a href="{{ route('admin.procurement.receipts.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Kembali ke daftar</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 bg-white rounded-lg shadow p-4">
            <h2 class="text-lg font-semibold mb-3">Informasi Dokumen</h2>
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                <div><dt class="text-gray-500">Status</dt><dd><x-status-badge :status="$receipt->status" /></dd></div>
                <div><dt class="text-gray-500">Receiver</dt><dd>{{ $receipt->receiver?->name ?? '-' }}</dd></div>
                <div><dt class="text-gray-500">Receipt Date</dt><dd>{{ $receipt->receipt_date?->format('d F Y') }}</dd></div>
                <div><dt class="text-gray-500">PO</dt>
                    <dd>
                        @if($receipt->purchaseOrder)
                            <a class="text-blue-600 hover:text-blue-800" href="{{ route('admin.procurement.orders.show', $receipt->purchaseOrder) }}">
                                {{ $receipt->purchaseOrder->document_number }}
                            </a>
                        @else
                            -
                        @endif
                    </dd>
                </div>
                <div><dt class="text-gray-500">Source PR</dt>
                    <dd>
                        @if($receipt->purchaseOrder?->purchaseRequisition)
                            <a class="text-blue-600 hover:text-blue-800" href="{{ route('admin.procurement.requisitions.show', $receipt->purchaseOrder->purchaseRequisition) }}">
                                {{ $receipt->purchaseOrder->purchaseRequisition->document_number }}
                            </a>
                        @else
                            -
                        @endif
                    </dd>
                </div>
                <div><dt class="text-gray-500">Catatan</dt><dd>{{ $receipt->notes ?: '-' }}</dd></div>
            </dl>
        </div>
        <div>
            @include('admin.procurement.partials.timeline', ['document' => $receipt, 'documentType' => 'receipt'])
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <h2 class="text-lg font-semibold mb-3">Item Receipt</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-3 py-2 text-left">Material</th>
                        <th class="px-3 py-2 text-right">Quantity Received</th>
                        <th class="px-3 py-2 text-left">Condition</th>
                        <th class="px-3 py-2 text-left">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($receipt->items as $item)
                        <tr>
                            <td class="px-3 py-2">{{ $item->material?->name ?? '-' }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format((float) $item->quantity_received, 2, '.', ',') }}</td>
                            <td class="px-3 py-2">{{ ucfirst($item->condition) }}</td>
                            <td class="px-3 py-2">{{ $item->notes ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @include('admin.procurement.partials.stock_mutations', ['mutations' => $mutations])
@endsection
