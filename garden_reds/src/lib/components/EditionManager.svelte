<script>

import { storeGardenData, logEvent } from '$lib/helpers/RemoteStore';
import { getSetting, setSetting } from '$lib/helpers/GardenDatabase';

let editionSelectorVisible = false; // Controls the visibility of the edition selection panel

let editionOptions =  [
      { edition: 'default', buttonText:'Explore without being prompted' } ,
      { edition: 'prolific', buttonText:'Sparrow project prompts (whole UK)' },
      { edition: 'purbeck', buttonText:'Squirrel project prompts (Isle of Purbeck)' }
];

export const getEdition = async (showSelector) => {

    // 2025-03-26 Unlike for "skin" you can change the edition
    // by setting a new querystring value    

    const urlParams = new URLSearchParams(window.location.search);
    let edition = urlParams.get('edition');
    if (edition) {
        await setSetting('edition', edition);
        await storeGardenData(); 
        await logEvent('edition_set', JSON.stringify({edition: edition}));
    }
    else {
        edition = await getSetting('edition');
        if (!edition) {
            if(showSelector) {
                editionSelectorVisible = true; // Show the edition selection panel if no edition is set
            }
            else {
                edition = 'default'; // Default edition if none is set and not showing selector
            }
        }
    }    

    return edition;
}

export const showEditionSelector = () => {
    editionSelectorVisible = true; // show the edition selection panel whether or not the edition is already set
}

const setEdition = (edition) => {
    window.location.search = `?edition=${edition}`; // redirect to the same page with the new edition in the query string in order to set edition in the function above
}


</script>

{#if editionSelectorVisible}

<div class="fixed inset-0 flex items-center justify-center bg-gray-800 bg-opacity-50 z-50">
    <div class="bg-white p-4 rounded-sm shadow-lg w-11/12 max-w-lg">
        <div>
            <div class="font-medium text-sm font-semibold mb-2 text-center">Would you like to be guided through what to do for a particular project, or explore without being prompted to do things? (You can change this later under About.)</div>
            <div class="flex flex-wrap justify-center mb-2 sm:w-[320px] mx-auto">
                {#each editionOptions as editionOption}
                    <button
                        class="m-1 px-3 py-1 w-full rounded-sm border border-gray-600 font-medium text-sm text-gray-700 hover:bg-[#B6FFF6]"
                        on:click={() => setEdition(editionOption.edition)}>
                        {editionOption.buttonText}
                    </button>
                {/each}
            </div>
        </div>

    </div>
</div>

{/if}

