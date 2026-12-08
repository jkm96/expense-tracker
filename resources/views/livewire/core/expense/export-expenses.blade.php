<div>
        @if($showExportModal)
            <div x-show="open"
                 x-transition.opacity
                 class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm flex items-center justify-center z-50">

                <div @click.outside="toggleExportModal"
                     class="bg-gray-700 rounded-md shadow-lg w-96 p-3 md:mr-0 md:ml-0 mr-1 ml-1">
                    <h2 class="text-md font-bold mb-4">Export Expenses</h2>

                    <div class="flex flex-row gap-4">
                        <div class="mb-4 w-1/2">
                            <label class="text-sm">Start date:</label>
                            <input type="date" wire:model="startDate"
                                   class="w-full p-1 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none focus:border-gray-400 focus:ring-1
                                   focus:ring-gray-400 focus:ring-opacity-50">
                            @error('startDate') <span
                                class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-4 w-1/2">
                            <label class="text-sm">End date:</label>
                            <input type="date" wire:model="endDate"
                                   class="w-full p-1 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none focus:border-gray-400 focus:ring-1
                                   focus:ring-gray-400 focus:ring-opacity-50">
                            @error('endDate') <span
                                class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="text-sm">Category:</label>
                        <select wire:model="category"
                                class="w-full p-1 text-sm bg-gray-700 border border-gray-500 rounded focus:outline-none
                                focus:border-gray-400 focus:ring-1 focus:ring-gray-400 focus:ring-opacity-50">
                            <option value="">Select Category</option>
                            <option value="all">All</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->value }}">{{ ucfirst($category->value) }}</option>
                            @endforeach
                        </select>
                        @error('category') <span
                            class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="mt-4 flex justify-between space-x-4">
                        <button wire:click="toggleExportModal"
                                class="bg-gray-100 hover:bg-gray-200 text-gray-800 text-sm px-1.5 py-0.5 rounded">
                            Cancel
                        </button>
                        <button wire:click="export"
                                class="bg-green-400 hover:bg-green-500 text-white text-sm px-1.5 py-0.5 rounded">
                            Export
                        </button>
                    </div>

                </div>
            </div>
        @endif
</div>
