<script>
	export let dialog
</script>

<dialog class="text-gray-700 hover:text-white bg-white font-medium rounded-sm text-sm p-2 text-center" bind:this={dialog} on:close>
    <slot/>
    <div>
        <button class="text-gray-700 hover:text-white border border-gray-600 bg-white hover:bg-gray-700 font-medium rounded-sm text-sm px-3 py-0.5 mt-1 text-center" on:click={() => dialog.close()}>OK</button>
    </div>
</dialog>
