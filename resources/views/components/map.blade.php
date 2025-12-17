@props(['mapData', 'buildingsData', 'buildingsDataVectorMap', 'resultsData' => null, 'model' => null, 'latLon' => null]) 

@if( $mapData == '"{}"')    
    <x-form-text :name="'map'" :value="__('Map data is not available')" :disabled="'disabled'"  /> 
@else                            
    <div id="visibility_switches" class="border border-[#6B7280] rounded mb-[.5em] pt-1 px-2 z-50 bg-white"></div>
    <div id="map" data-map-data='@json($mapData)' data-buildings-data='@json($buildingsData)' 
            @if($model) data-model={{$model}} @endif 
            @if($resultsData) data-result-data='{{ $resultsData }}' @endif
            data-map-api-key="{{ config('services.google.maps_api_key') }}" 
            class="h-96 bg-white border-b border-gray-200 overflow-hidden shadow-sm sm:rounded-lg relative" >
        <div id="map_info" class="absolute inline-block px-2 h-auto w-auto z-10 bg-gray-800 border-white text-white text-left rounded-md transform translate-x-3 invisible pointer-events-none max-w-xs" style="position: fixed;"></div>
        @if(isset($latLon))
            <div id="showOnGoogleMapsButton" class="ol-attribution ol-unselectable ol-control ol-collapsed z-50 bottom-[2.2em]" style="pointer-events: auto;">
                <button type="button" class="!bg-[#4285F4]" aria-expanded="false" title="Show on Google Map" onclick="window.open('https://www.google.com/maps?q={{ $latLon }}&t=k', '_blank')">
                    <span class="text-white !important">G</span>
                </button>
            </div>
        @endif
    </div>
@endif

@once
    @push('page-styles')
        @vite(['resources/css/garden-map.css', 'resources/css/table-handler.css'])
    @endpush
    @push('page-scripts')
        @vite(['resources/js/garden-map.js', 'resources/js/layer-metadata.js', 'resources/js/device-data.js', 'resources/js/table-handler.js'])
    @endpush
    
@endonce