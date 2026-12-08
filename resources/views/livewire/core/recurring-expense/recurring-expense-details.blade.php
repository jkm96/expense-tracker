<div>
    <x-modal wire:model="showDetailsModal" close="close" max-width="lg" title="Recurring expense details">
        @if(!empty($selectedExpense))
            <div class="mb-4 flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold">{{ ucfirst($selectedExpense->name) }}</h3>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                        <x-badge>
                            <x-status-dot :color="get_category_color($selectedExpense->category)[1]" :label="ucfirst($selectedExpense->category->value)"/>
                        </x-badge>
                        <x-badge color="blue">{{ ucfirst($selectedExpense->frequency->value) }}</x-badge>
                        <x-badge :color="$selectedExpense->is_active ? 'green' : 'gray'">
                            {{ $selectedExpense->is_active ? 'Active' : 'Paused' }}
                        </x-badge>
                    </div>
                </div>
                <x-money :amount="$selectedExpense->amount" class="text-xl font-bold"/>
            </div>

            <dl class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-gray-500 dark:text-gray-400">Start date</dt>
                    <dd class="text-right">{{ format_datetime($selectedExpense->start_date) }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-gray-500 dark:text-gray-400">Last processed</dt>
                    <dd class="text-right">{{ format_datetime($selectedExpense->last_processed_at) ?: '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-gray-500 dark:text-gray-400">Next run</dt>
                    <dd class="text-right">{{ format_datetime($selectedExpense->next_process_at) ?: '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-gray-500 dark:text-gray-400">Execution day(s)</dt>
                    <dd class="text-right">{{ $selectedExpense->execution_days ?: '—' }}</dd>
                </div>
                <div class="py-2">
                    <dt class="text-gray-500 dark:text-gray-400">Notes</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $selectedExpense->notes ?: '—' }}</dd>
                </div>
            </dl>

            <h4 class="mb-2 mt-4 text-sm font-semibold">Generated expenses</h4>
            @if($selectedExpense->generatedExpenses->isNotEmpty())
                <ul class="max-h-60 divide-y divide-gray-200 overflow-y-auto rounded-lg border border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
                    @foreach($selectedExpense->generatedExpenses as $expense)
                        <li class="flex items-center justify-between gap-4 px-3 py-2">
                            <span class="text-gray-600 dark:text-gray-300">{{ format_datetime($expense->created_at) }}</span>
                            <x-money :amount="$expense->amount" class="font-medium"/>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="rounded-lg border border-dashed border-gray-300 px-3 py-4 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                    No expenses generated yet.
                </p>
            @endif
        @endif

        <x-slot:footer>
            <x-button variant="secondary" wire:click="close">Close</x-button>
        </x-slot:footer>
    </x-modal>
</div>
