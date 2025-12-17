<script>
    import TopMenuButton from '$lib/components/TopMenuButton.svelte';
    
    export let menuArea;
    export let areaPath;
    export let buttonPath;

</script>

<div id="{menuArea.id}" 
        class:hidden="{!areaPath.includes(menuArea.id)}"
        class="lg:px-2 lg:pt-2">
    <div 
            class:pb-2="{menuArea.buttons.length > 0}"
            class="w-full box-border bg-top-menu-color-{menuArea.id} border-gray-600 lg:rounded-[2px]" 
    >
        <div class="description-container text-gray-700 font-medium text-sm font-bold pt-2 pb-2 px-2 text-center relative">{@html menuArea.description}</div>
        <div class="button-row flex justify-center flex-wrap gap-2 relative" class:hidden={menuArea.hideButtons}>

        {#each menuArea.buttons as button}
            <TopMenuButton {buttonPath} {button} on:topMenuButtonClick />
        {/each}

        </div>
    </div>
</div>