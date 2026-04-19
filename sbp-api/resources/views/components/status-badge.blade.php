@props([
    'status' => 'default',
])

@php
    $styles = match ($status) {
        'planning' => 'bg-yellow-100 text-yellow-800',
        'active' => 'bg-green-100 text-green-800',
        'completed' => 'bg-blue-100 text-blue-800',
        'on_hold' => 'bg-gray-100 text-gray-800',
        'cancelled' => 'bg-red-100 text-red-800',
        'danger' => 'bg-red-100 text-red-800',
        'warning' => 'bg-yellow-100 text-yellow-800',
        'success' => 'bg-green-100 text-green-800',
        'info' => 'bg-blue-100 text-blue-800',
        default => 'bg-gray-100 text-gray-800',
    };

    $labels = match ($status) {
        'planning' => 'Planning',
        'active' => 'Aktif',
        'completed' => 'Selesai',
        'on_hold' => 'Tunda',
        'cancelled' => 'Batal',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
@endphp

<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $styles }}">
    {{ $slot ?: $labels }}
</span>