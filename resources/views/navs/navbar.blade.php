@php
    $navItems = config('navigation', []);
    $linkBase = 'inline-flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500';
    $linkActive = 'bg-brand-50 text-brand-700 dark:bg-gray-800 dark:text-white';
    $linkIdle = 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white';
@endphp

<header x-data="{ mobileOpen: false }"
        @keydown.escape.window="mobileOpen = false"
        class="sticky top-0 z-40 border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-950">
    <nav class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8" aria-label="Main">
        <!-- Brand -->
        <a href="{{ auth()->check() ? route('user.dashboard') : route('home') }}"
           class="flex items-center gap-2 rounded-md text-lg font-bold text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-white">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-500 text-white">
                <i class="fas fa-wallet text-sm" aria-hidden="true"></i>
            </span>
            <span>Expense Tracker</span>
        </a>

        @auth
            <!-- Primary links (desktop) -->
            <ul class="hidden flex-1 items-center gap-1 md:flex">
                @foreach($navItems as $item)
                    @php $active = request()->routeIs($item['active']); @endphp
                    <li>
                        <a href="{{ route($item['route']) }}"
                           @class([$linkBase, $active ? $linkActive : $linkIdle])
                           @if($active) aria-current="page" @endif>
                            <i class="fas {{ $item['icon'] }} w-4 text-center" aria-hidden="true"></i>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="flex items-center gap-1 sm:gap-2">
                <!-- Theme -->
                <button type="button" x-data="{ dark: document.documentElement.classList.contains('dark') }"
                        x-on:click="window.theme.toggle()"
                        x-on:theme-changed.window="dark = $event.detail.theme === 'dark'"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-md text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white"
                        x-bind:aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'" aria-label="Toggle theme">
                    <i class="fas" x-bind:class="dark ? 'fa-sun' : 'fa-moon'" aria-hidden="true"></i>
                </button>

                <!-- Notifications -->
                <livewire:core.user-notifications/>

                <!-- User menu -->
                <div x-data="{ open: false }" @keydown.escape="open = false" class="relative">
                    <button type="button" @click="open = !open"
                            :aria-expanded="open.toString()" aria-haspopup="true" aria-controls="user-menu"
                            class="flex items-center rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                        <span class="sr-only">Open user menu</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-200 text-sm font-semibold uppercase text-gray-700 dark:bg-gray-700 dark:text-gray-100"
                              aria-hidden="true">
                            {{ \Illuminate\Support\Str::substr(auth()->user()->username ?? auth()->user()->email, 0, 1) }}
                        </span>
                    </button>

                    <div id="user-menu" x-show="open" x-cloak @click.outside="open = false"
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         class="absolute right-0 mt-2 w-56 origin-top-right overflow-hidden rounded-lg bg-white shadow-lg ring-1 ring-black/5 dark:bg-gray-800 dark:ring-white/10">
                        <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-700">
                            <p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ auth()->user()->username }}</p>
                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->email }}</p>
                        </div>
                        <a href="{{ route('settings.manage') }}"
                           class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus-visible:bg-gray-700">
                            <i class="fas fa-cog w-4" aria-hidden="true"></i> Settings
                        </a>
                        <div class="border-t border-gray-100 dark:border-gray-700">
                            <livewire:auth.logout-user/>
                        </div>
                    </div>
                </div>

                <!-- Mobile menu toggle -->
                <button type="button" @click="mobileOpen = !mobileOpen"
                        :aria-expanded="mobileOpen.toString()" aria-controls="mobile-menu"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-md text-gray-600 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-gray-300 dark:hover:bg-gray-800 md:hidden">
                    <span class="sr-only" x-text="mobileOpen ? 'Close menu' : 'Open menu'">Open menu</span>
                    <i class="fas" :class="mobileOpen ? 'fa-times' : 'fa-bars'" aria-hidden="true"></i>
                </button>
            </div>
        @else
            <div class="flex items-center gap-2">
                <button type="button" x-data="{ dark: document.documentElement.classList.contains('dark') }"
                        x-on:click="window.theme.toggle()"
                        x-on:theme-changed.window="dark = $event.detail.theme === 'dark'"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-md text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white"
                        x-bind:aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'" aria-label="Toggle theme">
                    <i class="fas" x-bind:class="dark ? 'fa-sun' : 'fa-moon'" aria-hidden="true"></i>
                </button>
                <a href="{{ route('login.user') }}"
                   class="rounded-md px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-gray-200 dark:hover:bg-gray-800">
                    Log in
                </a>
                <a href="{{ route('register.user') }}"
                   class="rounded-md bg-brand-600 px-3 py-2 text-sm font-medium text-white hover:bg-brand-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900">
                    Sign up
                </a>
            </div>
        @endauth
    </nav>

    @auth
        <!-- Mobile menu -->
        <div id="mobile-menu" x-show="mobileOpen" x-cloak @click.outside="mobileOpen = false"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="border-t border-gray-200 bg-white px-4 pb-3 pt-2 dark:border-gray-800 dark:bg-gray-950 md:hidden">
            <ul class="space-y-1">
                @foreach($navItems as $item)
                    @php $active = request()->routeIs($item['active']); @endphp
                    <li>
                        <a href="{{ route($item['route']) }}"
                           @class([$linkBase, 'flex w-full', $active ? $linkActive : $linkIdle])
                           @if($active) aria-current="page" @endif>
                            <i class="fas {{ $item['icon'] }} w-4 text-center" aria-hidden="true"></i>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endauth
</header>
