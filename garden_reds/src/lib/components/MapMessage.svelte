<script>

let mapMessage = null;

let temporaryMessageTimer = null;
let errorColour = false;

function clearTemporaryMapMessage() {

    mapMessage = '';

    clearTimeout(temporaryMessageTimer)
    temporaryMessageTimer = null;
}

export function show(message, error = false) {

    if(mapMessage != message) {

        clearTemporaryMapMessage();

        temporaryMessageTimer = setTimeout(function () {
            clearTemporaryMapMessage();
        }, 3000);

        mapMessage = message;

        errorColour = error;
    }
}
</script>


<div id="mapMessage" 
    class:hidden="{!mapMessage}" 
    class:text-red-500="{errorColour}" 
    class:text-white="{!errorColour}"
    class="absolute top-0 left-0 w-full h-full flex justify-center items-center  bg-transparent pb-8 text-center text-4xl font-bold text-white z-20 pointer-events-none hidden">
    {mapMessage}
</div>



