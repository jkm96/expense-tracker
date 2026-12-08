<x-card>
    <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <h3 class="flex items-center gap-2 font-semibold">
            <i class="fas fa-history text-brand-600 dark:text-brand-400" aria-hidden="true"></i> Audit log
        </h3>

        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 lg:w-2/3">
            <div>
                <label for="audit-search" class="sr-only">Search logs</label>
                <x-input id="audit-search" type="search" icon="fa-search" wire:model.live.debounce.500ms="search"
                         autocomplete="off" placeholder="Search logs"/>
            </div>
            <div>
                <label for="audit-action" class="sr-only">Action</label>
                <x-select id="audit-action" wire:model.live="actionFilter">
                    <option value="all">All actions</option>
                    @foreach($auditActions as $action)
                        <option value="{{ $action->value }}">{{ ucfirst($action->value) }}</option>
                    @endforeach
                </x-select>
            </div>
            <div>
                <label for="audit-per-page" class="sr-only">Results per page</label>
                <x-select id="audit-per-page" wire:model.live="perPage">
                    <option value="5">5 per page</option>
                    <option value="10">10 per page</option>
                    <option value="20">20 per page</option>
                </x-select>
            </div>
        </div>
    </div>

    <div class="relative">
        <div wire:loading.flex wire:target="search, actionFilter, perPage, previousPage, nextPage"
             class="absolute inset-0 z-10 hidden items-center justify-center rounded-lg bg-white/60 dark:bg-gray-800/60">
            <i class="fas fa-spinner fa-spin text-xl text-gray-400" aria-hidden="true"></i>
            <span class="sr-only">Loading</span>
        </div>

        @if($auditLogs->isNotEmpty())
            <ul class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($auditLogs as $log)
                    @php $expanded = !empty($expandedLogs[$log->id]); @endphp
                    <li wire:key="log-{{ $log->id }}" class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex min-w-0 items-start gap-3">
                                <i class="{{ $log->action_traits['icon'] }} {{ $log->action_traits['color'] }} mt-1" aria-hidden="true"></i>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full border {{ $log->action_traits['border'] }} px-2 text-xs font-semibold">{{ $log->action }}</span>
                                        <span class="truncate text-sm font-medium">{{ $log->formatted_model }} #{{ $log->model_id }}</span>
                                    </div>
                                    <p class="mt-1 text-sm">{{ $log->activity }}</p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-gray-500 dark:text-gray-400">
                                        <span><i class="fas fa-user mr-1" aria-hidden="true"></i>{{ $log->actor ?: $log->user->username }}</span>
                                        <span><i class="fas fa-clock mr-1" aria-hidden="true"></i>{{ $log->formatted_created_at }}</span>
                                        <span><i class="fas fa-network-wired mr-1" aria-hidden="true"></i>{{ $log->ip_address }}</span>
                                    </p>
                                </div>
                            </div>

                            <button type="button" wire:click="toggleLog({{ $log->id }})"
                                    class="rounded-md p-1.5 text-gray-500 dark:text-gray-400 hover:bg-gray-100 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:hover:bg-gray-700 dark:hover:text-gray-200"
                                    aria-expanded="{{ $expanded ? 'true' : 'false' }}" aria-controls="log-changes-{{ $log->id }}">
                                <i class="fas {{ $expanded ? 'fa-chevron-up' : 'fa-chevron-down' }}" aria-hidden="true"></i>
                                <span class="sr-only">{{ $expanded ? 'Hide' : 'Show' }} changes</span>
                            </button>
                        </div>

                        @if($expanded)
                            <div id="log-changes-{{ $log->id }}" class="mt-3 border-t border-gray-200 pt-3 dark:border-gray-700">
                                <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Changes</p>
                                <pre class="max-h-48 overflow-auto whitespace-pre-wrap rounded-md bg-gray-50 p-3 text-xs dark:bg-gray-900">{{ json_encode($filteredChanges[$log->id] ?? [], JSON_PRETTY_PRINT) }}</pre>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <x-empty-state icon="fa-history" title="No activity found"
                           :description="$search || $actionFilter !== 'all' ? 'Try a different search or action.' : 'Changes to your data will appear here.'"/>
        @endif
    </div>

    <x-pager :paginator="$auditLogs" class="mt-4"/>
</x-card>
