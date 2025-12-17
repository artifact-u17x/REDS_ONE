<script>

    import { onMount, onDestroy } from 'svelte';
    import * as ModelExplanators from '$lib/helpers/ModelExplanators';
    export let map; 
    export let model;
    export let modelCoefficients;

    const boxWidth = 250;

    let popupVisible = false; 
    let popupContent = []; 
    let popupPosition = { x: 0, y: 0 };

    let handleClickOutside = null;

    const closePopup = () => {
        popupVisible = false;
    };

    const openPopup = (content, position) => {
        popupContent = content;
        popupPosition = position;
        popupVisible = true;
    };

    const getContent = (clusterCellData, clusterScore) => {

        // get the content from the explanators
        // moved outside of the reactive block to avoid the events being attached when model changes
        let content = 'unknown model';
        switch(model) { 
            case 'sparrow-suitability':
                content = ModelExplanators.generateSparrowExplanator(clusterCellData, clusterScore, modelCoefficients[model]); 
                break;
            case 'sparrow-suitability-impact':
                content = ModelExplanators.generateSparrowExplanatorPlannedChanges(clusterCellData, clusterScore, modelCoefficients[model]); 
                break;
            case 'human-life-saved':
                content = ModelExplanators.generateHumanExplanator(clusterCellData, clusterScore); 
                break;
            case 'human-life-saved-impact':
                content = ModelExplanators.generateHumanExplanatorPlannedChanges(clusterCellData, clusterScore); 
                break;                
        }

        return content;
    }

    let mapInitialized = false;

    $: if (map && !mapInitialized) {
        mapInitialized = true; //only attach these events once

        handleClickOutside = (event) => {
            if (!map.getTargetElement().contains(event.target)) {
                closePopup();
            }
        };
        document.addEventListener('click', handleClickOutside);

        map.on('pointerdrag', function(event) {
            closePopup();
        });

        map.on('movestart', function(event) {
            closePopup();
        });

        map.on('click', function(event) {

            // this fires twice on one click. needs investigating

            const feature = map.forEachFeatureAtPixel(event.pixel, function (feature) {
                if(feature.get('features')
                        && feature.get('features')[0].get('cell_data')) {
                    return feature;
                }
            });

            if(feature) {

                const features = feature.get('features');
                
                // sparrow-suitability

                let scoreParameter = 'minutes_saved'; //human-life-saved
                if (model.includes('sparrow-suitability')) {
                    scoreParameter = 'suitability';
                }

                const modelInput = [];
                let totalScore = 0;

                features.forEach(f => {
                    const cellData = f.get('cell_data');
                    for (const key in cellData) {
                        if (!modelInput[key]) {
                            modelInput[key] = 0;
                        }
                        modelInput[key] += parseFloat(cellData[key]);
                    }
                    totalScore += parseFloat(f.get(scoreParameter));
                });

                let modelScore = totalScore; 
                if (model.includes('sparrow-suitability')) {
                    for (const key in modelInput) {
                        modelInput[key] /= features.length; // sparrow cluster coverage
                    }
                    modelScore = totalScore / features.length; // sparrow suitability average
                }

                const content = getContent(modelInput, modelScore);

                // calculate the best position for the popup
                const coordinates = event.coordinate;
                const pixel = map.getPixelFromCoordinate(coordinates);
                const screenWidth = window.innerWidth;
                let x = pixel[0];
                if (x + boxWidth > screenWidth) {
                    x = screenWidth - boxWidth;
                }

                openPopup(content, { x: x, y: pixel[1] });
            } else {
                closePopup();
            }
        });
    }

    // Cleanup event listener when component is destroyed
    onDestroy(() => {
        document.removeEventListener('click', handleClickOutside);
    });

</script>

{#if popupVisible}
    <div class="absolute bg-white border border-black text-gray-700 text-sm font-semibold rounded-sm p-2 z-50" style="left: {popupPosition.x}px; top: {popupPosition.y}px;width: {boxWidth}px;">
        {@html popupContent}
    </div>
{/if}