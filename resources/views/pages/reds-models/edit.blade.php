<x-app-layout>
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 max-w-full py-12 mx-auto sm:px-6 lg:px-8">
        <!-- Column 1 -->
        <div>
            <div class="p-6 bg-white border-b border-gray-200 overflow-hidden shadow-sm sm:rounded-lg">
                <form action="{{ route($route . '.update', $redsModel->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="flex justify-between items-center mb-4">
                        <h2 class="font-semibold text-3xl text-gray-800 leading-tight">
                            {{ __('Edit Model') }}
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

                    <x-form-box :name="'name'" :label="__('Name')" >
                        <x-form-text :name="'name'" :value="old('name', $redsModel->name)" />
                    </x-form-box>

                    <x-form-box :name="'engine'" :label="__('Engine')" >
                        <x-form-select :name="'engine'" :items=$engineOptions :selected="old('engine', $redsModel->engine)" />
                    </x-form-box>

                    <x-form-box :name="'main_script'" :label="__('Main Script')" >
                        <x-form-select :name="'main_script'" :items=$scripts :unselectedAvailable=true :selected="old('main_script', $redsModel->main_script)"/>
                    </x-form-box>

                    <div class="flex items-center justify-start mt-4">
                        <x-primary-button>{{ __('Save') }}</x-primary-button>
                    </div>
                    
                </form>
            </div>
        </div>

        <!-- Column 2 -->
        <div>
            <div class="mb-6 p-6 bg-white border-b border-gray-200 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="font-semibold text-3xl text-gray-800 leading-tight">
                        {{ __('Upload Script') }}
                    </h2>
                
                </div>
                <form action="{{ route($route . '.upload-script', $redsModel->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    @if (session('upload-success'))
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 mb-4 rounded relative" role="alert">
                            <span class="block sm:inline">{{ session('upload-success') }}</span>
                        </div>
                    @endif

                    @if (session('upload-error'))
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 mb-4 rounded relative" role="alert">
                            <span class="block sm:inline">{!! session('upload-error') !!}</span>
                        </div>
                    @endif

                    <input type="file" name="script" class="block w-full text-gray-900 border border-gray-300 rounded cursor-pointer bg-gray-50 dark:text-gray-400 focus:outline-none dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400" id="file_input" type="file" required>

                    <div class="flex justify-start mt-4">
                        <x-primary-button>
                            {{ __('Upload') }}
                        </x-primary-button>
                    </div>
                </form>

            </div>
            <div class="mb-6 p-6 bg-white border-b border-gray-200 overflow-hidden shadow-sm sm:rounded-lg">

                <div class="flex justify-between items-center mb-4">
                    <h2 class="font-semibold text-3xl text-gray-800 leading-tight">
                        {{ __('Available Scripts') }}
                    </h2>
                </div>
                <ul class="list-none p-2 border rounded">
                    @if (count($scripts) > 0)
                        @foreach ($scripts as $script)
                            <li class="p-1">
                                {{ basename($script) }}
                                <x-primary-button-link href="{{ route($route . '.download-script', ['redsModel' => $redsModel->id, 'filename' => basename($script)]) }}" class="btn btn-secondary">Download</x-primary-button-link>
                                @if($script !== $redsModel->main_script)
                                <form action="{{ route($route . '.archive-script', ['redsModel' => $redsModel->id, 'filename' => basename($script)]) }}" method="POST" style="display:inline;" onsubmit="event.stopPropagation();">
                                    @csrf
                                    <x-primary-button type="submit" class="btn btn-secondary" >Archive</x-primary-button>
                                </form>
                                @endif
                            </li>
                        @endforeach
                    @else
                        <li class="p-1">
                            {{ __('No scripts available') }}
                        </li>
                    @endif
                </ul>
            </div>

            <div class="mb-6 p-6 bg-white border-b border-gray-200 overflow-hidden shadow-sm sm:rounded-lg" x-data="{ open: false }">

                <div class="flex justify-between items-center mb-4">
                    <h2 class="font-semibold text-3xl text-gray-800 leading-tight" style="float: left;">
                        {{ __('Archived Scripts') }}
                    </h2>
                    <button type="button" class="text-4xl font-bold text-gray-700 focus:outline-none" style="float: right;" @click="open = !open">
                        <span x-show="!open">+</span> 
                        <span x-show="open">-</span>  
                    </button>
                </div>

                <ul class="list-none p-2 border rounded" x-show="open" x-transition>
                    @if (count($archivedScripts) > 0)
                        @foreach ($archivedScripts as $script)
                            <li class="p-1">
                                {{ basename($script) }}
                                <x-primary-button-link href="{{ route($route . '.download-archived-script', ['redsModel' => $redsModel->id, 'filename' => basename($script)]) }}" class="btn btn-secondary">Download</x-primary-button-link>
                            </li>
                        @endforeach
                    @else
                        <li class="p-1">
                            {{ __('No archived scripts') }}
                        </li>
                    @endif
                </ul>
            </div>

        </div>  

    </div>
</x-app-layout>