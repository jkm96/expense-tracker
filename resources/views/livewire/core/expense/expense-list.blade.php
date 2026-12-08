<div class="mx-auto mt-5">
    <div class="mb-5">
        <div class="flex flex-col sm:flex-row justify-between w-full sm:w-auto">
            <h2 class="text-md font-bold sm:mb-0 sm:mr-4">Current Expenses</h2>

            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center">
                <input type="text" wire:model.live.debounce.500ms="search"
                       autocomplete="off"
                       autocapitalize="off"
                       class="px-1.5 py-0.5 bg-gray-800 text-sm mb-2 sm:mb-0 sm:mr-1 rounded border border-gray-500 focus:outline-none
                      focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50"
                       placeholder="🔍Search expenses ...">

                <div class="flex items-center space-x-1 mt-1 md:mt-0">
                    <select wire:model.live="filter"
                            class="w-1/2 sm:w-auto px-1.5 py-0.5 bg-gray-800 text-sm border rounded border-gray-500 focus:outline-none
                           focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                        <option value="all">All</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->value }}">{{ ucfirst($category->value) }}</option>
                        @endforeach
                    </select>

                    <button wire:click="$dispatch('open-expense-export')"
                            class="w-1/2 bg-green-400 hover:bg-green-600 text-white text-sm px-1.5 py-0.5 rounded sm:mt-0">
                        Export
                    </button>
                </div>
            </div>
        </div>


        <!-- Expense Cards -->
        @forelse($expenses as $group => $groupedExpenses)
            <h3 class="text-md font-semibold mt-2 mb-2 underline">{{ $group }}</h3> <!-- Year - Month Header -->

            <!-- Total Amount for the Group -->
            <p class="text-green-600 text-xs mb-1">Spent: KES {{ number_format($totals[$group], 2) }}</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-1">
                @foreach($groupedExpenses as $expense)
                    <div class="p-2 shadow-md rounded bg-gray-700 hover:bg-gray-600">
                        <div class="flex justify-between mb-1">
                            <div class="flex items-center gap-x-1">
                                <span
                                    class="w-3 h-3 rounded-full {{ get_category_color($expense->category)[0] }}"></span>
                                <h2 class="font-semibold text-sm">{{ $expense->name }}</h2>
                            </div>
                            <p class="text-gray-300 text-xs">
                                <i class="fas fa-calendar-alt text-orange-400"></i>
                                {{ $expense->formatted_date }}
                            </p>
                        </div>

                        <hr class="mt-1 mb-1 border-gray-600">

                        <div class="flex items-center text-gray-400">
                            <p class="text-xs mt-1 mb-1 mr-1">
                                <i class="fas fa-folder-open text-yellow-400"></i>
                                {{ ucfirst($expense->category->value) }}
                            </p>
                            |
                            <p class="text-xs mt-1 mb-1 mr-1 ml-1">
                                <i class="fas fa-money-bill-wave text-green-600"></i>
                                <small class="text-xs">KES</small> {{ number_format($expense->amount, 2) }}
                            </p>
                        </div>

                        <!-- Content -->
                        <p class="text-sm">{{ $expense->notes }}</p>

                        <!-- Actions -->
                        <div class="mt-2 text-sm flex justify-end">
                            <button wire:click="$dispatch('show-expense-details', { expenseId: {{ $expense->id }} })"
                                    class="text-green-500 hover:underline mr-1">
                                View
                            </button>

                            <button wire:click="$dispatch('open-expense-form', { expenseId: {{ $expense->id }} })" class="text-blue-500 hover:underline">
                                Edit
                            </button>

                            <button
                                wire:click="$dispatch('confirm-delete-expense', { expenseId: {{ $expense->id }} })"
                                class="ml-1 hover:underline text-red-600"
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Horizontal line after each group -->
            @if (!$loop->last)
                <hr class="my-4 border-gray-500">
            @endif

        @empty
            <p>No expenses found</p>
        @endforelse
    </div>

    <!-- Pagination Links -->
    <div class="mt-4 text-center">
        @if($hasMorePages)
            <button wire:click="loadMore" class="px-1.5 py-1 bg-green-400 text-sm text-white rounded">
                Load More <span class="text-xs">({{ $expenses->flatten()->count() }} of {{ $totalExpenses }})</span>
            </button>
        @endif
    </div>
</div>
