<div>
    <div class="p-6">
        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">
                Preview Import: {{ ucfirst($entity) }}
            </h1>
            <p class="text-sm text-gray-600 mt-1">
                Review validation results before committing import
            </p>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-4 gap-4 mb-6">
            <div class="bg-gray-100 rounded-lg p-4">
                <div class="text-sm text-gray-600">Total Rows</div>
                <div class="text-2xl font-bold text-gray-900">{{ $totalRows }}</div>
            </div>
            <div class="bg-green-100 rounded-lg p-4">
                <div class="text-sm text-green-700">Valid Rows</div>
                <div class="text-2xl font-bold text-green-700">{{ $validCount }}</div>
            </div>
            <div class="bg-red-100 rounded-lg p-4">
                <div class="text-sm text-red-700">Errors</div>
                <div class="text-2xl font-bold text-red-700">{{ $errorCount }}</div>
            </div>
            <div class="bg-yellow-100 rounded-lg p-4">
                <div class="text-sm text-yellow-700">Warnings</div>
                <div class="text-2xl font-bold text-yellow-700">{{ $warningCount }}</div>
            </div>
        </div>

        <!-- Error Rows -->
        @if(count($errorRows) > 0)
        <div class="mb-6">
            <h2 class="text-lg font-semibold text-red-700 mb-3">
                Errors ({{ count($errorRows) }})
            </h2>
            <div class="bg-red-50 border border-red-200 rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-red-200">
                    <thead class="bg-red-100">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-red-700 uppercase">Row</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-red-700 uppercase">Error Message</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-red-200">
                        @foreach($errorRows as $error)
                        <tr class="bg-red-50">
                            <td class="px-4 py-2 text-sm text-red-700">{{ $error['row_number'] }}</td>
                            <td class="px-4 py-2 text-sm text-red-700">{{ $error['message'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Warning Rows -->
        @if(count($warnings) > 0)
        <div class="mb-6">
            <h2 class="text-lg font-semibold text-yellow-700 mb-3">
                Warnings ({{ count($warnings) }})
            </h2>
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-yellow-200">
                    <thead class="bg-yellow-100">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-yellow-700 uppercase">Row</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-yellow-700 uppercase">Warning Message</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-yellow-200">
                        @foreach($warnings as $warning)
                        <tr class="bg-yellow-50">
                            <td class="px-4 py-2 text-sm text-yellow-700">{{ $warning['row_number'] }}</td>
                            <td class="px-4 py-2 text-sm text-yellow-700">{{ $warning['message'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Valid Rows Preview -->
        @if(count($validRows) > 0)
        <div class="mb-6">
            <h2 class="text-lg font-semibold text-green-700 mb-3">
                Valid Rows ({{ count($validRows) }})
            </h2>
            <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                <div class="max-h-64 overflow-y-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50 sticky top-0">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Row</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Data Preview</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach(array_slice($validRows, 0, 20) as $row)
                            <tr class="bg-green-50">
                                <td class="px-4 py-2 text-sm text-gray-700">{{ $row['row_number'] }}</td>
                                <td class="px-4 py-2 text-sm text-gray-600">
                                    {{ implode(', ', array_slice($row['data'], 0, 3)) }}...
                                </td>
                            </tr>
                            @endforeach
                            @if(count($validRows) > 20)
                            <tr>
                                <td colspan="2" class="px-4 py-2 text-sm text-gray-500 text-center">
                                    ... and {{ count($validRows) - 20 }} more rows
                                </td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        <!-- Action Buttons -->
        <div class="flex gap-3">
            <button 
                wire:click="importValidOnly"
                class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-medium"
                {{ count($validRows) == 0 ? 'disabled' : '' }}
            >
                Import Valid Only ({{ $validCount }})
            </button>
            
            <button 
                wire:click="importAll"
                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium"
                {{ ($validCount + $warningCount) == 0 ? 'disabled' : '' }}
            >
                Import All ({{ $validCount + $warningCount }})
            </button>
            
            <button 
                wire:click="cancel"
                class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 font-medium"
            >
                Cancel
            </button>
        </div>
    </div>
</div>