<div>
        @if($showDetailsModal && !empty($selectedExpense))
            <div wire:click.self="close" x-data="{ open: @entangle('showDetailsModal') }"
                 x-show="open"
                 class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm flex items-center justify-center z-50">

                <div class="bg-gray-700 rounded-md shadow-lg w-[600px] p-3 md:mr-0 md:ml-0 mr-1 ml-1">
                    <h2 class="text-md font-bold mb-2">Recurring Expense Details</h2>

                    <div class="bg-gray-800 p-2 rounded-sm shadow text-sm">
                        <div class="space-y-1 text-gray-300">
                            <p><strong>Name:</strong> {{ ucfirst($selectedExpense->name) }}</p>
                            <p><strong>Category:</strong> {{ ucfirst($selectedExpense->category->value) }}</p>
                            <p><strong>Amount:</strong> KES {{ number_format($selectedExpense->amount, 2) }}</p>
                            <p><strong>Frequency:</strong> {{ $selectedExpense->frequency->name }}</p>
                            <p class="flex items-center"><strong class="mr-1">Status:</strong>
                                @if($selectedExpense->is_active)
                                    <span class="relative flex h-3 w-3 mr-0.5">
                                                    <span
                                                        class="animate-ping absolute inline-flex h-full w-full rounded-full {{ get_category_color($selectedExpense->category)[0] }} opacity-75"></span>
                                                    <span
                                                        class="relative inline-flex rounded-full h-3 w-3 {{ get_category_color($selectedExpense->category)[1] }}"></span>
                                                </span>
                                @else
                                    <span class="relative flex h-3 w-3 mr-0.5">
                                                    <span
                                                        class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                                    <span
                                                        class="relative inline-flex rounded-full h-3 w-3 bg-red-500"></span>
                                                </span>
                                @endif
                                {{ $selectedExpense->is_active ? 'Active' : 'Inactive' }}
                            </p>
                            <p><strong>Start
                                    Date:</strong> {{ $selectedExpense->start_date->format('D, jS M Y h:i A') }}
                            </p>
                            <p><strong>Last
                                    Processed:</strong> {{ $selectedExpense->last_processed_at?->format('D, jS M Y h:i A') }}
                            </p>
                            <p><strong>Next Process
                                    At:</strong> {{ $selectedExpense->next_process_at?->format('D, jS M Y h:i A') }}</p>
                            <p><strong>Note:</strong> {{ $selectedExpense->notes }}</p>
                            <p><strong>Execution Day(s):</strong> {{ $selectedExpense->execution_days }}</p>
                        </div>
                    </div>

                    <!-- Generated Expenses -->
                    <div class="mt-2">
                        <h3 class="text-md font-semibold text-white mb-2">Generated Expenses</h3>
                        <div class="overflow-y-auto max-h-60 bg-gray-800 p-2 rounded-sm shadow text-sm">
                            <ul class="space-y-1">
                                @forelse($selectedExpense->generatedExpenses as $expense)
                                    <li class="border-b border-gray-600 pb-2">
                                        <p><strong>Processed
                                                At:</strong> {{ $expense->created_at->format('D, jS M Y h:i A') }}</p>
                                        <p><strong>Amount:</strong> KES {{ number_format($expense->amount, 2) }}</p>
                                    </li>
                                @empty
                                    <p class="text-gray-400">No generated expenses yet.</p>
                                @endforelse
                            </ul>
                        </div>
                    </div>

                    <!-- Close Button -->
                    <div class="mt-2 flex justify-end space-x-4">
                        <button wire:click="close"
                                class="bg-red-600 hover:bg-red-500 text-sm px-2 py-1 rounded">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        @endif

    @script
    <script>
        $(document).ready(function () {
            let recurringViewState = JSON.parse(localStorage.getItem('showRecurringDetails'));
            if (recurringViewState && recurringViewState.showModal === true && recurringViewState.recurringExpenseId) {
                $wire.dispatch('show-recurring-details', {recurringExpenseId: recurringViewState.recurringExpenseId});
            }
        });

        $wire.on('recurring-details-updated', (event) => {
            localStorage.setItem('showRecurringDetails', JSON.stringify(event.details));
        });
    </script>
    @endscript
</div>
