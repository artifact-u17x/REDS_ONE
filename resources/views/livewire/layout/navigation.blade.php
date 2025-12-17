<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('home') }}" wire:navigate>
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-2 sm:flex">

                    <div class="hidden sm:flex sm:items-center sm:ms-6">
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                            {{ __('Dashboard') }}
                        </x-nav-link>
                    </div>

                    @if(auth()->user()->role->title === 'Administrator')
                    
                    <div class="hidden sm:flex sm:items-center sm:ms-6">
                        <x-dropdown align="left" width="w-32" menuName="adminMenu"  >
                            
                            <x-slot name="trigger">
                                <x-nav-link :active="request()->routeIs('users.index')" >
                                    <div >{{__('Admin')}}</div>
                                    <x-nav-down-arrow />
                                </x-nav-link>
                            </x-slot>

                            <x-slot name="content">
                                <x-dropdown-link :href="route('users.index')" :active="request()->routeIs('users.index')" @click="adminMenu = ! adminMenu">
                                    {{ __('Users') }}
                                </x-dropdown-link>
                                
                                <x-dropdown-link :href="route('user-logs.index')"  :active="request()->routeIs('user-logs.index')" @click="adminMenu = ! adminMenu">
                                    {{ __('User Log') }}
                                </x-dropdown-link>

                                <x-dropdown-link :href="route('emails.index')" :active="request()->routeIs('emails.index')" @click="adminMenu = ! adminMenu">
                                        {{ __('Email Log') }}
                                </x-dropdown-link>
                                
                                <x-dropdown-link :href="route('blacklist.index')" :active="request()->routeIs('blacklist.index')" @click="adminMenu = ! adminMenu">
                                    {{ __('Email Blacklist') }}
                                </x-dropdown-link>

                                {{-- This is an example of a second tier menu, useful for the future 
                                <x-dropdown-link x-on:click="logMenu = ! logMenu" @click.away="logMenu = false" class="inline-flex items-center justify-between">
                                    {{ __('Logs') }}
                                    <div class="ms-1">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                                        </svg>
                                    </div>
                                </x-dropdown-link>

                                <div class="rounded-md ring-1 ring-black ring-opacity-5 py-1 bg-white w-40 absolute left-32 top-[4.5rem] "
                                    x-show="logMenu" x-transition:enter="transition ease-out duration-100"
                                    x-transition:enter-start="transform opacity-0 scale-95">
                                    <x-dropdown-link :href="route('emails.index')" @click="adminMenu = ! adminMenu">
                                        {{ __('Email Log') }}
                                    </x-dropdown-link>
                                    <x-dropdown-link :href="route('blacklist.index')" @click="adminMenu = ! adminMenu">
                                        {{ __('Email Blacklist') }}
                                    </x-dropdown-link>
                                    <x-dropdown-link :href="route('user-logs.index')" @click="adminMenu = ! adminMenu">
                                        {{ __('User Log') }}
                                    </x-dropdown-link>
                                    <x-dropdown-link>
                                        {{ __('App Log') }}
                                    </x-dropdown-link>
                                </div>
                                --}}

                            </x-slot>
                        </x-dropdown>
                    </div>

                    <div class="hidden sm:flex sm:items-center sm:ms-6">
                        <x-dropdown align="left" width="w-40" menuName="gardenMenu" >
                            
                            <x-slot name="trigger">
                                <x-nav-link :active="request()->routeIs('gardens.index')" >
                                    <div >{{__('Garden')}}</div>
                                    <x-nav-down-arrow />
                                </x-nav-link>
                            </x-slot>

                            <x-slot name="content">
                                <x-dropdown-link :href="route('gardens.index')" :active="request()->routeIs('gardens.index')" @click="gardenMenu = ! gardenMenu">
                                    {{ __('Gardens') }}
                                </x-dropdown-link>

                                <x-dropdown-link :href="route('garden-cellings.index')" :active="request()->routeIs('garden-exports.index')" @click="gardenMenu = ! gardenMenu">
                                    {{ __('Garden Cellings') }}
                                </x-dropdown-link>

                                <x-dropdown-link :href="route('garden-logs.index')" :active="request()->routeIs('garden-logs.index')" @click="gardenMenu = ! gardenMenu">
                                    {{ __('Garden Log') }}
                                </x-dropdown-link>

                                <x-dropdown-link>
                                    {{ __('Map') }}
                                </x-dropdown-link>

                            </x-slot>
                        </x-dropdown>
                    </div>

                    <div class="hidden sm:flex sm:items-center sm:ms-6">
                        <x-dropdown align="left" width="w-40" menuName="modelMenu" >
                            
                            <x-slot name="trigger">
                                <x-nav-link :active="request()->routeIs('reds-models.index')" >
                                    <div >{{__('Models')}}</div>
                                    <x-nav-down-arrow />
                                </x-nav-link>
                            </x-slot>

                            <x-slot name="content">
                                <x-dropdown-link :href="route('reds-models.index')" :active="request()->routeIs('reds-models.index')" @click="modelMenu = ! modelMenu">
                                    {{ __('Models') }}
                                </x-dropdown-link>

                                <x-dropdown-link :href="route('reds-model-sessions.index')" :active="request()->routeIs('reds-model-sessions.index')" @click="modelMenu = ! modelMenu">
                                    {{ __('Model Sessions') }}
                                </x-dropdown-link>

                            </x-slot>
                        </x-dropdown>
                    </div>

@endif

                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="w-32" menuName='settingsMenu'>
                    <x-slot name="trigger">
                        <x-nav-link :active="request()->routeIs('profile')" >
                            <div x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                            <x-nav-down-arrow />
                        </x-nav-link>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile')" :active="request()->routeIs('profile')"  wire:navigate>
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <button wire:click="logout" class="w-full text-start">
                            <x-dropdown-link>
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </button>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Admin -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800" >{{ __('Admin') }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('users.index')" wire:navigate>
                    {{ __('Users') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link >
                    {{ __('Maps') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link >
                    {{ __('Logs') }}
                </x-responsive-nav-link>

            </div>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="font-medium text-sm text-gray-500">{{ auth()->user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile')" wire:navigate>
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <button wire:click="logout" class="w-full text-start">
                    <x-responsive-nav-link>
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </button>
            </div>
        </div>
    </div>
</nav>
