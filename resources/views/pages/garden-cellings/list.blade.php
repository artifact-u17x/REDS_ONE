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
                <x-sort-table-header :sortField="'daily_build'">
                    {{ __('Daily Build') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'gardens_count'">
                    {{ __('Total Gardens') }}
                </x-sort-table-header>
                <x-sort-table-header :sortField="'created_at'">
                    {{ __('Celling Time') }}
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
                <tr id="garden-celling-{{ $listItem->id }}">
                    <x-table-cell>
                        {{ $listItem->id }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->guid }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->daily_build == 1 ? __('Yes') : __('No') }}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->gardens_count}}
                    </x-table-cell>
                    <x-table-cell>
                        {{ $listItem->created_at }}
                    </x-table-cell>
                    <x-table-cell class="status-cell">
                        {{ $listItem->status }}
                    </x-table-cell>
                    <x-table-cell class="text-right whitespace-nowrap action-cell">
                        @switch($listItem->status)
                            @case('complete')
                                <x-primary-button-link href="{{ route($route . '.download', $listItem->id) }}" title="{{ __('Download') }}" >
                                    <i class="fa-solid fa-download mr-1"></i>
                                    {{ __('Download') }}
                                </x-primary-button-link>
                                @break

                            @case('processing')
                            <x-primary-button-link style="border:none !important; pointer-events: none;" href="#" title="{{ __('Processing') }}" disabled>
                                    <i class="fas fa-spinner fa-spin mr-2"></i>
                                    {{ __('Processing ...') }}
                                </x-primary-button-link>
                                @break
                            @case('pending')
                                <x-primary-button-link style="border:none !important; pointer-events: none;" href="#" title="{{ __('Pending') }}" disabled>
                                    <i class="fas fa-spinner fa-spin mr-2"></i>
                                    {{ __('Pending ...') }}
                                </x-primary-button-link>
                                @break;
                            @case('failed')
                                <x-primary-button-link style="color:red; border:none !important; pointer-events: none;" href="#" title="{{ __('Failed') }}" disabled>
                                    {{ __('Failed') }}
                                </x-primary-button-link>
                                @break;
                        @endswitch
                    </x-table-cell>
                </tr>
            @endforeach
        </tbody>
    </table>

@endif

<script>

    function buildActionHtml(text, icon, href, disabled, textColor ) {

        const textColorStyle = textColor ? `color: ${textColor};` : '';
        const disabledStyle = disabled === 'disabled' ? 'border:none !important; pointer-events: none;' : '';

        let actionHtml = `
            <a style="${textColorStyle} ${disabledStyle}" class="w-auto px-2 py-1 ml-1 font-medium text-sm text-center text-grey-700 bg-white border border-grey-300 rounded 
                    hover:bg-primary-600 hover:text-white focus:ring-4 focus:ring-primary-300 dark:bg-primary-600 dark:hover:bg-primary-700 dark:focus:ring-primary-800 whitespace-nowrap" 
                    href="${href}" title="${text}" ${disabled}>
                ${icon}
                {{ __('${text}') }}
            </a>
        `;

        return actionHtml;
    }

    function checkStatus() {
        
        fetch('{{ route('garden-cellings.check-status') }}')
            .then(response => response.json())
            .then(data => {
                data.forEach(item => {
                    const row = document.getElementById(`garden-celling-${item.id}`);
                    if (row) {
                        const statusCell = row.querySelector('.status-cell');
                        const actionCell = row.querySelector('.action-cell');
                        if (statusCell && actionCell) {
                            if (statusCell.textContent.trim() !== item.status.trim()) {
                                console.log("Changing " + statusCell.textContent.trim() + " to " + item.status);
                                statusCell.textContent = item.status;
                                let actionHtml = '';
                                switch (item.status) {
                                    case 'complete':
                                        actionHtml = buildActionHtml('Download', '<i class="fa-solid fa-download mr-1"></i>', `{{ route($route . '.download', '') }}/${item.id}`, '', '' );
                                        break;
                                    case 'failed':
                                        actionHtml = buildActionHtml('Failed', '', '#', 'disabled', 'red' );
                                        break;
                                    case 'processing':
                                        actionHtml = buildActionHtml('Processing ...', '<i class="fas fa-spinner fa-spin mr-2"></i>', '#', 'disabled', '' );;
                                        break;
                                    case 'pending':
                                        actionHtml = buildActionHtml('Pending ...', '<i class="fas fa-spinner fa-spin mr-2"></i>', '#', 'disabled', '' );
                                        break;
                                }
                                actionCell.innerHTML = actionHtml;
                            }
                        }
                    }
                });
            });
    }

    setInterval(checkStatus, 3000);
</script>