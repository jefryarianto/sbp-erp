@extends('layouts.admin')

@section('title', 'Matriks Izin')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Matriks Izin</h1>
            <p class="text-gray-500 mt-1">Kelola izin per peran secara terpusat</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.permissions.export') }}"
                class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                Export CSV
            </a>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sticky left-0 bg-gray-50 z-10 min-w-[150px]">
                            Peran
                        </th>
                        @foreach($permissions as $permission)
                            <th class="px-2 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider whitespace-nowrap min-w-[80px]">
                                {{ $permission->name }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($roles as $role)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 sticky left-0 bg-white z-10">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                    @if($role->name === 'super_admin') bg-purple-100 text-purple-800
                                    @elseif($role->name === 'admin') bg-blue-100 text-blue-800
                                    @elseif($role->name === 'project_manager') bg-indigo-100 text-indigo-800
                                    @elseif($role->name === 'project_member') bg-green-100 text-green-800
                                    @else bg-gray-100 text-gray-800 @endif">
                                    {{ ucfirst(str_replace('_', ' ', $role->name)) }}
                                </span>
                            </td>
                            @foreach($permissions as $permission)
                                <td class="px-2 py-3 text-center">
                                    <input type="checkbox"
                                        class="permission-checkbox w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 cursor-pointer"
                                        data-role="{{ $role->name }}"
                                        data-permission="{{ $permission->name }}"
                                        {{ in_array($permission->name, $matrix[$role->name] ?? []) ? 'checked' : '' }}>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($permissions) + 1 }}" class="px-6 py-12 text-center text-gray-500">
                                Tidak ada peran yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 text-sm text-gray-500">
        <p>Klik checkbox untuk memberikan atau mencabut izin. Perubahan disimpan secara otomatis.</p>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.permission-checkbox');
    
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const roleName = this.dataset.role;
            const permissionName = this.dataset.permission;
            const action = this.checked ? 'give' : 'revoke';
            const originalState = !this.checked;
            
            // Optimistic UI update
            this.disabled = true;
            
            fetch('{{ route('admin.permissions.update') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    role_name: roleName,
                    permission_name: permissionName,
                    action: action
                })
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    // Revert on failure
                    this.checked = originalState;
                    alert(data.message || 'Terjadi kesalahan saat menyimpan perubahan.');
                }
            })
            .catch(error => {
                // Revert on error
                this.checked = originalState;
                alert('Terjadi kesalahan saat menyimpan perubahan.');
            })
            .finally(() => {
                this.disabled = false;
            });
        });
    });
});
</script>
@endpush