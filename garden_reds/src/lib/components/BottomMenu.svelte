<script>

import { onMount } from 'svelte';
import BottomMenuButton from '$lib/components/BottomMenuButton.svelte' 
import { goto } from '$app/navigation';
import { removeSetting } from '$lib/helpers/GardenDatabase';
//redundant import { bottomMenuAnimatedButtonsClicked } from '$lib/helpers/MenuGlobals';
import { getSetting } from '$lib/helpers/GardenDatabase';

const rerunIntro = async (event) => {
    await removeSetting('viewed-intro');
    goto('/');
}

const changeEdition = async (event) => {
    await removeSetting('edition');
    goto('/');
}

export let page = '';

onMount(async() => {
    /* redundant
    // populates the store from the database
    // so that buttons are not animated if they have already been clicked
    // putting it here makes sure it is always available
    $bottomMenuAnimatedButtonsClicked = await getSetting('bottom-menu-animated-buttons-clicked');
    if(!$bottomMenuAnimatedButtonsClicked) {
        $bottomMenuAnimatedButtonsClicked = [];
    }
    */
});

</script>

<div class="lg:px-2 lg:py-2">
    <div class="w-full bg-gray-200 p-2 h-[3rem] flex-none flex justify-around items-center z-20 touch-pan-y lg:rounded-[2px]">
{#if page === ''}
        <a href="/save"><BottomMenuButton id='save'>Register</BottomMenuButton></a>
        <a href="/load"><BottomMenuButton id='load'>Retrieve</BottomMenuButton></a>
        <!-- <a href="/tutorial"><BottomMenuButton id='tutorial'>Tutorial</BottomMenuButton></a> -->
        <a href="/about"><BottomMenuButton id='about'>About</BottomMenuButton></a>
        <a href="/privacy"><BottomMenuButton id='privacy'>Privacy</BottomMenuButton></a>
{/if}

<!-- Tutorial moved from page to component
{#if page === 'tutorial'}   
    <a href="/"><BottomMenuButton id='back'>Back</BottomMenuButton></a>
{/if}
-->

{#if page === 'about'}
        <a href="/"><BottomMenuButton id='back'>Back</BottomMenuButton></a>
        <BottomMenuButton id='prompts' on:click={changeEdition}>Prompts</BottomMenuButton>
        <BottomMenuButton  id='intro' on:click={rerunIntro}>Intro</BottomMenuButton>
{/if}

{#if page === 'privacy'}
        <a href="/"><BottomMenuButton id='back'>Back</BottomMenuButton></a>
{/if}

{#if page === 'privacy-statement'}
        <a href="/privacy"><BottomMenuButton id='back'>Back</BottomMenuButton></a>
        <a href="/"><BottomMenuButton id='map'>Map</BottomMenuButton></a>
{/if}

{#if page === 'save'}
        <a href="/"><BottomMenuButton id='back'>Back</BottomMenuButton></a>
{/if}

{#if page === 'confirm-save'}
        <a href="/"><BottomMenuButton id='map'>Map</BottomMenuButton></a>
{/if}

    </div>
</div>
