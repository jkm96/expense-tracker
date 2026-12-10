<div x-data="{ open: false }" @keydown.escape.window="open = false" wire:poll.60s="loadUnreadCount">
    <!-- Bell -->
    <button type="button" @click="open = true"
            class="relative inline-flex h-9 w-9 items-center justify-center rounded text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white"
            :aria-expanded="open.toString()" aria-controls="notifications-panel">
        <i class="fas fa-bell" aria-hidden="true"></i>
        <span class="sr-only">Notifications{{ $unreadCount > 0 ? ", {$unreadCount} unread" : '' }}</span>
        @if($unreadCount > 0)
            <span class="absolute right-1 top-1 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold leading-none text-white" aria-hidden="true">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="notifications-title">
            <div x-show="open" x-transition.opacity @click="open = false" class="fixed inset-0 bg-gray-900/60" aria-hidden="true"></div>

            <div id="notifications-panel" x-show="open" x-trap.noscroll="open"
                 x-transition:enter="transform transition ease-in-out duration-300"
                 x-transition:enter-start="translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transform transition ease-in-out duration-300"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="translate-x-full"
                 class="fixed inset-y-0 right-0 flex w-full max-w-sm flex-col bg-white text-gray-900 shadow-xl dark:bg-gray-800 dark:text-gray-100">

                <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                    <h2 id="notifications-title" class="flex items-center gap-2 font-semibold">
                        Notifications
                        @if($unreadCount > 0)
                            <x-badge color="green">{{ $unreadCount }} unread</x-badge>
                        @endif
                    </h2>
                    <button type="button" @click="open = false"
                            class="rounded p-1 text-gray-500 dark:text-gray-400 hover:bg-gray-100 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:hover:bg-gray-700 dark:hover:text-gray-200"
                            aria-label="Close notifications">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto">
                    @if($notifications->isNotEmpty())
                        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($notifications as $notification)
                                @php $unread = $notification->unread(); @endphp
                                <li wire:key="notification-{{ $notification->id }}"
                                    @class(['flex gap-3 px-4 py-3', 'bg-brand-50 dark:bg-gray-700/50' => $unread])>
                                    <i class="fas fa-thumbtack mt-1 text-sm {{ $notification->type->badgeColor() }}" aria-hidden="true"></i>
                                    <div class="min-w-0 flex-1">
                                        <p @class(['text-sm', 'font-semibold' => $unread])>{{ $notification->data['message'] }}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                                            <span class="font-medium {{ $notification->type->badgeColor() }}">{{ ucfirst($notification->type->value) }}</span>
                                            <span class="text-gray-500 dark:text-gray-400">{{ $notification->formattedTimestamp }}</span>
                                        </div>
                                        <div class="mt-2 flex gap-3 text-xs">
                                            @if($unread)
                                                <button type="button" wire:click="markAsRead('{{ $notification->id }}')"
                                                        class="font-medium text-brand-600 hover:underline dark:text-brand-400">Mark as read</button>
                                            @endif
                                            <button type="button" wire:click="deleteNotification('{{ $notification->id }}')"
                                                    wire:confirm="Delete this notification?"
                                                    class="font-medium text-red-600 hover:underline dark:text-red-400">Delete</button>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        <x-pager :paginator="$notifications" class="border-t border-gray-200 px-4 py-3 dark:border-gray-700"/>
                    @else
                        <x-empty-state icon="fa-bell-slash" title="You're all caught up" description="New notifications will appear here." class="m-4"/>
                    @endif
                </div>

                @if($notifications->isNotEmpty())
                    <div class="flex justify-between gap-2 border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                        <x-button size="sm" variant="ghost" icon="fa-check-double" wire:click="markAllAsRead" target="markAllAsRead">Mark all as read</x-button>
                        <x-button size="sm" variant="ghost" icon="fa-trash" class="!text-red-600 dark:!text-red-400"
                                  wire:click="deleteAllNotifications" wire:confirm="Delete all notifications? This cannot be undone."
                                  target="deleteAllNotifications">Delete all</x-button>
                    </div>
                @endif
            </div>
        </div>
    </template>
</div>
