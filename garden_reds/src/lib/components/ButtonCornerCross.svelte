
<script>

    export let cornerMethod = null;
    
</script>


{#if cornerMethod && cornerMethod !== 'direct' && cornerMethod !== 'trace'}
    
    <div class="absolute inset-0 flex items-center justify-center pointer-events-none z-30">
        <div class="absolute w-0.5 h-8 bg-red-500"></div>
        <div class="absolute w-8 h-0.5 bg-red-500"></div>
    </div>

{/if}

