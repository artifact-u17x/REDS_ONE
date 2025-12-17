<script>
    import { createEventDispatcher, onMount } from 'svelte';
    import { topMenuAnimatedButtons} from '$lib/helpers/MenuGlobals';
    import { topMenuColours } from '$lib/helpers/TopMenuData';

    export let button;
    export let buttonPath;
    let buttonElement;

    const dispatch = createEventDispatcher();

    function handleButtonClick(buttonFunction, buttonState) {

        dispatch('topMenuButtonClick', {
            buttonFunction: buttonFunction,
            buttonState: buttonState
        });
        
    }

    function setTopMenuColor() {

        buttonElement.style.setProperty('--top-menu-color', [topMenuColours[button.menu]]);
    }

    onMount(setTopMenuColor);

</script>


<button 
        id="{button.menu}-button" 
        bind:this={buttonElement}
        on:click={() => handleButtonClick(button.menu, buttonPath.includes(button.menu))}
        class="top-menu-button text-gray-700 border border-gray-600 {$topMenuAnimatedButtons.includes(button.menu) && !buttonPath.includes(button.menu) ? 'animate-pulse-to-white' : ''} active:bg-gray-200 {$topMenuAnimatedButtons.includes(button.menu) || buttonPath.includes(button.menu) ? 'bg-top-menu-color-' + button.menu: 'bg-white' } font-medium rounded-sm text-sm px-3 py-1 text-center hover:bg-top-menu-color-{button.menu} " 
>
    {button.text}
</button>
