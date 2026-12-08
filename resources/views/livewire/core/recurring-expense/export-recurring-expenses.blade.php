<div>
    <x-modal wire:model="showExportModal" title="Export recurring expenses">
        <form id="recurring-export-form" wire:submit="export" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-form-field label="Start date" for="recurring-export-start" error="startDate" required>
                    <x-input id="recurring-export-start" type="date" wire:model="startDate"/>
                </x-form-field>
                <x-form-field label="End date" for="recurring-export-end" error="endDate" required>
                    <x-input id="recurring-export-end" type="date" wire:model="endDate"/>
                </x-form-field>
            </div>

            <x-form-field label="Category" for="recurring-export-category" error="exportFields.category" required>
                <x-select id="recurring-export-category" wire:model="exportFields.category">
                    <option value="">Select a category</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->value }}">{{ ucfirst($category->value) }}</option>
                    @endforeach
                </x-select>
            </x-form-field>

            <x-form-field label="Frequency" for="recurring-export-frequency" error="exportFields.frequency" required>
                <x-select id="recurring-export-frequency" wire:model="exportFields.frequency">
                    <option value="">Select a frequency</option>
                    @foreach($frequencies as $frequency)
                        <option value="{{ $frequency->value }}">{{ ucfirst($frequency->value) }}</option>
                    @endforeach
                </x-select>
            </x-form-field>
        </form>

        <x-slot:footer>
            <x-button variant="secondary" x-on:click="show = false">Cancel</x-button>
            <x-button type="submit" form="recurring-export-form" icon="fa-file-export" target="export">Export</x-button>
        </x-slot:footer>
    </x-modal>
</div>
