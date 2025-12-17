<script>

    import { onMount } from 'svelte';
    import { confirmEmailAddress, logEvent } from '$lib/helpers/RemoteStore';
    import { bottomMenuAnimatedButtonsClicked } from '$lib/helpers/MenuGlobals';
    import { getSetting, setSetting } from '$lib/helpers/GardenDatabase';
    
    import BottomMenu from '$lib/components/BottomMenu.svelte'

    let submitting = false;
    let errorMessage = '';
    let successMessage = '';

    const confirmEmail = async () => {

        logEvent('confirm_email_started', JSON.stringify({ function: 'load' }));

        const urlParams = new URLSearchParams(window.location.search);
        const token = urlParams.get('t');

        errorMessage = '';
        successMessage = '';
        submitting = true;
        try {
            const result = await confirmEmailAddress(token, false); 
            if(!result) {
                throw new Error('No results returned from confirmEmailAddress');
            }
            else {
                if (result.success) {
                    const emailAddress = result.data.email;
                    await setSetting('email', emailAddress);
                    await setSetting('garden-guid', result.data.gardenGuid);
                    await setSetting('map-data', JSON.parse(result.data.mapData));
                    await setSetting('layer-metadata', JSON.parse(result.data.layerMetadata));
                    await setSetting('privacy', result.data.privacy);
                    await setSetting('realness', result.data.realness);
                    await setSetting('skin', result.data.skin);
                    await setSetting('bottom-menu-animated-buttons-clicked', JSON.parse(result.data.bottomMenuButtonsClicked));
                    await setSetting('current-map-stored', true);
                    await setSetting('garden-version', 'existing'); // in case it was in planning mode and loaded a garden without a plan

                    $bottomMenuAnimatedButtonsClicked = JSON.parse(result.data.bottomMenuButtonsClicked); //if the Bottom Menu component's onMount fired after this pages onMount, we wouldnt have to do this but it is unpredictable!

                    logEvent('confirm_email_success', JSON.stringify({ function: 'load', token: token, email: emailAddress }));
                    successMessage = 'You have successfully loaded the map associated with <b>' + emailAddress + '</b>.'
                } else {
                    logEvent('confirm_email_invalid', JSON.stringify({ function: 'load', token: token, error: result.error }));
                    switch (result.error) { // sensible to keep all displayed text in the front end
                        case 'unknown-token':
                            errorMessage = 'Confirmation failed for an unknown reason. Please restart the Retrieve process.';
                            break;
                        default:
                            errorMessage = result.error;
                            break;
                    }
                }
            }
        } catch (error) {
            logEvent('confirm_email_failure', error.message );
            errorMessage = 'Unable to confirm the email address. ' + error.message + ' Please try again later.';
        }
        finally {
            submitting = false;
        }
        
    }
    
    onMount(async() => {
        await confirmEmail();
    });
    
    </script>
    
    <div class="flex flex-col touch-none" style="height:100vh;height:100dvh;">        
        <main class="p-2 flex flex-grow flex-col">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center">
                <div class="h-16 w-16 mr-2 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                    <i class="fa-solid fa-leaf fa-xl" aria-hidden="true"></i>
                </div>
                Email Address Confirmation
            </h2>

            {#if submitting}
                <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                    Submitting confirmation token ...
                </p>
            {/if}

            {#if errorMessage}
                <p class="mt-4 text-red-500 text-sm leading-relaxed">
                    {errorMessage}
                </p>
            {/if}

            {#if successMessage}
                <p class="mt-4 text-gray-500 text-sm leading-relaxed">
                    {@html successMessage}
                </p>

                <p class="mt-4 text-gray-500 text-sm leading-relaxed">
                    Press the <b>Map</b> button below to continue mapping and analysing your garden.
                </p>
            {/if}


        </main>
        <BottomMenu page='confirm-save' />
    </div>