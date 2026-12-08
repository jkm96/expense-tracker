<div>
    <!-- Floating add button (mobile; the page header has one on larger screens) -->
    <button type="button" wire:click="open"
            class="fixed bottom-6 right-4 z-30 flex h-14 w-14 items-center justify-center rounded-full bg-brand-600 text-white shadow-lg transition hover:bg-brand-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 sm:hidden"
            style="margin-bottom: env(safe-area-inset-bottom)"
            aria-label="Add recurring expense">
        <i class="fas fa-plus text-xl" aria-hidden="true"></i>
    </button>

    <x-modal wire:model="showForm" close="close" max-width="lg"
             :title="$recurring_expense_id ? 'Edit recurring expense' : 'Add recurring expense'">
        <form id="recurring-form" wire:submit="save" class="space-y-4">
            <x-form-field label="Name" for="recurring-name" error="name" required>
                <x-input id="recurring-name" wire:model="name" placeholder="e.g. Rent" autocomplete="off"/>
            </x-form-field>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-form-field :label="'Amount (' . \App\Utils\Helpers\Money::currency() . ')'" for="recurring-amount" error="amount" required>
                    <x-input id="recurring-amount" type="number" step="0.01" min="0" inputmode="decimal" wire:model="amount" placeholder="0.00"/>
                </x-form-field>

                <x-form-field label="Category" for="recurring-category-input" error="category" required>
                    <x-select id="recurring-category-input" wire:model="category">
                        <option value="">Select a category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->value }}">{{ ucfirst($category->value) }}</option>
                        @endforeach
                    </x-select>
                </x-form-field>
            </div>

            <x-form-field label="Start date" for="recurring-start" error="start_date" hint="When the recurring expense begins." required>
                <x-input id="recurring-start" type="datetime-local" wire:model="start_date"/>
            </x-form-field>

            <!-- Schedule -->
            <fieldset class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                <legend class="px-1 text-sm font-medium">Schedule</legend>

                <x-form-field label="Frequency" for="recurring-frequency-input" error="frequency" required>
                    <x-select id="recurring-frequency-input" wire:model.live="frequency">
                        <option value="">Select a frequency</option>
                        @foreach($frequencies as $freq)
                            <option value="{{ $freq->value }}">{{ ucfirst($freq->value) }}</option>
                        @endforeach
                    </x-select>
                </x-form-field>

                @if($frequency === 'daily')
                    <fieldset class="mt-4">
                        <legend class="mb-2 text-sm font-medium text-gray-700 dark:text-gray-200">Days</legend>
                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-7">
                            @foreach($daysOfWeek as $key => $day)
                                <label class="flex cursor-pointer items-center justify-center gap-1.5 rounded-md border border-gray-300 px-2 py-1.5 text-xs font-medium has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-700 dark:border-gray-600 dark:has-[:checked]:bg-brand-900/30 dark:has-[:checked]:text-brand-300">
                                    <input type="checkbox" wire:model="days" value="{{ $key }}"
                                           class="form-checkbox h-3.5 w-3.5 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-900">
                                    <span title="{{ $day }}">{{ ucfirst($key) }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error for="days"/>
                    </fieldset>
                @endif

                @if($frequency === 'weekly')
                    <x-form-field class="mt-4" label="Day of the week" for="recurring-weekday" error="dayOfWeek" required>
                        <x-select id="recurring-weekday" wire:model="dayOfWeek">
                            <option value="">Select a day</option>
                            @foreach($daysOfWeek as $key => $day)
                                <option value="{{ strtolower($day) }}">{{ $day }}</option>
                            @endforeach
                        </x-select>
                    </x-form-field>
                @endif

                @if($frequency === 'monthly')
                    <x-form-field class="mt-4" label="Day and time each month" for="recurring-monthday" error="dayOfMonth"
                                  hint="The day of the month and time this expense is recorded." required>
                        <x-input id="recurring-monthday" type="datetime-local" wire:model="dayOfMonth"/>
                    </x-form-field>
                @endif
            </fieldset>
        </form>

        <x-slot:footer>
            <x-button variant="secondary" wire:click="close">Cancel</x-button>
            <x-button type="submit" form="recurring-form" target="save">{{ $recurring_expense_id ? 'Save changes' : 'Add recurring expense' }}</x-button>
        </x-slot:footer>
    </x-modal>
</div>
