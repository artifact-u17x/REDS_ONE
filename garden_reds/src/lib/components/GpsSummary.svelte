
<script>

    export let cornerMethod = null;
    export let lonLatPosition = null;
    export let accuracy = null;
    
</script>


{#if cornerMethod === 'walk'}
    
    <div class="absolute left-0 top-0 z-30 m-1">
        <div class="text-white">Longitude: {#if lonLatPosition } {lonLatPosition[0]}&deg; {:else} unknown {/if}</div>
        <div class="text-white">Latitude:  {#if lonLatPosition } {lonLatPosition[1]}&deg; {:else} unknown {/if}</div>
        <div class="text-white">Accuracy:  {#if lonLatPosition } {accuracy}m {:else} unknown {/if}</div>
    </div>

{/if}

