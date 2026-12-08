<div>
    <x-page-header title="Recurring expenses" subtitle="Bills and subscriptions that are recorded for you automatically.">
        <x-slot:actions>
            <x-button variant="secondary" icon="fa-file-export" wire:click="$dispatch('open-recurring-export')">Export</x-button>
            <x-button icon="fa-plus" wire:click="$dispatch('open-recurring-form')" class="hidden sm:inline-flex">Add recurring</x-button>
        </x-slot:actions>
    </x-page-header>

    <!-- Filters -->
    <x-card class="mb-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <label for="recurring-search" class="sr-only">Search recurring expenses</label>
                <x-input id="recurring-search" icon="fa-search" type="search" wire:model.live.debounce.500ms="search"
                         autocomplete="off" placeholder="Search by name or notes"/>
            </div>
            <div>
                <label for="recurring-category" class="sr-only">Category</label>
                <x-select id="recurring-category" wire:model.live="categoryFilter">
                    <option value="all">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->value }}">{{ ucfirst($category->value) }}</option>
                    @endforeach
                </x-select>
            </div>
            <div>
                <label for="recurring-frequency" class="sr-only">Frequency</label>
                <x-select id="recurring-frequency" wire:model.live="frequencyFilter">
                    <option value="all">All frequencies</option>
                    @foreach($frequencies as $freq)
                        <option value="{{ $freq->value }}">{{ ucfirst($freq->value) }}</option>
                    @endforeach
                </x-select>
            </div>
        </div>
    </x-card>

    <x-skeleton wire:loading.grid wire:target="search, categoryFilter, frequencyFilter, clearFilters" class="hidden" :count="6"/>

    <div wire:loading.remove wire:target="search, categoryFilter, frequencyFilter, clearFilters">
        @if(count($recurringExpenses))
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach(collect($recurringExpenses)->take($visible) as $recurringExpense)
                    <x-card compact wire:key="recurring-{{ $recurringExpense->id }}" class="flex flex-col transition hover:bg-gray-50 dark:hover:bg-gray-700/60">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-1.5">
                                <x-status-dot :color="get_category_color($recurringExpense->category)[1]" :pulse="$recurringExpense->is_active"/>
                                <h3 class="truncate text-sm font-semibold">{{ $recurringExpense->name }}</h3>
                            </div>
                            <x-money :amount="$recurringExpense->amount" class="shrink-0 text-sm font-semibold"/>
                        </div>

                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            {{ ucfirst($recurringExpense->category->value) }} · {{ ucfirst($recurringExpense->frequency->value) }}
                            · <span @class(['font-medium', 'text-green-700 dark:text-green-400' => $recurringExpense->is_active])>{{ $recurringExpense->is_active ? 'Active' : 'Paused' }}</span>
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            <i class="fas fa-clock mr-0.5" aria-hidden="true"></i>
                            @if($recurringExpense->is_active && $recurringExpense->next_process_at)
                                Next {{ format_datetime($recurringExpense->next_process_at) }}
                            @else
                                Not scheduled
                            @endif
                        </p>

                        @if($recurringExpense->notes)
                            <p class="mt-1 line-clamp-2 text-xs text-gray-600 dark:text-gray-300">{{ $recurringExpense->notes }}</p>
                        @endif

                        <div class="mt-auto flex justify-end gap-0.5 pt-1">
                            <x-button size="xs" variant="ghost"
                                      wire:click="$dispatch('show-recurring-details', { recurringExpenseId: {{ $recurringExpense->id }} })"
                                      aria-label="View {{ $recurringExpense->name }}">View</x-button>
                            <x-button size="xs" variant="ghost"
                                      wire:click="$dispatch('open-recurring-form', { recurringExpenseId: {{ $recurringExpense->id }} })"
                                      aria-label="Edit {{ $recurringExpense->name }}">Edit</x-button>
                            <x-button size="xs" variant="ghost" class="{{ $recurringExpense->is_active ? '!text-orange-600 dark:!text-orange-400' : '!text-green-700 dark:!text-green-400' }}"
                                      wire:click="$dispatch('confirm-toggle-recurring', { recurringExpenseId: {{ $recurringExpense->id }} })"
                                      aria-label="{{ $recurringExpense->is_active ? 'Pause' : 'Resume' }} {{ $recurringExpense->name }}">
                                {{ $recurringExpense->is_active ? 'Pause' : 'Resume' }}
                            </x-button>
                            <x-button size="xs" variant="ghost" class="!text-red-600 dark:!text-red-400"
                                      wire:click="$dispatch('confirm-delete-recurring', { recurringExpenseId: {{ $recurringExpense->id }} })"
                                      aria-label="Delete {{ $recurringExpense->name }}">Delete</x-button>
                        </div>
                    </x-card>
                @endforeach
            </div>

            @if(count($recurringExpenses) > $visible)
                <div class="mt-4 text-center">
                    <x-button variant="secondary" wire:click="loadMore" target="loadMore">
                        Load more
                        <span class="text-xs text-gray-500 dark:text-gray-400">({{ $visible }} of {{ count($recurringExpenses) }})</span>
                    </x-button>
                </div>
            @endif
        @elseif($search || $categoryFilter !== 'all' || $frequencyFilter !== 'all')
            <x-empty-state icon="fa-search" title="No matching recurring expenses"
                           description="Nothing matches your search or filters. Try widening them.">
                <x-button variant="secondary" wire:click="clearFilters" target="clearFilters">Clear filters</x-button>
            </x-empty-state>
        @else
            <x-empty-state icon="fa-sync-alt" title="No recurring expenses yet"
                           description="Add rent, subscriptions or other regular costs and they'll be recorded automatically.">
                <x-button icon="fa-plus" wire:click="$dispatch('open-recurring-form')">Add recurring expense</x-button>
            </x-empty-state>
        @endif
    </div>
</div>
