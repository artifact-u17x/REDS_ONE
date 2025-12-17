<script>

    import { onMount } from 'svelte';
    import { confirmEmailAddress, logEvent } from '$lib/helpers/RemoteStore';
    import { getSetting, setSetting } from '$lib/helpers/GardenDatabase';
    
    import BottomMenu from '$lib/components/BottomMenu.svelte'

    let submitting = false;
    let errorMessage = '';
    let successMessage = '';

    const confirmEmail = async () => {

        logEvent('confirm_email_started', JSON.stringify({ function: 'save', }));

        const urlParams = new URLSearchParams(window.location.search);
        const token = urlParams.get('t');

        errorMessage = '';
        successMessage = '';
        submitting = true;
        try {
            const result = await confirmEmailAddress(token, true); 
            if(!result) {
                throw new Error('No results returned from confirmEmailAddress');
            }
            else {
                if (result.success) {
                    const emailAddress = result.data.email;
                    setSetting('email', emailAddress);
                    // N.B. if coming to a different browser after clicking the link, the garden guid will be different
                    // TODO: decide if this is a problem, and load all the values if it is
                    logEvent('confirm_email_success', JSON.stringify({ function: 'save', token: token, email: emailAddress }));
                    successMessage = 'Email address <b>' + emailAddress + '</b> has been confirmed and you can use it to load your Garden Advice map in the future and from other devices.'
                } else {
                    logEvent('confirm_email_invalid', JSON.stringify({ function: 'save', token: token, error: result.error }));
                    switch (result.error) { // sensible to keep all displayed text in the front end
                        case 'unknown-token':
                            errorMessage = 'Confirmation failed for an unknown reason. Please restart the Register process.';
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
    
    onMount(() => {
    
        confirmEmail();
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