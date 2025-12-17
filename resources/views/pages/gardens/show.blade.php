<x-app-layout>
 
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 max-w-full py-12 mx-auto sm:px-6 lg:px-8">
        <!-- Column 1 -->
        <div>
            <div class="p-6 bg-white border-b border-gray-200 overflow-hidden shadow-sm sm:rounded-lg">
                <form  method="POST">
                    @csrf
                    @method('PUT')

                    <div class="flex justify-between items-center mb-4">
                        <h2 class="font-semibold text-3xl text-gray-800 leading-tight">
                            {{ __('Garden Details') }}
                        </h2>
                        <x-secondary-button-link href="{{ route($route . '.index') }}">
                            {{ __('Back') }}
                        </x-secondary-button-link>
                    </div>

                    @if (session('success'))
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 mb-4 rounded relative" role="alert">
                            <span class="block sm:inline">{{ session('success') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-4">
                            <div class="font-medium text-red-600">
                                {{ __('There is an issue with the data') }}
                            </div>

                            <ul class="mt-3 list-disc list-inside text-sm text-red-600">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <x-form-box :name="'guid'" :label="__('Identifier')" >
                        <x-form-text :name="'guid'" :value="old('guid', $garden->guid)" :disabled="'disabled'" />
                    </x-form-box>

                    <x-form-box :name="'email'" :label="__('Email')" >
                        <x-form-text :name="'email'" :value="old('email', $garden->email)" :disabled="'disabled'" />
                    </x-form-box>

                    <x-form-box :name="'email_status'" :label="__('Email Status')" >
                        <x-form-text :name="'email_status'" :value="old('email_status', $garden->email_status)" :disabled="'disabled'" />
                    </x-form-box>

                    <x-form-box :name="'created_at'" :label="__('Created')" >
                        <x-form-text :name="'created_at'" :value="old('created_at', $garden->created_at)" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'edition'" :label="__('Edition')" >
                        <x-form-text :name="'edition'" :value="old('edition', $garden->edition)" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'privacy'" :label="__('Privacy')" >
                        <x-form-text :name="'privacy'" :value="old('privacy', $garden->privacy)" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'realness'" :label="__('Realness')" >
                        <x-form-text :name="'realness'" :value="old('realness', $garden->realness)" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'skin'" :label="__('Skin')" >
                        <x-form-text :name="'skin'" :value="old('skin', $garden->skin)" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'source'" :label="__('Source')" >
                        <x-form-text :name="'source'" :value="old('source', $garden->source)" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'prolific_id'" :label="__('Prolific ID')" >
                        <x-form-text :name="'prolific_id'" :value="old('prolific_id', $garden->prolific_id)" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'referrer_querystring'" :label="__('Referrer Query String')" >
                        <x-form-text :name="'referrer_querystring'" :value="old('referrer_querystring', $garden->referrer_querystring)" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'device_data'" :label="__('Device Data')" >
                        <div id="deviceData" data-device-data='@json($garden->device_data)' >
                        </div>
                    </x-form-box> 

                    <x-form-box :name="'tasks_completed'" :label="__('Tasks Completed')" >
                        <x-form-text :name="'tasks_completed'" :value="old('tasks_completed', $garden->tasks_completed)" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'country'" :label="__('Country')" >
                        <x-form-text :name="'country'" :value="old('country', $garden->country)" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'map'" :label="__('Map')" >
                       <x-map :mapData="$garden->map_data" :buildingsData="$buildingsData" :latLon="$latLon" />
                    </x-form-box> 

                    <x-form-box :name="'layer_metadata'" :label="__('Layer Metadata')" >
                        <div id="layerMetadata" data-layer-metadata='@json($garden->layer_metadata)' >
                        </div>
                    </x-form-box> 

                </form>
            </div>

        </div>

        <!-- Column 2 -->
        <div>
            <div class="p-6 bg-white border-b border-gray-200 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="font-semibold text-3xl text-gray-800 leading-tight">
                        {{ __('Log') }}
                    </h2>
                    <div>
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

                <!-- filter -->
                <form id="universal-search-form" method="GET">

                    <input id="sort_field" name="sort_field" type="hidden">
                    <input id="sort_direction" name="sort_direction" type="hidden">

                    <div class="min-w-full flex flex-wrap mb-4">
                        <x-filter-box :title="__('Date From')">    
                            <x-filter-date :name="'date_from'" />
                        </x-filter-box>
                        <x-filter-box :title="__('Date To')">    
                            <x-filter-date :name="'date_to'" />
                        </x-filter-box>
                        <x-filter-box :title="__('Event')">
                            <x-filter-select :name="'event'" :items=$eventTypes :selected="Request::input('event')"/>
                        </x-filter-box>
                        <x-filter-box :title="__('Details')">
                            <x-filter-text :name="'details'" />
                        </x-filter-box>
                    </div>
                </form>

                <div id="universal-table-wrapper">
                    @include('pages.' . $route . '.log-list')
                </div>

                <div id="universal-pagination-wrapper" class="mt-4">
                    {{ $listItems->appends(request()->except('page'))->links() }}
                </div>

            </div>
        </div>
    </div>

</x-app-layout>