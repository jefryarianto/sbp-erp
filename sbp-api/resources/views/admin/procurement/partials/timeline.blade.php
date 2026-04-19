@php
    $documentType = $documentType ?? 'document';
    $events = [];

    if ($documentType === 'requisition') {
        $events = [
            ['label' => 'Dibuat', 'at' => $document->created_at],
            ['label' => 'Diajukan', 'at' => $document->submitted_at],
            ['label' => 'Disetujui', 'at' => $document->approved_at],
            ['label' => 'Ditolak', 'at' => $document->rejected_at],
        ];
    } elseif ($documentType === 'order') {
        $events = [
            ['label' => 'Dibuat', 'at' => $document->created_at],
            ['label' => 'Di-issue', 'at' => $document->issued_at],
            ['label' => 'Dibatalkan', 'at' => $document->cancelled_at],
            ['label' => 'Diterima Penuh', 'at' => $document->status === 'received' ? $document->updated_at : null],
        ];
    } elseif ($documentType === 'receipt') {
        $events = [
            ['label' => 'Dibuat', 'at' => $document->created_at],
            ['label' => 'Diterima', 'at' => $document->received_at],
            ['label' => 'Dibatalkan', 'at' => $document->cancelled_at],
        ];
    }

    $events = collect($events)
        ->filter(fn ($event) => ! empty($event['at']))
        ->sortBy('at')
        ->values();
@endphp

<div class="bg-white rounded-lg shadow p-4">
    <h2 class="text-lg font-semibold text-gray-900 mb-3">Timeline</h2>

    @if($events->isEmpty())
        <p class="text-sm text-gray-500">Belum ada aktivitas timeline.</p>
    @else
        <ol class="relative border-s border-gray-200 ms-3">
            @foreach($events as $event)
                <li class="mb-4 ms-4">
                    <div class="absolute w-3 h-3 bg-blue-600 rounded-full mt-1.5 -start-1.5 border border-white"></div>
                    <h3 class="text-sm font-semibold text-gray-900">{{ $event['label'] }}</h3>
                    <p class="text-xs text-gray-500">{{ $event['at']->format('d F Y H:i') }}</p>
                </li>
            @endforeach
        </ol>
    @endif
</div>
