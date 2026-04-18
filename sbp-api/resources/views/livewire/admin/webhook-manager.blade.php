@extends('layouts.admin')

@section('title', 'Webhook Management')

@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Webhook</h1>
        <p class="text-gray-500 mt-1">Kelola konfigurasi webhook untuk notifikasi event</p>
    </div>
    <button wire:click="openCreateModal"
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
        + Tambah Webhook
    </button>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg shadow p-4 mb-6">
    <div class="flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-64">
            <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Cari</label>
            <input type="text" wire:model.live="search" id="search" placeholder="Cari berdasarkan nama atau URL..."
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div class="w-40">
            <label for="filterActive" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select wire:model.live="filterActive" id="filterActive"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option value="">Semua</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>
    </div>
</div>

<!-- Webhooks Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">URL</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Events</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dibuat</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($webhooks as $webhook)
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">{{ $webhook->name ?? '-' }}</div>
                        <div class="text-xs text-gray-500">{{ $webhook->description ?? '-' }}</div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm text-gray-900 truncate max-w-xs" title="{{ $webhook->url }}">
                            {{ $webhook->url }}
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex flex-wrap gap-1">
                            @foreach($webhook->events as $event)
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800">
                                    {{ $event }}
                                </span>
                            @endforeach
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if($webhook->is_active)
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">Aktif</span>
                        @else
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-500">Nonaktif</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $webhook->created_at?->translatedFormat('d M Y') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <button wire:click="toggleActive({{ $webhook->id }})"
                                class="text-blue-600 hover:text-blue-900 mr-3">
                            {{ $webhook->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                        <button wire:click="openEditModal({{ $webhook->id }})"
                                class="text-gray-600 hover:text-gray-900 mr-3">
                            Edit
                        </button>
                        <button wire:click="confirmDelete({{ $webhook->id }})"
                                class="text-red-600 hover:text-red-900">
                            Hapus
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                        Tidak ada webhook ditemukan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Pagination -->
<div class="mt-4">
    {{ $webhooks->withQueryString()->links() }}
</div>

<!-- Create/Edit Modal -->
@if($showModal)
    <div class="fixed inset-0 z-50 overflow-y-auto" x-data>
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="showModal = false"></div>
            
            <div class="relative bg-white rounded-lg shadow-xl max-w-2xl w-full p-6 z-10">
                <h2 class="text-lg font-bold text-gray-900 mb-4">
                    {{ $editingWebhook ? 'Edit Webhook' : 'Tambah Webhook' }}
                </h2>
                
                <form wire:submit="saveWebhook">
                    <div class="space-y-4">
                        <div>
                            <label for="url" class="block text-sm font-medium text-gray-700 mb-1">URL *</label>
                            <input type="url" wire:model="url" id="url" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="https://example.com/webhook">
                            @error('url') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        
                        <div>
                            <label for="secret" class="block text-sm font-medium text-gray-700 mb-1">Secret *</label>
                            <div class="flex gap-2">
                                <input type="text" wire:model="secret" id="secret" required
                                       class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Minimum 16 karakter">
                                <button type="button" wire:click="generateSecret"
                                        class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition-colors">
                                    Generate
                                </button>
                            </div>
                            @error('secret') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama</label>
                            <input type="text" wire:model="name" id="name"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Webhook名称">
                        </div>
                        
                        <div>
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                            <textarea wire:model="description" id="description" rows="2"
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                      placeholder="Deskripsi webhook ini"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Events *</label>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach($availableEvents as $event)
                                    <label class="flex items-center gap-2">
                                        <input type="checkbox" wire:model="selectedEvents" value="{{ $event }}"
                                               class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <span class="text-sm text-gray-700">{{ $event }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('selectedEvents') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        
                        <div class="flex items-center gap-2">
                            <input type="checkbox" wire:model="isActive" id="isActive" 
                                   class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <label for="isActive" class="text-sm text-gray-700">Aktifkan langsung</label>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" wire:click="showModal = false"
                                class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                            {{ $editingWebhook ? 'Simpan' : 'Buat' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

<!-- Delete Confirmation Modal -->
@if($showDeleteModal)
    <div class="fixed inset-0 z-50 overflow-y-auto" x-data>
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="showDeleteModal = false"></div>
            
            <div class="relative bg-white rounded-lg shadow-xl max-w-md w-full p-6 z-10">
                <h2 class="text-lg font-bold text-gray-900 mb-2">Hapus Webhook</h2>
                <p class="text-gray-600 mb-6">
                   Apakah Anda yakin ingin menghapus webhook "{{ $deletingWebhook?->name }}"?
                    Tindakan ini tidak dapat dibatalkan.
                </p>
                
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="showDeleteModal = false"
                            class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        Batal
                    </button>
                    <button type="button" wire:click="deleteWebhook"
                            class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
                        Hapus
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection