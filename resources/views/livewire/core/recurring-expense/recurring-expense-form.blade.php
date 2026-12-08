<div>
    <!-- Floating Add Button -->
    <button wire:click="open"
            class="fixed bottom-16 right-4 bg-green-400 hover:bg-green-700 text-white w-14 h-14 flex items-center justify-center rounded-full shadow-lg transition">
        <i class="fas fa-plus text-xl"></i>
    </button>

    <!-- Expense Form (Modal Style) -->
    @if ($showForm)
        <div wire:click.self="close"
             class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm flex items-center justify-center z-50">
            <div
                class="max-h-[400px] overflow-y-auto bg-gray-700 rounded-lg shadow-lg w-96 p-3 md:mr-0 md:ml-0 mr-1 ml-1">
                <h2 class="text-lg font-bold mb-4">{{ $recurring_expense_id ? 'Edit Recurring Expense' : 'Add Recurring Expense' }}</h2>

                <form wire:submit.prevent="save" class="space-y-3">
                    <div class="mb-4">
                        <input type="text" wire:model="name" placeholder="Expense Name"
                               class="w-full p-2 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                        @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-4">
                        <input type="number" wire:model="amount" placeholder="Amount"
                               class="w-full p-2 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                        @error('amount') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-4">
                        <select wire:model="category"
                                class="w-full p-2 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                            <option value="">Select Category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->value }}">{{ ucfirst($category->value) }}</option>
                            @endforeach
                        </select>
                        @error('category') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-4">
                        <input type="datetime-local" wire:model="start_date" placeholder="Start date"
                               class="w-full p-2 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                        <p class="text-xs text-gray-400">Select the starting date for the recurring expense.</p>
                        @error('start_date') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-2">
                        <select id="frequency" wire:model.live="frequency" required
                                class="w-full p-2 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                            <option value="">Select Frequency</option>
                            @foreach($frequencies as $freq)
                                <option value="{{ $freq->value }}">{{ ucfirst($freq->value) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Show when Daily is selected -->
                    @if($frequency == 'daily')
                        <div class="mb-2">
                            <label class="text-xs text-gray-400">Select Days:</label>
                            <div class="grid grid-cols-7 gap-2 justify-center">
                                @foreach($daysOfWeek as $key => $day)
                                    <label class="flex flex-col items-center space-y-1">
                                        <input type="checkbox" wire:model="days" value="{{ $key }}"
                                               class="rounded-full w-3 h-3 text-blue-500 border-gray-400 focus:ring-2 focus:ring-blue-300">
                                        <span class="text-xs">{{ ucfirst($key) }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('days') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <!-- Show when Weekly is selected -->
                    @if($frequency === 'weekly')
                        <div class="mb-2">
                            <label class="text-xs text-gray-400">Select Day:</label>
                            <select wire:model="dayOfWeek"
                                    class="w-full p-2 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                                <option value="">Select a Day</option>
                                @foreach($daysOfWeek as $key => $day)
                                    <option value="{{ strtolower($day) }}">{{ $day }}</option>
                                @endforeach
                            </select>
                            @error('dayOfWeek') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <!-- Show when Monthly is selected -->
                    @if($frequency === 'monthly')
                        <div class="mb-2">
                            <label class="text-xs text-gray-400">Select Date:</label>
                            <input type="datetime-local" wire:model="dayOfMonth" placeholder="Select date"
                                   class="w-full p-2 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                            @error('dayOfMonth') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <div class="flex justify-between">
                        <button type="button" wire:click="close"
                                class="bg-red-600 text-white text-sm px-2 py-1 rounded shadow hover:bg-red-500 transition">
                            Cancel
                        </button>

                        <button type="submit"
                                class="bg-green-500 text-white text-sm px-2 py-1 rounded shadow hover:bg-green-600 transition">
                            {{ $recurring_expense_id ? 'Update' : 'Add' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @script
    <script>
        $(document).ready(function () {
            let recurringFormState = JSON.parse(localStorage.getItem('showRecurringForm'));
            if (recurringFormState && recurringFormState.showForm === true) {
                $wire.dispatch('open-recurring-form', {recurringExpenseId: recurringFormState.recurringExpenseId ?? null});
            }
        });

        $wire.on('recurring-form-updated', (event) => {
            localStorage.setItem('showRecurringForm', JSON.stringify(event.details));
        });
    </script>
    @endscript
</div>
