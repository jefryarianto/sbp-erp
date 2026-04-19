@props(['title' => 'Detail Proyek'])

<x-layout :title="$title">
    <div class="mb-6">
        <a href="{{ route('admin.projects.index') }}" class="text-blue-600 hover:text-blue-800 flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            Kembali ke Daftar Proyek
        </a>
    </div>

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ $project->name }}</h1>
            <p class="text-gray-500 mt-1">{{ $project->code ?? '-' }}</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.projects.daily-reports.index', $project) }}"
               class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                Laporan Harian
            </a>
            <a href="{{ route('admin.projects.dashboard', $project) }}"
               class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
                Dashboard
            </a>
            @can('update', $project)
            <a href="{{ route('admin.projects.edit', $project) }}"
               class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
                Edit
            </a>
            @endcan
        </div>
    </div>

    <!-- Project Info -->
    <x-card title="Informasi Proyek">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-500">Nama Proyek</label>
                <p class="mt-1 text-sm text-gray-900">{{ $project->name ?? '-' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Kode Proyek</label>
                <p class="mt-1 text-sm text-gray-900">{{ $project->code ?? '-' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Status</label>
                <div class="mt-1">
                    <x-status-badge :status="$project->status ?? 'default'" />
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Nilai Kontrak</label>
                <p class="mt-1 text-sm text-gray-900">Rp {{ number_format($project->contract_value ?? 0, 0, ',', '.') }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Lokasi</label>
                <p class="mt-1 text-sm text-gray-900">{{ $project->location ?? '-' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Kota</label>
                <p class="mt-1 text-sm text-gray-900">{{ $project->city ?? '-' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Provinsi</label>
                <p class="mt-1 text-sm text-gray-900">{{ $project->province ?? '-' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Nama Pemilik</label>
                <p class="mt-1 text-sm text-gray-900">{{ $project->owner_name ?? '-' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Tanggal Mulai</label>
                <p class="mt-1 text-sm text-gray-900">{{ $project->start_date ? $project->start_date->format('d F Y') : '-' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Tanggal Selesai</label>
                <p class="mt-1 text-sm text-gray-900">{{ $project->end_date ? $project->end_date->format('d F Y') : '-' }}</p>
            </div>
            @if($project->extended_end_date)
            <div>
                <label class="block text-sm font-medium text-gray-500">Tanggal Selesai Perpanjangan</label>
                <p class="mt-1 text-sm text-gray-900">{{ $project->extended_end_date->format('d F Y') }}</p>
            </div>
            @endif
            <div>
                <label class="block text-sm font-medium text-gray-500">Progress Rencana</label>
                <p class="mt-1 text-sm text-gray-900">{{ number_format($project->progress_planned ?? 0, 2, ',', '.') }}%</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Progress Aktual</label>
                <p class="mt-1 text-sm text-gray-900">{{ number_format($project->progress_actual ?? 0, 2, ',', '.') }}%</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Dibuat Oleh</label>
                <p class="mt-1 text-sm text-gray-900">{{ $project->creator->name ?? '-' }}</p>
            </div>
        </div>
        @if($project->description)
        <div class="mt-6">
            <label class="block text-sm font-medium text-gray-500">Deskripsi</label>
            <p class="mt-1 text-sm text-gray-900">{{ $project->description }}</p>
        </div>
        @endif
    </x-card>

    @can('delete', $project)
    <div class="mt-6 bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-red-600 mb-2">Zona Bahaya</h3>
        <p class="text-sm text-gray-500 mb-4">Menghapus proyek akan menghapus semua data terkait. Tindakan ini tidak dapat dibatalkan.</p>
        <form method="POST" action="{{ route('admin.projects.destroy', $project) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus proyek ini?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
                Hapus Proyek
            </button>
        </form>
    </div>
    @endcan
</x-layout>