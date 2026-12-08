<div>
    <button type="button" wire:click="logout" wire:loading.attr="disabled"
            class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-red-600 hover:bg-gray-100 focus:outline-none focus-visible:bg-gray-100 disabled:opacity-60 dark:text-red-400 dark:hover:bg-gray-700 dark:focus-visible:bg-gray-700">
        <i class="fas fa-sign-out-alt w-4" aria-hidden="true"></i>
        <span wire:loading.remove wire:target="logout">Log out</span>
        <span wire:loading wire:target="logout">Logging out…</span>
    </button>
</div>
