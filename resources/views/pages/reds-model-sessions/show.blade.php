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
                            {{ __('Model Session Details') }}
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

                    <x-form-box :name="'model'" :label="__('Model')" >
                        <x-form-text :name="'model'" :value="$redsModelSession->redsModel->name" :disabled="'disabled'" />
                    </x-form-box>

                    <x-form-box :name="'garden'" :label="__('Garden Identifier')" >
                        <x-form-text :name="'garden'" :value="$redsModelSession->garden->guid" :disabled="'disabled'" />
                    </x-form-box>

                    <x-form-box :name="'input_parameters'" :label="__('Input Parameters')" >
                        <x-form-text :name="'input_parameters'" :value="$redsModelSession->input_parameters" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'created_at'" :label="__('Started At')" >
                        <x-form-text :name="'created_at'" :value="$redsModelSession->created_at" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'updated_at'" :label="__('Updated At')" >
                        <x-form-text :name="'updated_at'" :value="$redsModelSession->updated_at" :disabled="'disabled'"  />
                    </x-form-box>

                    <x-form-box :name="'status'" :label="__('Status')" >
                        <x-form-text :name="'status'" :value="\Str::title($redsModelSession->status)" :disabled="'disabled'"  />
                    </x-form-box>
                    
                    @if($redsModelSession->result_value)
                    
                        <x-form-box :name="'result_value'" :label="__('Result Value')" >
                            <x-form-text :name="'result_value'" :value="$redsModelSession->result_value" :disabled="'disabled'"  />
                        </x-form-box>

                        <x-form-box :name="'result_map '" :label="__('Result Map')" >
                            <x-map :mapData="$redsModelSession->map_data" :buildingsData="$buildingsData" :model="$model" :resultsData="$redsModelSession->result_map" :latLon="$latLon" />
                        </x-form-box> 

                    @endif
                    @if($redsModelSession->notes)
                        <x-form-box :name="'notes'" :label="__('Notes')" >
                            <x-form-textarea :name="'notes'" :value="$redsModelSession->notes" :disabled="'disabled'"  />
                        </x-form-box>
                    @endif
                </form>
            </div>

        </div>

        <!-- Column 2 -->
        <div>
            
            </div>
        </div>
    </div>

</x-app-layout>