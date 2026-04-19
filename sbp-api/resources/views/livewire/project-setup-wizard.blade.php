<div>
    <script>
document.addEventListener('livewire:navigated', () => {
    let saveTimeout;
    let idleTimeout;
    
    function resetIdleTimer() {
        clearTimeout(idleTimeout);
        idleTimeout = setTimeout(() => {
            @this.call('autoSaveDraft');
        }, 30000);
    }

    window.addEventListener('input', resetIdleTimer);
    window.addEventListener('change', resetIdleTimer);
    
    resetIdleTimer();
});
</script>

@if($isComplete)
    <div class="bg-green-50 border border-green-200 rounded-lg p-8 text-center">
        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
        </div>
        <h3 class="text-xl font-bold text-green-800 mb-2">Proyek Berhasil Dibuat!</h3>
        <p class="text-green-700 mb-6">Proyek <strong>{{ $createdProject->name }}</strong> telah berhasil disimpan.</p>
        <div class="flex justify-center gap-3">
            <a href="{{ route('admin.projects.show', $createdProject) }}" class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                Kelola Proyek
            </a>
            <a href="{{ route('admin.projects.index') }}" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                Kembali ke Daftar
            </a>
        </div>
    </div>

    @else
    <!-- Step Indicator -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-6">
            @foreach([1 => 'Informasi Dasar', 2 => 'Jadwal & Anggaran', 3 => 'Deskripsi'] as $step => $title)
            <button type="button" wire:click="goToStep({{ $step }})" class="flex-1 relative">
                <div class="flex flex-col items-center">
                    <div @class([
                        'w-10 h-10 rounded-full flex items-center justify-center text-sm font-medium transition-colors',
                        'bg-blue-600 text-white' => $stepStatus[$step] === 'active',
                        'bg-green-600 text-white' => $stepStatus[$step] === 'completed',
                        'bg-gray-200 text-gray-500' => $stepStatus[$step] === 'pending',
                        'cursor-pointer' => $step <= $this->getMaxReachableStep(),
                        'cursor-not-allowed opacity-50' => $step > $this->getMaxReachableStep(),
                    ])>
                        @if($stepStatus[$step] === 'completed')
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        @else
                        {{ $step }}
                        @endif
                    </div>
                    <span @class([
                        'text-xs mt-2 font-medium',
                        'text-blue-600' => $stepStatus[$step] === 'active',
                        'text-green-600' => $stepStatus[$step] === 'completed',
                        'text-gray-500' => $stepStatus[$step] === 'pending',
                    ])>{{ $title }}</span>
                </div>
                @if($step < 3)
                <div @class([
                    'absolute top-5 left-1/2 w-full h-0.5',
                    'bg-green-500' => $stepStatus[$step] === 'completed',
                    'bg-gray-200' => $stepStatus[$step] !== 'completed',
                ])></div>
                @endif
            </button>
            @endforeach
        </div>

        <!-- Save Status -->
        <div class="text-right text-sm text-gray-500">
            @if($saveStatus === 'saving')
            <span class="inline-flex items-center gap-1">
                <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Menyimpan draft...
            </span>
            @elseif($saveStatus === 'saved' && $lastSavedAt)
            <span class="text-green-600">✓ Tersimpan {{ $lastSavedAt->diffForHumans() }}</span>
            @endif
        </div>
    </div>

    <form wire:submit.prevent="submit">
        <!-- Step 1: Informasi Dasar -->
        <div class="{{ $currentStep === 1 ? '' : 'hidden' }}">
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b border-gray-200">Informasi Dasar Proyek</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama Proyek <span class="text-red-500">*</span></label>
                        <input type="text" wire:model.live="name" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 @error('name') border-red-500 @enderror">
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-gray-500">Nama proyek harus unik dan mudah diidentifikasi</p>
                    </div>

                    <div>
                        <label for="code" class="block text-sm font-medium text-gray-700 mb-1">Kode Proyek <span class="text-red-500">*</span></label>
                        <input type="text" wire:model.live="code" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 @error('code') border-red-500 @enderror">
                        @error('code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-gray-500">Kode unik untuk identifikasi proyek (contoh: PRJ-2026-001)</p>
                    </div>

                    <div>
                        <label for="location" class="block text-sm font-medium text-gray-700 mb-1">Lokasi</label>
                        <input type="text" wire:model.live="location" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="city" class="block text-sm font-medium text-gray-700 mb-1">Kota</label>
                        <input type="text" wire:model.live="city" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="province" class="block text-sm font-medium text-gray-700 mb-1">Provinsi</label>
                        <input type="text" wire:model.live="province" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="owner_name" class="block text-sm font-medium text-gray-700 mb-1">Nama Pemilik Proyek</label>
                        <input type="text" wire:model.live="owner_name" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 2: Jadwal & Anggaran -->
        <div class="{{ $currentStep === 2 ? '' : 'hidden' }}">
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b border-gray-200">Jadwal & Anggaran Proyek</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Mulai <span class="text-red-500">*</span></label>
                        <input type="date" wire:model.live="start_date" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 @error('start_date') border-red-500 @enderror">
                        @error('start_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="end_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Selesai <span class="text-red-500">*</span></label>
                        <input type="date" wire:model.live="end_date" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 @error('end_date') border-red-500 @enderror">
                        @error('end_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="contract_value" class="block text-sm font-medium text-gray-700 mb-1">Nilai Kontrak (Rp)</label>
                        <input type="number" wire:model.live="contract_value" min="0" step="0.01" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 @error('contract_value') border-red-500 @enderror">
                        @error('contract_value') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-gray-500">Nilai kontrak dalam Rupiah dengan 2 desimal</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 3: Deskripsi -->
        <div class="{{ $currentStep === 3 ? '' : 'hidden' }}">
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b border-gray-200">Deskripsi Proyek</h2>
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Deskripsi Proyek</label>
                    <textarea wire:model.live="description" rows="5" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                    <p class="mt-1 text-xs text-gray-500">Deskripsi singkat mengenai tujuan dan lingkup proyek</p>
                </div>
            </div>
        </div>

        <!-- Navigation Buttons -->
        <div class="flex justify-between items-center pt-4 border-t border-gray-200">
            <div>
                <button type="button" wire:click="discardDraft" onclick="return confirm('Yakin ingin menghapus draft ini? Semua data yang belum disimpan akan hilang.')" class="px-4 py-2 text-red-600 hover:text-red-800 text-sm">
                    Hapus Draft
                </button>
            </div>
            <div class="flex gap-3">
                @if($currentStep > 1)
                <button type="button" wire:click="previousStep" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    Sebelumnya
                </button>
                @endif

                @if($currentStep < 3)
                <button type="button" wire:click="nextStep" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    Selanjutnya
                </button>
                @else
                <button type="submit" class="px-6 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                    Buat Proyek
                </button>
                @endif
            </div>
        </div>
    </form>
    @endif
</div>
