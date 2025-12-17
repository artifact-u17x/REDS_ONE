<script>

import { onMount } from 'svelte';
import { logEvent } from '$lib/helpers/RemoteStore';
import { getSkin } from '$lib/helpers/SkinManager';

import BottomMenu from '$lib/components/BottomMenu.svelte'

let skin = null;

onMount( async() => {

    skin = await getSkin();
    logEvent('app_about_opened');
});

</script>

{#if skin !== null}
<div class="flex flex-col touch-none" style="height:100vh;height:100dvh;">
    <main class="p-2 pb-16 overflow-auto flex flex-grow flex-col touch-pan-y">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center">
            <div class="h-16 w-16 mr-2 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                <i class="fa-solid fa-leaf fa-xl" aria-hidden="true"></i>
            </div>
            About Garden Advice
        </h2>
        <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
            {#if skin !== 'science'}
            Garden Advice is part of a range of Earth Advice systems allowing land managers such as gardeners and farmers to receive tailored advice that helps them improve their land management to better support nature and human life.
            {:else}
            Garden Advice implements a REDS system. These systems allow land managers such as gardeners and farmers to receive tailored advice that helps them improve their land management to better support nature and human life. REDS is Reciprocal Environmental Decision Support. Reciprocal means that when you use a REDS system to get advice, you are also providing information to scientists that helps them improve future advice. More information about REDS systems, including a validation of the approach, is available.
            {/if}
        </p>
        <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
            Garden Advice is provided by the European Sustainable Use Group (ESUG) which runs Naturalliance for the <a href="https://iucn.org/" class="mt-4 text-red-600 font-medium" >International Union for Conservation of Nature</a>, the global authority on safeguarding the natural world. Information about the scientific basis of advice offered is included in the Life Saved menu.
        </p>
        <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
            Garden Advice 1.3.2 is &copy; 2025 ESUG. Development is supported by Anatrack Ltd. Google Maps are used, so use of the app is subject to <a class="mt-4 text-red-600 font-medium" href="https://policies.google.com/terms">Google&apos;s General Terms of Service</a> and <a class="mt-4 text-red-600 font-medium" href="https://cloud.google.com/maps-platform/terms/">Google Map's Terms of Service</a>. 
        </p>
        <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
            If you would like to use a different edition of the app, for example activate or deactivate prompts for reporting squirrels or sparrows, click "Prompts" below.
        </p>
    </main>
    <BottomMenu page='about' />
</div>
{/if}