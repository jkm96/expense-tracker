<div class="px-2 pb-2">
        <div class="mt-4 space-y-4">
            <div class="flex items-center">
                <h3 class="text-md font-semibold">Logout from Other Devices</h3>
            </div>

            <div class="flex flex-col sm:flex-row gap-2 items-stretch max-w-xl">
                <input
                    type="password"
                    autocomplete="off"
                    wire:model.defer="password"
                    placeholder="Enter your password to confirm ..."
                    class="sm:w-1/2 w-full text-sm p-1 bg-gray-700 border rounded focus:ring focus:ring-blue-300"
                />

                <button
                    wire:click="confirmLogoutOtherDevices"
                    class="inline-flex items-center justify-center gap-1 px-3 py-1 bg-red-600 hover:bg-red-700 text-white text-sm rounded-md transition-colors"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    Logout Other Devices
                </button>
            </div>

            <p class="text-sm text-red-500">
                For security reasons, please enter your password to perform this action.
            </p>
        </div>

        <!-- Logout Other Devices Confirmation Modal -->
        @if($showLogoutOtherDevicesModal)
            <div x-data="{ open: @entangle('showLogoutOtherDevicesModal') }" x-show="open"
                 class="fixed inset-0 bg-black bg-opacity-40 backdrop-blur-sm flex items-center justify-center z-50">

                <!-- Modal Content -->
                <div class="bg-gray-700 rounded-md shadow-lg w-96 p-4">
                    <h2 class="text-md font-bold mb-2">Confirm Logout Other Devices</h2>

                    <p class="text-sm">Are you sure you want to log out from all other devices?</p>

                    <div class="mt-4 flex justify-between space-x-4">
                        <button @click="open = false"
                                class="bg-gray-100 hover:bg-gray-200 text-gray-800 text-sm py-1 px-2 rounded">
                            Cancel
                        </button>
                        <button wire:click="logoutOtherDevices"
                                class="bg-red-600 hover:bg-red-700 text-white text-sm py-1 px-2 rounded">
                            Logout
                        </button>
                    </div>
                </div>
            </div>
        @endif
</div>
