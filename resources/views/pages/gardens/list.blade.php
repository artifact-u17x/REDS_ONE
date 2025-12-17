@if (count($listItems) < 1)

    <p class="mb-0"> {{ __('Your search did not produce any results.') }}</p>

@else

    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr id="universal-sort-row">
                <x-sort-table-header class="flex items-center" :sortField="'id'">
                    {{ __('ID') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'guid'">
                    {{ __('Identifier') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'email'">
                    {{ __('Email') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'prolific_id'">
                    {{ __('Prolific ID') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'created_at'">
                    {{ __('Created At') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'updated_at'">
                    {{ __('Updated At') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'skin'">
                    {{ __('Edition') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'privacy'">
                    {{ __('Privacy') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'realness'">
                    {{ __('Real') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'source'">
                    {{ __('Source') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'device_type'">
                    {{ __('Device') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'features_count'">
                    {{ __('Feats') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'logs_count'">
                    {{ __('Logs') }}
                </x-table-header>
                <x-sort-table-header :sortField="'country'">
                    {{ __('Country') }}
                </x-table-header>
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
                        {{ $listItem->guid}}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->email_display}}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->prolific_id }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->created_at }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->updated_at }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->edition}}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->privacy }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->realness}}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->source}}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->device_type}}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->features_count }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->logs_count}}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->country}}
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
