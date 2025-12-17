<script>

    import { onMount } from 'svelte';
    import { submitEmailAddress, logEvent } from '$lib/helpers/RemoteStore';
    import { getSetting, setSetting } from '$lib/helpers/GardenDatabase';
    
    import BottomMenu from '$lib/components/BottomMenu.svelte'

    let storedEmailAddress = '';
    let newEmailAddress = '';
    let submitting = false;
    let errorMessage = '';
    let successMessage = '';

    const handleSubmitClick = async (event) => {

        logEvent('submit_email_started', JSON.stringify({ function: 'load', email: newEmailAddress,  }));
        errorMessage = '';
        successMessage = '';
        submitting = true;
        try {
            const result = await submitEmailAddress(newEmailAddress, false); 
            if(!result) {
                throw new Error('No results returned from sendEmailAddress');
            }
            else {
                if (result.success) {
                    logEvent('submit_email_success', JSON.stringify({ function: 'load', email: newEmailAddress  }));
                    successMessage = 'An email has been sent to <b>' + newEmailAddress + '</b>. Please confirm that this address is yours by pressing the <b>Confirm Email</b> button inside the email.';                
                } else {
                    logEvent('submit_email_invalid', JSON.stringify({ function: 'load', email: newEmailAddress, error: result.error }));
                    switch (result.error) { // sensible to keep all displayed text in the front end
                        case 'email-required':
                            errorMessage = 'Please enter an email address.';
                            break;
                        case 'email-invalid':
                            errorMessage = 'Please enter a valid email address.';
                            break;
                        case 'garden-not-found':
                            errorMessage = 'No map is associated with this email address.';
                            break;
                        case 'email-confirmed':
                            errorMessage = 'The map for that email address is already loaded.';
                            break;
                        default:
                            errorMessage = result.error;
                            break;
                    }
                }
            }
        } catch (error) {
            logEvent('submit_email_failure', error.message );
            errorMessage = 'Unable to submit the email address. ' + error.message + ' Please try again later.';
        }
        finally {
            submitting = false;
        }
        
    }
    
    onMount(async () => {

        storedEmailAddress = await getSetting('email');
    
        logEvent('app_load_opened');
    });
    
    </script>
    
    <div class="flex flex-col touch-none" style="height:100vh;height:100dvh;">
        <main class="p-2 flex flex-grow flex-col">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center">
                <div class="h-16 w-16 mr-2 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                    <i class="fa-solid fa-leaf fa-xl" aria-hidden="true"></i>
                </div>
                Retrieve Garden
            </h2>

            
            <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                You can retrieve map data that you have previously registered against an email address.
            </p>

            <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                {#if storedEmailAddress}
                
                    This map is currently registered against <b>{storedEmailAddress}</b> but you can retrieve a different map by entering the email address 
                    and pressing <b>Submit</b>.
                
                {:else}                
                    Please enter the email address, then press the <b>Submit</b> button.
                {/if}
            </p>
            
            {#if !submitting && !successMessage}
                <div class="mt-4 flex justify-center space-x-4">
                    <input type="email" bind:value={newEmailAddress} class="border border-gray-300 rounded-sm p-1 ps-4 w-80 text-sm focus:outline-none focus:ring-2 focus:ring-red-500" placeholder="Enter an email address">
                    <button class="px-4 py-1 bg-red-500 text-white text-sm rounded-sm hover:bg-red-600 focus:outline-none focus:bg-red-600" on:click={handleSubmitClick} >Submit</button>
                </div>
            {/if}

            {#if submitting}
                <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                    Submitting email address...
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
            {/if}

        </main>
        <BottomMenu page='save' />
    </div>