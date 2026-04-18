@extends('layouts.admin')

@section('title', 'Detail Log Aktivitas')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.audit-logs.index') }}" class="text-blue-600 hover:text-blue-800 flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            Kembali ke Log Aktivitas
        </a>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Detail Log Aktivitas</h1>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Basic Info -->
            <div class="space-y-4">
                <h2 class="text-lg font-semibold text-gray-900 border-b pb-2">Informasi Utama</h2>
                
                <div>
                    <label class="block text-sm font-medium text-gray-500">Aksi</label>
                    <p class="text-gray-900">
                        @switch($auditLog->action)
                            @case('create')
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">Buat</span>
                                @break
                            @case('update')
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800">Update</span>
                                @break
                            @case('delete')
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800">Hapus</span>
                                @break
                            @default
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800">{{ $auditLog->action }}</span>
                        @endswitch
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-500">Modul</label>
                    <p class="text-gray-900">{{ class_basename($auditLog->module) }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-500">Referensi ID</label>
                    <p class="text-gray-900 font-mono text-sm">{{ $auditLog->reference_id ?? '-' }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-500">Deskripsi</label>
                    <p class="text-gray-900">{{ $auditLog->description ?? '-' }}</p>
                </div>
            </div>

            <!-- User & Timestamp -->
            <div class="space-y-4">
                <h2 class="text-lg font-semibold text-gray-900 border-b pb-2">Pengguna & Waktu</h2>

                <div>
                    <label class="block text-sm font-medium text-gray-500">Pengguna</label>
                    <p class="text-gray-900">{{ $auditLog->user?->name ?? '-' }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-500">IP Address</label>
                    <p class="text-gray-900 font-mono text-sm">{{ $auditLog->ip_address ?? '-' }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-500">Waktu</label>
                    <p class="text-gray-900">{{ $auditLog->created_at?->translatedFormat('d F Y H:i:s') }}</p>
                </div>
            </div>
        </div>

        <!-- Old Values -->
        @if($auditLog->old_values)
        <div class="mt-6">
            <h2 class="text-lg font-semibold text-gray-900 border-b pb-2">Nilai Lama (Old Values)</h2>
            <pre class="mt-2 p-4 bg-gray-50 rounded-lg overflow-x-auto text-sm font-mono">{{ json_encode($auditLog->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
        @endif

        <!-- New Values -->
        @if($auditLog->new_values)
        <div class="mt-6">
            <h2 class="text-lg font-semibold text-gray-900 border-b pb-2">Nilai Baru (New Values)</h2>
            <pre class="mt-2 p-4 bg-gray-50 rounded-lg overflow-x-auto text-sm font-mono">{{ json_encode($auditLog->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
        @endif

        <!-- User Agent -->
        @if($auditLog->user_agent)
        <div class="mt-6">
            <h2 class="text-lg font-semibold text-gray-900 border-b pb-2">User Agent</h2>
            <p class="mt-2 text-sm text-gray-600">{{ $auditLog->user_agent }}</p>
        </div>
        @endif
    </div>
@endsection