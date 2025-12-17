<script>

    /* 2025-03-05: Obsolete
     * requirements for user prompts turned out to be quite different
     */

    import { onMount } from 'svelte';
    import { goto } from '@sveltejs/kit/navigation';

    let showModal = false;
    let modalText = '';
    let confirmButtonText = '';
    let confirmButtonAction = () => {};

    const confirmValidityTime = 300; // TODO: Set actual time in seconds
    const sparrowTime = 600; // TODO: Set actual time in seconds
    const savingTime = 900; // TODO: Set actual time in seconds
    const privacyTime = 1200; // TODO: Set actual time in seconds

    const checkConditions = () => {
        // TODO: Implement actual condition checks
        return {
            confirmValidity: true,
            sparrow: true,
            saving: true,
            privacy: true
        };
    };

    const showModalPopup = (text, buttonText, action) => {
        modalText = text;
        confirmButtonText = buttonText;
        confirmButtonAction = action;
        showModal = true;
    };

    onMount(() => {
        const conditions = checkConditions();

        setTimeout(() => {
            if (conditions.confirmValidity) {
                showModalPopup(
                    'Are you for real?',
                    'Confirm validity',
                    () => goto('/confirm-validity')
                );
            }
        }, confirmValidityTime * 1000);

        setTimeout(() => {
            if (conditions.sparrow) {
                showModalPopup(
                    'Please describe sparrow observations.',
                    'Goto Sparrow Observations',
                    () => goto('/sparrows')
                );
            }
        }, sparrowTime * 1000);

        setTimeout(() => {
            if (conditions.saving) {
                showModalPopup(
                    'Please save your data.',
                    'Save',
                    () => goto('/save')
                );
            }
        }, savingTime * 1000);

        setTimeout(() => {
            if (conditions.privacy) {
                showModalPopup(
                    'Please check your privacy settings.',
                    'Check privacy',
                    () => goto('/privacy')
                );
            }
        }, privacyTime * 1000);
    });
</script>

{#if showModal}
    <div class="modal">
        <div class="modal-content">
            <p>{modalText}</p>
            <button on:click={confirmButtonAction}>{confirmButtonText}</button>
            <button on:click={() => showModal = false}>Close</button>
        </div>
    </div>
{/if}

<style>
    .modal {
        display: flex;
        justify-content: center;
        align-items: center;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
    }
    .modal-content {
        background: white;
        padding: 20px;
        border-radius: 5px;
        text-align: center;
    }
    button {
        margin: 5px;
    }
</style></script>