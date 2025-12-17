<script>
    import { createEventDispatcher, onMount } from 'svelte';
    import { bottomMenuAnimatedButtons, bottomMenuAnimatedButtonsClicked} from '$lib/helpers/MenuGlobals';
    import { setSetting } from '$lib/helpers/GardenDatabase';
    import { storeGardenData, logEvent } from '$lib/helpers/RemoteStore';

    export let id;
    let buttonElement;

    const dispatch = createEventDispatcher();

    const clickHandler = async () => {

        /* redundant
        // turn off flashing by removing this buttons id from the array
        const index = $bottomMenuAnimatedButtons.indexOf(id);
        if (index > -1) {
            $bottomMenuAnimatedButtons.splice(index, 1);
        }
        // store the clicked button id so that it is never clicked again
        // currently storing any button clicked might want <another> global array to store the ones we
        // want to keep track of ie save and privacy
        if (!$bottomMenuAnimatedButtonsClicked.includes(id)) {
            $bottomMenuAnimatedButtonsClicked.push(id);  
            await setSetting('bottom-menu-animated-buttons-clicked', $bottomMenuAnimatedButtonsClicked);
            await storeGardenData();
        }
        */

        dispatch('click', {});
    }

    function setTopMenuColor() {
        buttonElement.style.setProperty('--top-menu-color', ['#808080']); // gray-700
    }

    onMount(setTopMenuColor);

</script>

<button 
    bind:this={buttonElement}
    on:click={clickHandler} 
    class="{$bottomMenuAnimatedButtons.includes(id) ? 'animate-pulse-to-white' : ''} text-gray-700 hover:text-white border border-gray-600 bg-white hover:bg-gray-700 font-medium rounded-sm text-sm px-3 py-1 text-center ">
    <slot />
</button>
