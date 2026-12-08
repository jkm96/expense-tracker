<div>
        @if($showToggleModal && $selectedExpense)
            <div x-data="{ open: @entangle('showToggleModal') }" x-show="open"
                 class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm flex items-center justify-center z-50">

                <div @click.outside="open = false"
                     class="bg-gray-700 rounded-md shadow-lg w-96 p-3 md:mr-0 md:ml-0 mr-1 ml-1">
                    <h2 class="text-md font-bold">
                        {{ $selectedExpense->is_active ? 'Stop Recurring Expense' : 'Resume Recurring Expense' }}
                    </h2>

                    <p class="mt-2 text-sm">
                        {{ $selectedExpense->is_active
                            ? 'Are you sure you want to stop this recurring expense? This action will deactivate it.'
                            : 'Are you sure you want to resume this recurring expense? This will reactivate it.' }}
                    </p>

                    <div class="mt-2 flex justify-between space-x-4">
                        <button @click="open = false"
                                class="bg-gray-100 hover:bg-gray-200 text-gray-800 text-sm px-2 py-1 rounded">
                            Cancel
                        </button>

                        <button wire:click="toggle"
                                class="{{ $selectedExpense->is_active ? 'bg-orange-500 hover:bg-orange-600' : 'bg-green-500 hover:bg-green-600' }} text-white text-sm px-2 py-1 rounded">
                            {{ $selectedExpense->is_active ? 'Stop' : 'Resume' }}
                        </button>
                    </div>
                </div>
            </div>
        @endif
</div>
