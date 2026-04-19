<div class="relative" x-data="{ open: @entangle('isOpen') }">
    <!-- Bell Icon -->
    <button 
        @click="open = !open; $wire.loadNotifications()"
        class="relative p-2 text-gray-600 hover:text-gray-900 transition-colors rounded-full hover:bg-gray-100"
    >
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
        </svg>
        
        <!-- Unread Badge -->
        @if($unreadCount > 0)
            <span class="absolute top-0 right-0 inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-white transform translate-x-1/4 -translate-y-1/4 bg-red-600 rounded-full">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <!-- Dropdown -->
    <div 
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        @click.away="open = false"
        class="absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-lg border border-gray-200 overflow-hidden z-50"
        style="display: none;"
    >
        <!-- Header -->
        <div class="px-4 py-3 bg-gray-50 border-b border-gray-200 flex justify-between items-center">
            <span class="font-semibold text-gray-800">Notifikasi</span>
            @if($unreadCount > 0)
                <button 
                    wire:click="markAllAsRead" 
                    class="text-xs text-blue-600 hover:text-blue-800 font-medium"
                >
                    Tandai semua dibaca
                </button>
            @endif
        </div>

        <!-- Notification List -->
        <div class="max-h-80 overflow-y-auto">
            @if(count($notifications) > 0)
                @foreach($notifications as $notification)
                    <div 
                        class="px-4 py-3 border-b border-gray-100 hover:bg-gray-50 transition-colors cursor-pointer {{ $notification['is_read'] ? 'opacity-60' : '' }}"
                        @if($notification['url'])
                            onclick="window.location.href = '{{ $notification['url'] }}'"
                        @else
                            wire:click="markAsRead('{{ $notification['id'] }}')"
                        @endif
                    >
                        <div class="flex items-start">
                            @if(!$notification['is_read'])
                                <span class="w-2 h-2 bg-blue-500 rounded-full mt-2 mr-3 flex-shrink-0"></span>
                            @else
                                <span class="w-2 h-2 mt-2 mr-3 flex-shrink-0"></span>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900 truncate">
                                    {{ $notification['title'] }}
                                </p>
                                <p class="text-xs text-gray-500 truncate mt-0.5">
                                    {{ $notification['message'] }}
                                </p>
                                <p class="text-xs text-gray-400 mt-1">
                                    {{ $notification['created_at'] }}
                                </p>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="px-4 py-8 text-center text-gray-500">
                    <svg class="w-12 h-12 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                    </svg>
                    <p class="text-sm">Tidak ada notifikasi</p>
                </div>
            @endif
        </div>

        <!-- Footer -->
        @if(count($notifications) > 0)
            <div class="px-4 py-2 bg-gray-50 border-t border-gray-200 text-center">
                <a href="#" class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                    Lihat semua notifikasi
                </a>
            </div>
        @endif
    </div>
</div>