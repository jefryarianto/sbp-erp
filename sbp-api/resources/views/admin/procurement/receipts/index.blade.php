@extends('layouts.admin')

@section('title', 'Procurement - Goods Receipts')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Goods Receipts</h1>
        <p class="text-gray-500 mt-1">Daftar dokumen penerimaan barang dan integrasi stok</p>
    </div>

    @include('admin.procurement.partials.filter_form', [
        'action' => route('admin.procurement.receipts.index'),
        'statuses' => $statuses,
        'projects' => $projects,
        'vendors' => $vendors,
        'showVendor' => true,
    ])

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Nomor</th>
                    <th class="px-4 py-3 text-left">Proyek</th>
                    <th class="px-4 py-3 text-left">PO</th>
                    <th class="px-4 py-3 text-left">Vendor</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Tanggal Terima</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($receipts as $receipt)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $receipt->document_number }}</td>
                        <td class="px-4 py-3">{{ $receipt->project?->name }}</td>
                        <td class="px-4 py-3">{{ $receipt->purchaseOrder?->document_number ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $receipt->purchaseOrder?->vendor?->name ?? '-' }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$receipt->status" /></td>
                        <td class="px-4 py-3">{{ $receipt->receipt_date?->format('d F Y') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a class="text-blue-600 hover:text-blue-800" href="{{ route('admin.procurement.receipts.show', $receipt) }}">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">Belum ada goods receipt.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($receipts->hasPages())
        <div class="mt-4">{{ $receipts->links() }}</div>
    @endif
@endsection
