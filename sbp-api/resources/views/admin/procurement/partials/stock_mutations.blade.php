@php
    $mutations = $mutations ?? collect();
@endphp

<div class="bg-white rounded-lg shadow p-4">
    <h2 class="text-lg font-semibold text-gray-900 mb-3">Histori Stock Mutation</h2>

    @if($mutations->isEmpty())
        <p class="text-sm text-gray-500">Belum ada stock mutation untuk dokumen ini.</p>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-3 py-2 text-left">Kode</th>
                        <th class="px-3 py-2 text-left">Tanggal</th>
                        <th class="px-3 py-2 text-left">Material</th>
                        <th class="px-3 py-2 text-right">Quantity</th>
                        <th class="px-3 py-2 text-right">Unit Cost</th>
                        <th class="px-3 py-2 text-left">Created By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($mutations as $mutation)
                        <tr>
                            <td class="px-3 py-2">{{ $mutation->mutation_code }}</td>
                            <td class="px-3 py-2">{{ $mutation->mutation_date?->format('d F Y H:i') }}</td>
                            <td class="px-3 py-2">{{ $mutation->material?->name ?? '-' }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format((float) $mutation->quantity, 2, '.', ',') }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format((float) $mutation->unit_cost, 2, '.', ',') }}</td>
                            <td class="px-3 py-2">{{ $mutation->created_by ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
