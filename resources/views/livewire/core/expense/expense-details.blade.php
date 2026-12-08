<div>
    <x-modal wire:model="showDetailsModal" close="close" title="Expense details">
        @if($selectedExpense)
            <div class="mb-4 flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold">{{ ucfirst($selectedExpense->name) }}</h3>
                    <x-badge class="mt-1">
                        <x-status-dot :color="get_category_color($selectedExpense->category)[1]" :label="ucfirst($selectedExpense->category->value)"/>
                    </x-badge>
                </div>
                <x-money :amount="$selectedExpense->amount" class="text-xl font-bold"/>
            </div>

            <dl class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-gray-500 dark:text-gray-400">Date</dt>
                    <dd>{{ format_date($selectedExpense->date) }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-gray-500 dark:text-gray-400">Created</dt>
                    <dd>{{ format_datetime($selectedExpense->created_at) }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-gray-500 dark:text-gray-400">Last modified</dt>
                    <dd>{{ format_datetime($selectedExpense->updated_at) }}</dd>
                </div>
                <div class="py-2">
                    <dt class="text-gray-500 dark:text-gray-400">Notes</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $selectedExpense->notes ?: '—' }}</dd>
                </div>
            </dl>
        @endif

        <x-slot:footer>
            <x-button variant="secondary" wire:click="close">Close</x-button>
            @if($selectedExpense)
                <x-button icon="fa-pen"
                          x-on:click="$wire.close(); Livewire.dispatch('open-expense-form', { expenseId: {{ $selectedExpense->id }} })">Edit</x-button>
            @endif
        </x-slot:footer>
    </x-modal>
</div>
