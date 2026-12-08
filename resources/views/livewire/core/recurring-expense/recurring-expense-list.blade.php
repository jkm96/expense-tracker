<div>
    <x-page-header title="Recurring expenses" subtitle="Bills and subscriptions that are recorded for you automatically.">
        <x-slot:actions>
            <x-button variant="secondary" icon="fa-file-export" wire:click="$dispatch('open-recurring-export')">Export</x-button>
            <x-button icon="fa-plus" wire:click="$dispatch('open-recurring-form')" class="hidden sm:inline-flex">Add recurring</x-button>
        </x-slot:actions>
    </x-page-header>

    <!-- Filters -->
    <x-card class="mb-6">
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
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach(collect($recurringExpenses)->take($visible) as $recurringExpense)
                    <x-card wire:key="recurring-{{ $recurringExpense->id }}" class="flex flex-col transition hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="truncate font-semibold">{{ $recurringExpense->name }}</h3>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <x-badge>
                                        <x-status-dot :color="get_category_color($recurringExpense->category)[1]" :label="ucfirst($recurringExpense->category->value)"/>
                                    </x-badge>
                                    <x-badge color="blue">
                                        <i class="fas fa-sync-alt" aria-hidden="true"></i> {{ ucfirst($recurringExpense->frequency->value) }}
                                    </x-badge>
                                </div>
                            </div>
                            <x-money :amount="$recurringExpense->amount" class="shrink-0 font-semibold"/>
                        </div>

                        <dl class="mt-3 space-y-1 text-xs text-gray-500 dark:text-gray-400">
                            <div class="flex items-center gap-1.5">
                                <dt><i class="fas fa-clock w-3" aria-hidden="true"></i><span class="sr-only">Next run</span></dt>
                                <dd>
                                    @if($recurringExpense->is_active && $recurringExpense->next_process_at)
                                        Next: {{ format_datetime($recurringExpense->next_process_at) }}
                                    @else
                                        Not scheduled
                                    @endif
                                </dd>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <dt><i class="fas fa-calendar-alt w-3" aria-hidden="true"></i><span class="sr-only">Started</span></dt>
                                <dd>Since {{ format_date($recurringExpense->start_date) }}</dd>
                            </div>
                        </dl>

                        @if($recurringExpense->notes)
                            <p class="mt-3 line-clamp-2 text-sm text-gray-600 dark:text-gray-300">{{ $recurringExpense->notes }}</p>
                        @endif

                        <div class="mt-auto flex items-center justify-between gap-2 pt-3">
                            <x-status-dot :color="$recurringExpense->is_active ? 'bg-green-500' : 'bg-gray-400'"
                                          :pulse="$recurringExpense->is_active"
                                          :label="$recurringExpense->is_active ? 'Active' : 'Paused'"
                                          class="text-xs font-medium"/>
                            <div class="flex gap-1">
                                <x-button size="sm" variant="ghost" icon="fa-eye"
                                          wire:click="$dispatch('show-recurring-details', { recurringExpenseId: {{ $recurringExpense->id }} })"
                                          aria-label="View {{ $recurringExpense->name }}"><span class="sr-only sm:not-sr-only">View</span></x-button>
                                <x-button size="sm" variant="ghost" icon="fa-pen"
                                          wire:click="$dispatch('open-recurring-form', { recurringExpenseId: {{ $recurringExpense->id }} })"
                                          aria-label="Edit {{ $recurringExpense->name }}"><span class="sr-only sm:not-sr-only">Edit</span></x-button>
                                <x-button size="sm" variant="ghost" :icon="$recurringExpense->is_active ? 'fa-pause' : 'fa-play'"
                                          wire:click="$dispatch('confirm-toggle-recurring', { recurringExpenseId: {{ $recurringExpense->id }} })"
                                          aria-label="{{ $recurringExpense->is_active ? 'Pause' : 'Resume' }} {{ $recurringExpense->name }}">
                                    <span class="sr-only sm:not-sr-only">{{ $recurringExpense->is_active ? 'Pause' : 'Resume' }}</span>
                                </x-button>
                                <x-button size="sm" variant="ghost" icon="fa-trash" class="!text-red-600 dark:!text-red-400"
                                          wire:click="$dispatch('confirm-delete-recurring', { recurringExpenseId: {{ $recurringExpense->id }} })"
                                          aria-label="Delete {{ $recurringExpense->name }}"><span class="sr-only sm:not-sr-only">Delete</span></x-button>
                            </div>
                        </div>
                    </x-card>
                @endforeach
            </div>

            @if(count($recurringExpenses) > $visible)
                <div class="mt-6 text-center">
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
