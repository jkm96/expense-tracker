<div class="mx-auto mt-2">
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-4">
        <h2 class="text-md font-bold mb-2 sm:mb-0">Recurring Expenses</h2>

        <div class="flex items-center space-x-2">
            <!-- Category Filter -->
            <select wire:model.live="categoryFilter"
                    class="w-full px-1.5 py-0.5 bg-gray-800 text-sm border rounded  border-gray-500 focus:outline-none
                              focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                <option value="all">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->value }}">{{ ucfirst($category->value) }}</option>
                @endforeach
            </select>

            <!-- Frequency Filter -->
            <select wire:model.live="frequencyFilter"
                    class="w-full px-1.5 py-0.5 bg-gray-800 text-sm border rounded  border-gray-500 focus:outline-none
                              focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                <option value="all">All Frequencies</option>
                @foreach($frequencies as $freq)
                    <option value="{{ $freq->value }}">{{ ucfirst($freq->value) }}</option>
                @endforeach
            </select>

            <button wire:click="$dispatch('open-recurring-export')"
                    class="bg-green-400 hover:bg-green-600 text-white text-sm px-1.5 py-0.5 rounded ml-1">
                Export
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-1">
        @forelse($recurringExpenses as $recurringExpense)
            <div class="p-2 shadow-md rounded bg-gray-700 hover:bg-gray-600">
                <div class="flex justify-between mb-1">
                    <div class="flex items-center gap-x-1">
                        @if($recurringExpense->is_active)
                            <span class="relative flex h-3 w-3">
                                <span
                                    class="animate-ping absolute inline-flex h-full w-full rounded-full {{ get_category_color($recurringExpense->category)[0] }} opacity-75"></span>
                                <span
                                    class="relative inline-flex rounded-full h-3 w-3 {{ get_category_color($recurringExpense->category)[1] }}"></span>
                            </span>
                        @else
                            <span
                                class="w-3 h-3 rounded-full {{ get_category_color($recurringExpense->category)[0] }}"></span>
                        @endif
                        <h2 class="font-semibold text-sm">{{ $recurringExpense->name }}</h2>
                    </div>
                    <div class="flex items-center gap-x-1">
                        <p class="text-gray-300 text-xs">
                            <i class="fas fa-sync-alt text-green-400"></i>
                            {{ ucfirst($recurringExpense->frequency->value) }}
                        </p>
                        |
                        <p class="text-xs">
                            <i class="fas fa-clock text-blue-400"></i>
                            {{ $recurringExpense->next_process_at?->format('jS M Y h:i A') }}
                        </p>
                    </div>
                </div>

                <hr class="mt-1 mb-1 border-gray-600">

                <div class="flex text-gray-400 items-center">
                    <p class="text-xs mt-1 mb-1 mr-1">
                        <i class="fas fa-folder-open text-yellow-400"></i>
                        {{ ucfirst($recurringExpense->category->value) }}
                    </p>
                    |
                    <p class="text-xs mt-1 mb-1 ml-1 mr-1">
                        <i class="fas fa-money-bill-wave text-green-600"></i>
                        KES {{ number_format($recurringExpense->amount, 2) }}
                    </p>
                    |
                    <p class="text-xs mt-1 mb-1 mr-1 ml-1">
                        <i class="fas fa-calendar-alt text-orange-400"></i>
                        {{ $recurringExpense->start_date->format('D, d M Y h:i A') }}
                    </p>
                </div>

                <!-- Content -->
                <p class="text-sm">{{ $recurringExpense->notes }}</p>

                <!-- Actions -->
                <div class="mt-2 text-sm flex justify-end">
                    <button wire:click="$dispatch('show-recurring-details', { recurringExpenseId: {{ $recurringExpense->id }} })"
                            class="text-green-500 hover:underline">
                        View
                    </button>

                    <button wire:click="$dispatch('open-recurring-form', { recurringExpenseId: {{ $recurringExpense->id }} })"
                            class="text-blue-500 ml-1 hover:underline">
                        Edit
                    </button>

                    <button wire:click="$dispatch('confirm-toggle-recurring', { recurringExpenseId: {{ $recurringExpense->id }} })"
                            class="ml-1 hover:underline {{ $recurringExpense->is_active ? 'text-orange-500' : 'text-green-500' }}">
                        {{ $recurringExpense->is_active ? 'Stop' : 'Resume' }}
                    </button>

                    <button
                        wire:click="$dispatch('confirm-delete-recurring', { recurringExpenseId: {{ $recurringExpense->id }} })"
                        class="ml-1 hover:underline text-red-600"
                    >
                        Delete
                    </button>
                </div>
            </div>
        @empty
            <p>No recurring expenses found</p>
        @endforelse
    </div>
</div>
