<div>
    @php $active = (bool) $selectedExpense?->is_active; @endphp
    <x-confirm-modal wire:model="showToggleModal" confirm="toggle"
                     :title="$active ? 'Pause recurring expense' : 'Resume recurring expense'"
                     :confirm-label="$active ? 'Pause' : 'Resume'"
                     :variant="$active ? 'warning' : 'primary'">
        {{ $active
            ? 'This recurring expense will stop being recorded until you resume it.'
            : 'This recurring expense will be recorded again on its schedule.' }}
    </x-confirm-modal>
</div>
