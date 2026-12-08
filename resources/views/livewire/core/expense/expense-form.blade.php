<div>
    <!-- Floating add button (mobile; the page header has one on larger screens) -->
    <button type="button" wire:click="open"
            class="fixed bottom-6 right-4 z-30 flex h-14 w-14 items-center justify-center rounded-full bg-brand-600 text-white shadow-lg transition hover:bg-brand-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 sm:hidden"
            style="margin-bottom: env(safe-area-inset-bottom)"
            aria-label="Add expense">
        <i class="fas fa-plus text-xl" aria-hidden="true"></i>
    </button>

    <x-modal wire:model="showForm" close="close" :title="$expense_id ? 'Edit expense' : 'Add expense'">
        <form id="expense-form" wire:submit="save" class="space-y-4">
            <x-form-field label="Name" for="expense-name" error="name" required>
                <x-input id="expense-name" wire:model="name" placeholder="e.g. Groceries" autocomplete="off"/>
            </x-form-field>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-form-field :label="'Amount (' . \App\Utils\Helpers\Money::currency() . ')'" for="expense-amount" error="amount" required>
                    <x-input id="expense-amount" type="number" step="0.01" min="0" inputmode="decimal" wire:model="amount" placeholder="0.00"/>
                </x-form-field>

                <x-form-field label="Date" for="expense-date" error="date" required>
                    <x-input id="expense-date" type="date" wire:model="date"/>
                </x-form-field>
            </div>

            <x-form-field label="Category" for="expense-category-input" error="category" required>
                <x-select id="expense-category-input" wire:model="category">
                    <option value="">Select a category</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->value }}">{{ ucfirst($category->value) }}</option>
                    @endforeach
                </x-select>
            </x-form-field>

            <x-form-field label="Notes" for="expense-notes" error="notes" hint="Optional">
                <x-textarea id="expense-notes" wire:model="notes" placeholder="Anything worth remembering"/>
            </x-form-field>
        </form>

        <x-slot:footer>
            <x-button variant="secondary" wire:click="close">Cancel</x-button>
            <x-button type="submit" form="expense-form" target="save">{{ $expense_id ? 'Save changes' : 'Add expense' }}</x-button>
        </x-slot:footer>
    </x-modal>
</div>
