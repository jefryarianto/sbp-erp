@extends('layouts.admin')

@section('title', 'Import ' . $entityLabel)

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="mb-6">
            <a href="{{ route('admin.' . $entity . 's.index') }}" class="text-blue-600 hover:text-blue-800 flex items-center gap-1">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Kembali ke Daftar {{ $entityLabel }}
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h1 class="text-2xl font-bold text-gray-900 mb-2">Import {{ $entityLabel }}</h1>
            <p class="text-gray-500 mb-6">Unggah file CSV untuk mengimpor data {{ $entityLabel }}</p>

            <form method="POST" action="{{ route('admin.import.process', ['entity' => $entity]) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label for="file" class="block text-sm font-medium text-gray-700 mb-2">File CSV</label>
                    <input type="file" name="file" id="file" accept=".csv"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <p class="mt-1 text-sm text-gray-500">Maximum 5MB. Format: CSV</p>
                </div>

                <div class="bg-blue-50 rounded-lg p-4">
                    <h3 class="font-medium text-blue-900 mb-2">Format CSV yang diharapkan:</h3>
                    <pre class="text-sm text-blue-800 overflow-x-auto">{{ $csvTemplate }}</pre>
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                            class="px-6 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                        Upload & Preview
                    </button>
                    <a href="{{ route('admin.' . $entity . 's.index') }}"
                       class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection