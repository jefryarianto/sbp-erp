@extends('layouts.admin')

@section('title', 'Procurement - Purchase Orders')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Purchase Orders</h1>
        <p class="text-gray-500 mt-1">Daftar dokumen PO lintas proyek dan vendor</p>
    </div>

    @include('admin.procurement.partials.filter_form', [
        'action' => route('admin.procurement.orders.index'),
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
                    <th class="px-4 py-3 text-left">Vendor</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($orders as $order)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $order->document_number }}</td>
                        <td class="px-4 py-3">{{ $order->project?->name }}</td>
                        <td class="px-4 py-3">{{ $order->vendor?->name ?? '-' }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$order->status" /></td>
                        <td class="px-4 py-3 text-right">{{ number_format((float) $order->total_amount, 2, '.', ',') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a class="text-blue-600 hover:text-blue-800" href="{{ route('admin.procurement.orders.show', $order) }}">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada purchase order.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($orders->hasPages())
        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
@endsection
