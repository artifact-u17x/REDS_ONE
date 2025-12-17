<script>

    import { onMount } from 'svelte';
    import { submitEmailAddress, logEvent } from '$lib/helpers/RemoteStore';
    import { getSetting, setSetting } from '$lib/helpers/GardenDatabase';
    
    import BottomMenu from '$lib/components/BottomMenu.svelte'
    import EditionManager from '$lib/components/EditionManager.svelte';

    let storedEmailAddress = '';
    let newEmailAddress = '';
    let submitting = false;
    let errorMessage = '';
    let successMessage = '';
    let editionManager = null;
    let edition = '';

    const handleSubmitClick = async (event) => {

        logEvent('submit_email_started', JSON.stringify({ function: 'save', email: newEmailAddress }));
        errorMessage = '';
        successMessage = '';
        submitting = true;
        try {
            const result = await submitEmailAddress(newEmailAddress, true); 
            if(!result) {
                throw new Error('No results returned from sendEmailAddress');
            }
            else {
                if (result.success) {
                    logEvent('submit_email_success', JSON.stringify({ function: 'save', email: newEmailAddress, }));
                    successMessage = 'An email has been sent to <code>' + newEmailAddress + '</code> (double check this is correct). Please confirm that this address is yours by pressing the <b>Confirm Email</b> button inside the email.';                
                } else {
                    logEvent('submit_email_invalid', JSON.stringify({ function: 'save', email: newEmailAddress, error: result.error }));
                    switch (result.error) { // sensible to keep all displayed text in the front end
                        case 'email-required':
                            errorMessage = 'Please enter an email address.';
                            break;
                        case 'email-invalid':
                            errorMessage = 'Please enter a valid email address.';
                            break;
                        case 'email-exists':
                            errorMessage = 'This email address is already in use. Please enter another one.';
                            break;
                        case 'email-confirmed':
                            errorMessage = 'You are already saving to that email address.';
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
        edition = await editionManager.getEdition(false); //get the edition without showing the selector
    
        logEvent('app_save_opened');
    });
    
    </script>
    
    <div class="flex flex-col touch-none" style="height:100vh;height:100dvh;">
        <main class="p-2 flex flex-grow flex-col">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center">
                <div class="h-16 w-16 mr-2 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                    <i class="fa-solid fa-leaf fa-xl" aria-hidden="true"></i>
                </div>
                Register Garden
            </h2>

            
            <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                You can link your map to your email address so that you can retrieve it later on any device by using the Retrieve function.
            </p>

            {#if edition === 'prolific'}
                <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                    (If you are a Prolific user, please note that you are not required to do this. You only need to do the tasks stated in the "Current Tasks" panel, which you will see in the bottom left if you go back from here.)
                </p>
            {/if}

            <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                {#if storedEmailAddress}
                
                    This map is currently stored against <b>{storedEmailAddress}</b> but you can change it to a different address by entering it 
                    below and pressing <b>Submit</b>.
                
                {:else}                
                    Please enter an email address, then press the <b>Submit</b> button.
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
    <EditionManager bind:this={editionManager}/>