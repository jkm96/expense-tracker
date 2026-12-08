<div>
        @if($showDetailsModal && $selectedExpense)
            <div x-data="{ open: @entangle('showDetailsModal') }"
                 x-show="open"
                 x-transition.opacity
                 class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm flex items-center justify-center z-50">

                <div @click.outside="$wire.close()"
                     class="bg-gray-700 rounded-md shadow-lg w-96 p-3 md:mr-0 md:ml-0 mr-1 ml-1">
                    <h2 class="text-md font-bold mb-2">Expense Details</h2>

                    <div class="mt-2 space-y-1 text-gray-300 text-sm">
                        <p><strong>Name:</strong> {{ ucfirst($selectedExpense->name) }}</p>
                        <p>
                            <strong>Category:</strong> {{ ucfirst($selectedExpense->category->value) }}
                        </p>
                        <p><strong>Amount:</strong>
                            KES {{ number_format($selectedExpense->amount, 2) }}</p>
                        <p><strong>Creation
                                Date:</strong> {{ $selectedExpense->created_at->format('D, jS M Y h:i A') }}
                        </p>
                        <p><strong>Last
                                Modified:</strong> {{ $selectedExpense->updated_at?->format('D, jS M Y h:i A') }}
                        </p>
                        <p><strong>Note:</strong> {{ $selectedExpense->notes }}</p>
                    </div>

                    <div class="mt-2 flex justify-end space-x-4">
                        <button wire:click="close"
                                class="bg-red-600 hover:bg-red-500 text-sm py-1 px-2 rounded">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        @endif

    @script
    <script>
        $(document).ready(function () {
            let expenseViewState = JSON.parse(localStorage.getItem('showExpenseDetails'));
            if (expenseViewState && expenseViewState.showModal === true && expenseViewState.expenseId) {
                $wire.dispatch('show-expense-details', {expenseId: expenseViewState.expenseId});
            }
        });

        $wire.on('expense-details-updated', (event) => {
            localStorage.setItem('showExpenseDetails', JSON.stringify(event.details));
        });
    </script>
    @endscript
</div>
