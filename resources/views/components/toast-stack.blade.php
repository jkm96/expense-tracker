@php
    $flashes = collect(['success', 'error', 'warning', 'info'])
        ->filter(fn ($type) => session()->has($type))
        ->map(fn ($type) => ['type' => $type, 'message' => session($type)])
        ->values();
@endphp

<div x-data="toastStack(@js($flashes))"
     @global-toast.window="add($event.detail.details ?? $event.detail)"
     class="pointer-events-none fixed inset-x-0 top-16 z-[60] flex flex-col items-center gap-2 px-4 sm:inset-x-auto sm:right-4 sm:items-end"
     aria-live="polite" aria-atomic="false">
    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             :role="toast.type === 'error' ? 'alert' : 'status'"
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg border-l-4 bg-white p-3 text-sm text-gray-800 shadow-lg ring-1 ring-black/5 dark:bg-gray-800 dark:text-gray-100 dark:ring-white/10"
             :class="{
                'border-green-500': toast.type === 'success',
                'border-red-500': toast.type === 'error',
                'border-yellow-500': toast.type === 'warning',
                'border-blue-500': toast.type === 'info',
             }">
            <i class="fas mt-0.5" aria-hidden="true"
               :class="{
                  'fa-check-circle text-green-500': toast.type === 'success',
                  'fa-exclamation-circle text-red-500': toast.type === 'error',
                  'fa-exclamation-triangle text-yellow-500': toast.type === 'warning',
                  'fa-info-circle text-blue-500': toast.type === 'info',
               }"></i>
            <p class="flex-1" x-text="toast.message"></p>
            <button type="button" @click="remove(toast.id)"
                    class="rounded text-gray-500 dark:text-gray-400 hover:text-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:hover:text-gray-200"
                    aria-label="Dismiss notification">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>
    </template>
</div>
