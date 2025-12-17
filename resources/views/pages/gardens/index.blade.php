<x-app-layout>

    <div class="py-12">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <div class="flex justify-between items-center mb-4">
                        <h2 class="font-semibold text-3xl text-gray-800 leading-tight">
                            {{ __('Gardens') }}
                        </h2>
                        <div>
                            <!--
                            <x-primary-button-link href="{{ route('users.create') }}" >
                                <i class="fa-solid fa-plus mr-1"></i>
                                {{ __('New') }}
                            </x-primary-button-link>
                            -->
                            <x-primary-button-link href="{{ route($route . '.build-cells') }}" >
                                <i class="fa-solid fa-person-digging mr-1"></i>
                                {{ __('Build Cells') }}
                            </x-primary-button-link>
                            <x-primary-button-link href="{{ route($route . '.export') }}" >
                                <i class="fa-solid fa-file-export mr-1"></i>
                                {{ __('Export') }}
                            </x-primary-button-link>
                            <x-primary-button-link id="clear-filter" href="#" >
                                <i class="fa-solid fa-filter-slash mr-1"></i>
                                {{ __('Clear Filter') }}
                            </x-primary-button-link>
                        </div>
                    </div> 

                    @if (session('success'))
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 mb-4 rounded relative" role="alert">
                            <span class="block sm:inline">{{ session('success') }}</span>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 mb-4 rounded relative" role="alert">
                            <span class="block sm:inline">{{ session('error') }}</span>
                        </div>
                    @endif

                    <!-- filter -->
                    <form id="universal-search-form" method="GET">

                        <input id="sort_field" name="sort_field" type="hidden">
                        <input id="sort_direction" name="sort_direction" type="hidden">

                        <div class="min-w-full flex flex-wrap mb-4">
                            <x-filter-box :title="__('Identifier')">    
                                <x-filter-text :name="'garden_guid'" />
                            </x-filter-box>
                            <x-filter-box :title="__('Email')">    
                                <x-filter-text :name="'email'" />
                            </x-filter-box>
                            <x-filter-box :title="__('Prolific ID')">    
                                <x-filter-text :name="'prolific_id'" />
                            </x-filter-box>
                            <x-filter-box :title="__('Updated From')">    
                                <x-filter-date :name="'updated_at_from'" />
                            </x-filter-box>
                            <x-filter-box :title="__('Updated To')">    
                                <x-filter-date :name="'updated_at_to'" />
                            </x-filter-box>
                            <x-filter-box :title="__('Edition')">
                                <x-filter-select :name="'edition'" :items=$editionOptions :selected="Request::input('edition')" />
                            </x-filter-box>
                            <x-filter-box :title="__('Privacy')">
                                <x-filter-select :name="'privacy'" :items=$privacyTypes :selected="Request::input('privacy')" />
                            </x-filter-box>
                            <x-filter-box :title="__('Realness')">
                                <x-filter-select :name="'realness'" :items=$realnessTypes :selected="Request::input('realness')" />
                            </x-filter-box>
                            <x-filter-box :title="__('Source')">    
                                <x-filter-text :name="'source'" />
                            </x-filter-box>
                            <x-filter-box :title="__('Device')">    
                                <x-filter-select :name="'device_type'" :items=$deviceTypes :selected="Request::input('device_types')" />
                            </x-filter-box>
                            <x-filter-box :title="__('Map Exists')">
                                <x-filter-select :name="'map_exists'" :items=$mapExistsTypes :selected="Request::input('map_exists')" />
                            </x-filter-box>
                            <x-filter-box :title="__('Country')">    
                                <x-filter-select :name="'country'"  :items=$countryTypes :selected="Request::input('country')" />
                            </x-filter-box>
                        </div>
                    </form>
                    
                    <div id="universal-table-wrapper">
                        @include('pages.' . $route . '.list')
                    </div>

                    <div id="universal-pagination-wrapper" class="mt-4">
                        {{ $listItems->appends(request()->except('page'))->links() }}
                    </div>
                </div>

            </div>
        </div>
    </div>

    @once
        @push('page-styles')
            @vite(['resources/css/table-handler.css'])
        @endpush
        @push('page-scripts')
            @vite(['resources/js/table-handler.js'])
        @endpush
    @endonce

</x-app-layout>
