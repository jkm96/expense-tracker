<div>
        @if($showDeleteModal)
            <div x-data="{ open: @entangle('showDeleteModal') }" x-show="open"
                 class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm flex items-center justify-center z-50">

                <!-- Modal Content -->
                <div @click.outside="open = false"
                     class="bg-gray-700 rounded-md shadow-lg w-96 p-3 md:mr-0 md:ml-0 mr-1 ml-1">
                    <h2 class="text-md font-bold">Delete Expense</h2>

                    <p class="mt-2 text-sm">Are you sure you want to delete this recurring expense?
                        This action cannot be undone.</p>

                    <div class="mt-2 flex justify-between space-x-4">
                        <button @click="open = false"
                                class="bg-gray-100 hover:bg-gray-200 text-gray-800 text-sm px-2 py-1 rounded">
                            Cancel
                        </button>
                        <button wire:click="delete"
                                class="bg-red-600 hover:bg-red-700 text-sm px-2 py-1 rounded">
                            Delete
                        </button>
                    </div>
                </div>
            </div>
        @endif
</div>
