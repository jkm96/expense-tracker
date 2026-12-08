<x-card :padding="false">
    <div class="flex items-center justify-between gap-4 border-b border-gray-200 px-4 py-3 sm:px-5 dark:border-gray-700">
        <div>
            <h3 class="flex items-center gap-2 font-semibold">
                <i class="fas fa-shield-alt text-brand-600 dark:text-brand-400" aria-hidden="true"></i> Active sessions
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400">Devices currently signed in to your account.</p>
        </div>
        <x-button size="sm" variant="ghost" icon="fa-sync-alt" wire:click="loadSessions" target="loadSessions"
                  aria-label="Refresh sessions">Refresh</x-button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800/60 dark:text-gray-400">
            <tr>
                <th scope="col" class="px-4 py-2.5 font-medium sm:px-5">Device</th>
                <th scope="col" class="px-4 py-2.5 font-medium">IP address</th>
                <th scope="col" class="px-4 py-2.5 font-medium">Last active</th>
                <th scope="col" class="px-4 py-2.5 text-right font-medium sm:px-5"><span class="sr-only">Actions</span></th>
            </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
            @forelse($sessions as $session)
                @php
                    $isCurrent = $session->id === session()->getId();
                    $deviceIcon = match ($session->deviceType) { 'mobile' => 'fa-mobile-alt', 'tablet' => 'fa-tablet-alt', default => 'fa-desktop' };
                @endphp
                <tr wire:key="session-{{ $session->id }}">
                    <td class="px-4 py-3 sm:px-5">
                        <div class="flex items-center gap-3">
                            <i class="fas {{ $deviceIcon }} w-5 text-center text-gray-400" aria-hidden="true"></i>
                            <div>
                                <div class="font-medium">{{ $session->deviceName }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $session->browserName }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">{{ $session->ip_address }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-gray-600 dark:text-gray-300">
                        {{ \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}
                    </td>
                    <td class="px-4 py-3 text-right sm:px-5">
                        @if($isCurrent)
                            <x-badge color="green"><x-status-dot color="bg-green-500" pulse label="This device"/></x-badge>
                        @else
                            <x-button size="sm" variant="danger" icon="fa-sign-out-alt"
                                      wire:click="confirmLogout('{{ $session->id }}')"
                                      target="confirmLogout('{{ $session->id }}')">Log out</x-button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No active sessions found.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <x-confirm-modal wire:model="showLogoutModal" title="Log out this session?" confirm="logoutSession" confirm-label="Log out">
        That device will need to sign in again to access your account.
    </x-confirm-modal>
</x-card>
