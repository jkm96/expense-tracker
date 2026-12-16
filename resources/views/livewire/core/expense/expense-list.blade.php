<div>
    <x-page-header title="Expenses" subtitle="Track and review what you spend.">
        <x-slot:actions>
            <x-button variant="secondary" icon="fa-file-export" wire:click="$dispatch('open-expense-export')">Export</x-button>
            <x-button icon="fa-plus" wire:click="$dispatch('open-expense-form')" class="hidden sm:inline-flex">Add expense</x-button>
        </x-slot:actions>
    </x-page-header>

    <!-- Filters -->
    {{-- Js::from() instead of the js directive: Blade does not compile directives in component attributes --}}
    <x-card class="mb-4" x-data="{ more: {{ Js::from(filled($from) || filled($to) || $sort !== 'newest') }} }">
        <div class="flex flex-col gap-3 sm:flex-row">
            <div class="flex-1">
                <label for="expense-search" class="sr-only">Search expenses</label>
                <x-input id="expense-search" icon="fa-search" type="search" wire:model.live.debounce.500ms="search"
                         autocomplete="off" placeholder="Search by name or notes"/>
            </div>
            <div class="flex gap-2 sm:w-72">
                <label for="expense-category" class="sr-only">Category</label>
                <x-select id="expense-category" wire:model.live="filter">
                    <option value="all">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->value }}">{{ ucfirst($category->value) }}</option>
                    @endforeach
                </x-select>
                <x-button variant="secondary" icon="fa-sliders-h" x-on:click="more = !more"
                          x-bind:aria-expanded="more.toString()" aria-controls="expense-more-filters">
                    <span class="sr-only">More filters</span>
                </x-button>
            </div>
        </div>

        <div id="expense-more-filters" x-show="more" x-collapse x-cloak
             class="mt-3 grid grid-cols-1 gap-3 border-t border-gray-200 pt-3 sm:grid-cols-3 dark:border-gray-700">
            <x-form-field label="From" for="expense-from" error="from">
                <x-input id="expense-from" type="date" wire:model.live="from" :max="$to ?: null"/>
            </x-form-field>
            <x-form-field label="To" for="expense-to" error="to">
                <x-input id="expense-to" type="date" wire:model.live="to" :min="$from ?: null"/>
            </x-form-field>
            <x-form-field label="Sort" for="expense-sort">
                <x-select id="expense-sort" wire:model.live="sort">
                    <option value="newest">Newest first</option>
                    <option value="oldest">Oldest first</option>
                </x-select>
            </x-form-field>
        </div>

        @if($this->hasActiveFilters)
            <div class="mt-3 flex items-center justify-between gap-2 text-sm">
                <p class="text-gray-500 dark:text-gray-400">{{ $totalExpenses }} {{ \Illuminate\Support\Str::plural('result', $totalExpenses) }}</p>
                <button type="button" wire:click="clearFilters" class="font-medium text-brand-600 hover:underline dark:text-brand-400">
                    Clear filters
                </button>
            </div>
        @endif
    </x-card>

    <!-- Loading placeholder while filters/search run -->
    <x-skeleton wire:loading.grid wire:target="search, filter, from, to, sort, clearFilters" class="hidden" :count="6"/>

    <div wire:loading.remove wire:target="search, filter, from, to, sort, clearFilters">
        @forelse($expenses as $group => $groupedExpenses)
            <section class="mb-5" aria-labelledby="group-{{ \Illuminate\Support\Str::slug($group) }}">
                <div class="sticky top-14 z-10 -mx-1 mb-2 flex items-baseline justify-between bg-gray-50/95 px-1 py-1.5 backdrop-blur dark:bg-gray-900/95">
                    <h2 id="group-{{ \Illuminate\Support\Str::slug($group) }}" class="text-sm font-semibold">{{ $group }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Spent <x-money :amount="$totals[$group]" class="font-semibold text-gray-900 dark:text-white"/>
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($groupedExpenses as $expense)
                        <x-card compact wire:key="expense-{{ $expense->id }}" class="flex flex-col transition hover:bg-gray-50 dark:hover:bg-gray-700/60">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-1.5">
                                    <x-status-dot :color="get_category_color($expense->category)[1]"/>
                                    <h3 class="truncate text-sm font-semibold">{{ $expense->name }}</h3>
                                </div>
                                <x-money :amount="$expense->amount" class="shrink-0 text-sm font-semibold"/>
                            </div>

                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                {{ ucfirst($expense->category->value) }} · {{ $expense->formatted_date }}
                            </p>

                            @if($expense->notes)
                                <p class="mt-1 line-clamp-2 text-xs text-gray-600 dark:text-gray-300">{{ $expense->notes }}</p>
                            @endif

                            <div class="mt-auto flex justify-end gap-0.5 pt-1">
                                <x-button size="xs" variant="ghost"
                                          wire:click="$dispatch('show-expense-details', { expenseId: {{ $expense->id }} })"
                                          aria-label="View {{ $expense->name }}">View</x-button>
                                <x-button size="xs" variant="ghost"
                                          wire:click="$dispatch('open-expense-form', { expenseId: {{ $expense->id }} })"
                                          aria-label="Edit {{ $expense->name }}">Edit</x-button>
                                <x-button size="xs" variant="ghost" class="!text-red-600 dark:!text-red-400"
                                          wire:click="$dispatch('confirm-delete-expense', { expenseId: {{ $expense->id }} })"
                                          aria-label="Delete {{ $expense->name }}">Delete</x-button>
                            </div>
                        </x-card>
                    @endforeach
                </div>
            </section>
        @empty
            @if($this->hasActiveFilters)
                <x-empty-state icon="fa-search" title="No matching expenses"
                               description="Nothing matches your search or filters. Try widening them.">
                    <x-button variant="secondary" wire:click="clearFilters" target="clearFilters">Clear filters</x-button>
                </x-empty-state>
            @else
                <x-empty-state icon="fa-receipt" title="No expenses yet"
                               description="Record your first expense to start seeing where your money goes.">
                    <x-button icon="fa-plus" wire:click="$dispatch('open-expense-form')">Add your first expense</x-button>
                </x-empty-state>
            @endif
        @endforelse

        @if($hasMorePages)
            <div class="mt-4 text-center">
                <x-button variant="secondary" wire:click="loadMore" target="loadMore">
                    Load more
                    <span class="text-xs text-gray-500 dark:text-gray-400">({{ $expenses->flatten()->count() }} of {{ $totalExpenses }})</span>
                </x-button>
            </div>
        @endif
    </div>
</div>
