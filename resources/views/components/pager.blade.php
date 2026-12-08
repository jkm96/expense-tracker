{{-- Prev/next pager for a Livewire LengthAwarePaginator (component must use WithPagination). --}}
@props(['paginator'])

@if($paginator->total() > 0)
    <nav {{ $attributes->merge(['class' => 'flex items-center justify-between gap-4 text-sm']) }} aria-label="Pagination">
        <p class="text-gray-500 dark:text-gray-400">
            <span class="font-medium text-gray-700 dark:text-gray-200">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            of <span class="font-medium text-gray-700 dark:text-gray-200">{{ $paginator->total() }}</span>
        </p>
        <div class="flex gap-2">
            <x-button size="sm" variant="secondary" wire:click.stop="previousPage" target="previousPage"
                      :disabled="$paginator->onFirstPage()" aria-label="Previous page">
                <i class="fas fa-chevron-left" aria-hidden="true"></i> Prev
            </x-button>
            <x-button size="sm" variant="secondary" wire:click.stop="nextPage" target="nextPage"
                      :disabled="!$paginator->hasMorePages()" aria-label="Next page">
                Next <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </x-button>
        </div>
    </nav>
@endif
