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
            <div class="bg-gray-700 rounded-md shadow-lg w-96 p-3 md:mr-0 md:ml-0 mr-1 ml-1">
                <h2 class="text-lg font-bold mb-4">{{ $expense_id ? 'Edit Expense' : 'Add Expense' }}</h2>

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
                        <input type="date" wire:model="date"
                               class="w-full p-2 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                        @error('date') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-4">
                        <select wire:model="category"
                                class="w-full p-2 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none
                                focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                            <option value="">Select Category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->value }}">{{ ucfirst($category->value) }}</option>
                            @endforeach
                        </select>
                        @error('category') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-4">
                    <textarea wire:model="notes" placeholder="Notes"
                              class="w-full p-2 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none
                              focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50"></textarea>
                        @error('notes') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-between">
                        <button type="button" wire:click="close"
                                class="bg-red-600 text-white text-sm py-1 px-2 rounded shadow hover:bg-red-500 transition">
                            Cancel
                        </button>

                        <button type="submit"
                                class="bg-green-500 text-white text-sm py-1 px-2 rounded shadow hover:bg-green-600 transition">
                            {{ $expense_id ? 'Update' : 'Add' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @script
    <script>
        $(document).ready(function () {
            let modalStateDetails = JSON.parse(localStorage.getItem('showExpenseForm'));
            if (modalStateDetails && modalStateDetails.showForm === true) {
                $wire.dispatch('open-expense-form', {expenseId: modalStateDetails.expenseId ?? null});
            }
        });

        $wire.on('expense-form-updated', (event) => {
            localStorage.setItem('showExpenseForm', JSON.stringify(event.details));
        });
    </script>
    @endscript
</div>
