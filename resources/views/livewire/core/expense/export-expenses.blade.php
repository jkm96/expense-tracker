<div>
    <x-modal wire:model="showExportModal" title="Export expenses">
        <form id="expense-export-form" wire:submit="export" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-form-field label="Start date" for="export-start" error="startDate" required>
                    <x-input id="export-start" type="date" wire:model="startDate"/>
                </x-form-field>
                <x-form-field label="End date" for="export-end" error="endDate" required>
                    <x-input id="export-end" type="date" wire:model="endDate"/>
                </x-form-field>
            </div>

            <x-form-field label="Category" for="export-category" error="category" required>
                <x-select id="export-category" wire:model="category">
                    <option value="">Select a category</option>
                    <option value="all">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->value }}">{{ ucfirst($category->value) }}</option>
                    @endforeach
                </x-select>
            </x-form-field>
        </form>

        <x-slot:footer>
            <x-button variant="secondary" x-on:click="show = false">Cancel</x-button>
            <x-button type="submit" form="expense-export-form" icon="fa-file-export" target="export">Export</x-button>
        </x-slot:footer>
    </x-modal>
</div>
