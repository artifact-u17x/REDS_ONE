    @if (count($listItems) < 1)

    <p class="mb-0"> {{ __('Your search did not produce any results.') }}</p>

@else

    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr id="universal-sort-row">
                <x-sort-table-header :sortField="'created_at'">
                    {{ __('Log Time') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'event'">
                    {{ __('Event') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'details'">
                    {{ __('Details') }}
                </x-sort-table-header>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach ($listItems as $listItem)
                <tr>
                    <x-table-cell class="whitespace-nowrap">
                        {{ $listItem->created_at }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->event }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->details }}
                    </x-table-cell>
                </tr>
            @endforeach
        </tbody>
    </table>

@endif
