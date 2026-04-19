@php
    $action = $action ?? url()->current();
    $showVendor = $showVendor ?? false;
    $statuses = $statuses ?? [];
    $projects = $projects ?? collect();
    $vendors = $vendors ?? collect();
@endphp

<div class="bg-white rounded-lg shadow p-4 mb-6">
    <form method="GET" action="{{ $action }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
        <div>
            <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select name="status" id="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">Semua</option>
                @foreach($statuses as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="project_id" class="block text-sm font-medium text-gray-700 mb-1">Proyek</label>
            <select name="project_id" id="project_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">Semua</option>
                @foreach($projects as $project)
                    <option value="{{ $project->id }}" @selected(request('project_id') === (string) $project->id)>{{ $project->name }}</option>
                @endforeach
            </select>
        </div>

        @if($showVendor)
            <div>
                <label for="vendor_id" class="block text-sm font-medium text-gray-700 mb-1">Vendor</label>
                <select name="vendor_id" id="vendor_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    <option value="">Semua</option>
                    @foreach($vendors as $vendor)
                        <option value="{{ $vendor->id }}" @selected(request('vendor_id') === (string) $vendor->id)>{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label for="date_from" class="block text-sm font-medium text-gray-700 mb-1">Dari Tanggal</label>
            <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>

        <div>
            <label for="date_to" class="block text-sm font-medium text-gray-700 mb-1">Sampai Tanggal</label>
            <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>

        <div class="md:col-span-5">
            <button type="submit" class="px-4 py-2 bg-gray-700 hover:bg-gray-800 text-white rounded-lg">Filter</button>
            <a href="{{ $action }}" class="ml-2 px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>
</div>
