<script>

import { onMount } from 'svelte';

import BottomMenu from '$lib/components/BottomMenu.svelte'
import { storeGardenData, logEvent } from '$lib/helpers/RemoteStore';
import { getSetting, setSetting } from '$lib/helpers/GardenDatabase';

let privacySetting;
let realnessSetting;

const handlePrivacyChange = async (event) => {
    privacySetting = event.target.value;
    await setSetting('privacy', privacySetting);
    await storeGardenData();
    logEvent('change_privacy_success', JSON.stringify({ privacy: privacySetting }));
}

const handleRealnessChange = async (event) => {
    realnessSetting = event.target.value;
    await setSetting('realness', realnessSetting);
    await storeGardenData();
    logEvent('change_realness_success', JSON.stringify({ realness: realnessSetting }));
}

onMount( async () => {

    logEvent('app_privacy_opened');
    privacySetting = await getSetting('privacy');
    realnessSetting = await getSetting('realness');
});


</script>

<div class="flex flex-col touch-none" style="height:100vh;height:100dvh;">

    <main class="p-2 pb-16 overflow-auto flex flex-grow flex-col touch-pan-y" >
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center">
            <div class="h-16 w-16 mr-2 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                <i class="fa-solid fa-leaf fa-xl" aria-hidden="true"></i>
            </div>
            Garden Advice privacy and information options
        </h2>
        <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm">
            <b>It&apos;s important for scientists to know whether your garden information is real or if you are just testing. It&apos;s important for you to know what scientists will do with your garden information. </b>
        </p>
        <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm">
            For information about the scientists at ESUG, the provider of Garden Advice, see the <a href="/about" class="text-blue-600 dark:text-blue-400 underline">About section</a>.
        </p>
        <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm">
            Garden Advice helps both gardeners and scientists. It helps gardeners to plan, and in return ESUG 
            receives information about gardens that can help ecologists better understand how to safeguard 
            nature and improve gardens. For this reason, unless you opt-out below, information you provide 
            about your garden will be made available to scientists.
        </p>

        <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm">
            Scientists also need to know whether your garden information is real or you are just testing the app.
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            INFORMATION
        </p>
        <div class="mt-2 text-gray-500 dark:text-gray-400 text-sm">
            <label class="flex items-start">
                <input type="radio" name="realness" value="real" class="form-radio text-red-600 dark:text-red-800 mt-1" on:change={handleRealnessChange} checked={realnessSetting==='real'} />
                <span class="ml-2 text-gray-500 dark:text-gray-400 text-sm"><b>Real [default]</b>: You are entering real garden information.</span>
            </label>
            <label class="flex items-start mt-2">
                <input type="radio" name="realness" value="testing" class="form-radio text-red-600 dark:text-red-800 mt-1" on:change={handleRealnessChange} checked={realnessSetting==='testing'} />
                <span class="ml-2 text-gray-500 dark:text-gray-400 text-sm"><b>Testing</b>: You are just testing the app and the garden information isn’t real.</span>
            </label>
        </div>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            PRIVACY
        </p>
        <div class="mt-2 text-gray-500 dark:text-gray-400 text-sm">
            <label class="flex items-start">
                <input type="radio" name="privacy" value="private" class="form-radio text-red-600 dark:text-red-800 mt-1" on:change={handlePrivacyChange} checked={privacySetting==='private'} />
                <span class="ml-2 text-gray-500 dark:text-gray-400 text-sm"><b>Private</b>: Only you and ESUG will see details about your garden (<a href="/privacy-statement#private" class="text-blue-600 underline">more details</a>).</span>
            </label>
            <label class="flex items-start mt-2">
                <input type="radio" name="privacy" value="scientists" class="form-radio text-red-600 dark:text-red-800 mt-1" on:change={handlePrivacyChange} checked={privacySetting==='scientists'} />
                <span class="ml-2 text-gray-500 dark:text-gray-400 text-sm"><b>Share with scientists [default]</b>: Information about your garden will be made available to scientists in an online database. The exact location of your garden is hidden (<a href="/privacy-statement#share_scientists" class="text-blue-600 dark:text-blue-400 underline">more details</a>).</span>
            </label>
            <label class="flex items-start mt-2">
                <input type="radio" name="privacy" value="wider" class="form-radio text-red-600 dark:text-red-800 mt-1" on:change={handlePrivacyChange} checked={privacySetting==='wider'} />
                <span class="ml-2 text-gray-500 dark:text-gray-400 text-sm"><b>Share more widely</b>: This is like having an open garden day, but on the internet. This can help you network with other gardeners in your local community, and the location information can also be useful for scientists (<a href="/privacy-statement#share_widely" class="text-blue-600 dark:text-blue-400 underline">more details</a>).</span>
            </label>
        </div>

    </main>
    <BottomMenu page='privacy'/>
</div>