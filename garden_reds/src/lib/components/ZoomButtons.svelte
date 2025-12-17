<script>

    /*
    let zoomInterval;
    
    function startZoom(zoomStep) {
        zoomInterval = setInterval(() => {
            const currentZoom = mapView.getZoom();
            const newZoom = currentZoom + zoomStep;
            console.log(zoomStep);
            mapView.setZoom(newZoom);
        }, 50);
    }
    */

    function doZoom(zoomStep) {
        const currentZoom = mapView.getZoom();
        const newZoom = currentZoom + zoomStep;
        mapView.setZoom(newZoom);
    }

    function zoomToFit() {
    
        const extent = vectorSource.getExtent();
        mapView.fit(extent, {padding: [50, 50, 50, 50]});
    }

    function zoom(direction) {
        
        const zoomDistance = 0.2;
        
        switch (direction) {
            case 'in':
                doZoom(zoomDistance);
                break;
            case 'out':
                doZoom(-1 * zoomDistance);
                break;
            case 'fit':
                zoomToFit();
                return
            /*case 'stop':
                clearInterval(zoomInterval);
                return;
            */
        }
    } 
  
    export let mapView;
    export let vectorSource;
    
    </script>
    
    <div class="ol-zoom ol-control z-20 ">
        <button on:click={() => zoom('in')} class="text-[#666666] focus:!outline-none !flex items-center justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-4 w-4">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
        </button>
        <!--
        <button on:click={() => zoom('fit')} class="text-[#666666] focus:outline-none hover:!text-white hover:bg-[#666666] !flex items-center justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-4 w-4">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M4 4h16v16H4z"></path>
            </svg>
        </button>
        -->
        <button on:click={() => zoom('out')} class="text-[#666666] focus:!outline-none !flex items-center justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-4 w-4">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M18 12H6"></path>
            </svg>
        </button>
    </div>