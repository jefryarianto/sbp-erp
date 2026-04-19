@extends('layouts.admin')

@section('title', 'Procurement - Purchase Requisitions')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Purchase Requisitions</h1>
        <p class="text-gray-500 mt-1">Daftar dokumen PR lintas proyek</p>
    </div>

    @include('admin.procurement.partials.filter_form', [
        'action' => route('admin.procurement.requisitions.index'),
        'statuses' => $statuses,
        'projects' => $projects,
        'showVendor' => false,
    ])

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Nomor</th>
                    <th class="px-4 py-3 text-left">Proyek</th>
                    <th class="px-4 py-3 text-left">Requester</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Tanggal</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($requisitions as $requisition)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $requisition->document_number }}</td>
                        <td class="px-4 py-3">{{ $requisition->project?->name }}</td>
                        <td class="px-4 py-3">{{ $requisition->requester?->name ?? '-' }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$requisition->status" /></td>
                        <td class="px-4 py-3">{{ $requisition->created_at?->format('d F Y') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a class="text-blue-600 hover:text-blue-800" href="{{ route('admin.procurement.requisitions.show', $requisition) }}">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada purchase requisition.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($requisitions->hasPages())
        <div class="mt-4">{{ $requisitions->links() }}</div>
    @endif
@endsection
