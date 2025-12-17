@if (count($listItems) < 1)

    <p class="mb-0"> {{ __('Your search did not produce any results.') }}</p>

@else

    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr id="universal-sort-row">
                <x-sort-table-header class="flex items-center" :sortField="'id'">
                    {{ __('ID') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'reds_models.name'">
                    {{ __('Model') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'gardens.guid'">
                    {{ __('Garden') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'created_at'">
                    {{ __('Created At') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'updated_at'">
                    {{ __('Updated At') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'status'">
                    {{ __('Status') }}
                </x-sort-table-header>
                <x-table-header class="text-right">
                    {{ __('Actions') }}
                </x-table-header>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach ($listItems as $listItem)
                <tr>
                    <x-table-cell>
                        {{ $listItem->id }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->reds_model_name }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->garden_guid}}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->created_at }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->updated_at }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ \Str::title($listItem->status) }}
                    </x-table-cell>
                    <x-table-cell class="text-right whitespace-nowrap">
                        <x-primary-button-link href="{{ route($route . '.show', $listItem->id) }}" title="{{ __('Show') }}" >
                            <i class="fa-solid fa-eye mr-1"></i>
                            {{ __('Show') }}
                        </x-primary-button-link>
                    </x-table-cell>
                </tr>
            @endforeach
        </tbody>
    </table>

@endif
