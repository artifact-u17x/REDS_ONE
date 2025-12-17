<script>
    import { onMount } from 'svelte';
    import { setSetting, getSetting } from '$lib/helpers/GardenDatabase';
    import { storeGardenData, logEvent } from '$lib/helpers/RemoteStore';
    import { addProgressMarker, checkProgressMarker } from '$lib/helpers/ProgressMarkerManager';
    import { topMenuAnimatedButtons, bottomMenuAnimatedButtons } from '$lib/helpers/MenuGlobals';
    import * as TopologyFunctions from '$lib/helpers/TopologyFunctions';
    
    import EditionManager from '$lib/components/EditionManager.svelte';

    export let gardenSource; //contains all the map features
    export let gardenVersion; //contains all the map features
    export let layerMetadataManager; //contains the layer data and functions

    let tasksCompleted = [];
    let edition = '';
    let taskText = '';
    let panelVisible = false;
    let panelMoved = false;

    let editionManager = null;

    const tasks = [
        {
            'id': 'realness',
            'editions': ['default', 'prolific', 'purbeck'],
            'text': `Scientists need to know whether your garden information is real or if you are just testing the app. (You can change this later under Privacy.)
                <div class="mt-1 flex justify-center space-x-4">
                    <button id="realButton" class="px-4 py-1 bg-red-500 text-white text-sm rounded-sm hover:bg-red-600 focus:outline-none focus:bg-red-600" >
                        This garden is real
                    </button>
                    <button id="testingButton" class="px-4 py-1 bg-red-500 text-white text-sm rounded-sm hover:bg-red-600 focus:outline-none focus:bg-red-600" >
                        I am just testing
                    </button>
                </div>`,
            'condition': async () => {
                return await checkProgressMarker('indicated-realness');
            }
        },{
            'id': 'find',
            'editions': ['prolific', 'purbeck'],
            'text': 'Find your garden.',
            'topFlashingButtons': ['find'],
            'condition': async () => {
                return await checkProgressMarker('zoomed-to-garden-level');
            }
        },
        {
            'id': 'boundary',
            'editions': ['prolific', 'purbeck'],
            'text': 'Draw your garden boundary, including and sheds and garages.',
            'topFlashingButtons': ['describe-garden', 'boundary'],
            'condition': async () => {
                const boundaryFeatures = getGardenFeatures('boundary', 'existing');   
                return boundaryFeatures.length > 0;
            }
        },
        {
            'id': 'firstPatch',
            'editions': ['prolific'],
            'text': 'Draw your first patch. Tracing around a tree (or group of them) is an easy start if you have any.',
            'topFlashingButtons': ['describe-garden', 'patches'],
            'condition': async () => {
                const patchFeatures = getGardenFeatures('patch', 'existing');   
                return patchFeatures.length > 0;
            }
        },
        {
            'id': 'patchType',
            'editions': ['prolific'],
            'text': 'Describe the type of the patch.',
            'topFlashingButtons': ['describe-garden', 'patches', 'change-or-describe-patch', 'describe-patch'],
            'condition': async () => {
                const patchFeatures = getGardenFeatures('patch', 'existing');
                const unknownFeatures = patchFeatures.filter(feature => feature.get('type') === 'unknown');    
                return unknownFeatures.length < 1;
            }
        },
        {
            'id': 'tutorial1',
            'editions': ['prolific'],
            'text': 'Watch the video tutorial about further patch drawing.',
            'topFlashingButtons':['describe-garden', 'patches', 'help-patch', 'help-patch-tutorial'],
            'condition': async () => {
                return await checkProgressMarker('watched-tutorial');
            }
        },
        {
            'id': 'tutorial2',
            'editions': ['prolific'],
            'text': 'Read the additional help text.',
            'topFlashingButtons':['describe-garden', 'patches', 'help-patch', 'help-patch-instructions'],
            'condition': async () => {
                return await checkProgressMarker('viewed-patch-help');
            }
        },
        { 
            'id': 'nearlyCover',
            'editions': ['prolific'],
            'text': 'Cover the garden with accurate patches.',
            'topFlashingButtons': ['describe-garden', 'patches'],
            'condition': async () => {
                const mapCoverage = getMapCoverage(gardenSource, 'existing', true);
                return mapCoverage >= 900;
            }
        },
        { // this one is unecessary as it will be picked up by the undescribed later
            'id': 'nearlyUndescribed',
            'editions': ['prolific'],
            'text': 'Don&apos;t forget to describe the type of all your patches.',
            'topFlashingButtons': ['describe-garden', 'patches', 'change-or-describe-patch', 'describe-patch'],
            'condition': async () => {
                const mapCoverage = getMapCoverage(gardenSource, 'existing', false);
                return mapCoverage >= 900;
            }
        },
        {
            'id': 'cover',
            'editions': ['prolific'],
            'text': 'Finish the garden using Tidy functions if necessary.',
            'topFlashingButtons': ['describe-garden', 'patches', 'tidy-patches'],
            'condition': async () => {
                const mapCoverage = getMapCoverage(gardenSource, 'existing', true);
                return mapCoverage >= 999;
            }
        },
        {
            'id': 'undescribed',
            'editions': ['prolific'],
            'text': 'Don&apos;t forget to describe the type of all your patches.',
            'topFlashingButtons': ['describe-garden', 'patches', 'change-or-describe-patch', 'describe-patch'],
            'condition': async () => {
                const mapCoverage = getMapCoverage(gardenSource, 'existing', false);
                return mapCoverage >= 999;
            }
        },
        {
            'id': 'certifyPatches',
            'editions': ['prolific'],
            'text': `If your garden is not accurate, use the functions to change the boundary and patch shapes and descriptions until the garden is finished. Click here to certify when ready:
                <div class="mt-1 flex justify-center space-x-4">
                    <button id="certifyPatchesButton" class="px-4 py-1 bg-red-500 text-white text-sm rounded-sm hover:bg-red-600 focus:outline-none focus:bg-red-600" >
                        I have fully and accurately described my garden
                    </button>
                </div>
            `,
            'condition': async () => {
                return await checkProgressMarker('certified-patches');
            }
        },
        {
            'id': 'features',
            'editions': ['prolific'],
            'text': 'Answer the questions about other garden features.',
            'topFlashingButtons': ['describe-garden', 'features', 'other-features'],
            'condition': async () => {
                return layerMetadataManager.layerMetadataExists('other-features');
            }
        },
        {
            'id': 'seenSparrows',
            'editions': ['prolific'],
            'text': 'Report whether you have ever seen a sparrow in your garden.',
            'topFlashingButtons': ['describe-garden', 'animal-sightings', 'sparrows'],
            'condition': async () => {
                return layerMetadataManager.layerMetadataExists('sparrows');
            }
        },
        {
            'id': 'drawSparrowOA',
            'editions': ['prolific'],
            'text': 'Draw an area where you have seen sparrows.',
            'topFlashingButtons': ['describe-garden', 'animal-sightings', 'sparrows'],
            'condition': async () => {

                const seenSparrows = layerMetadataManager.layerMetadataAnswer('sparrows', 'ever-seen-sparrows');
                if(seenSparrows !== 'yes') {
                    return true;    
                }

                const sparrowFeatures = getGardenFeatures('sparrows');  
                return sparrowFeatures.some(feature => feature.get('metadata'));
            }
        },
        {
            'id': 'certifySparrows',
            'editions': ['prolific'],
            'text': `Continue adding areas you have seen sparrows, if necessary, until you can click to certify:`
                + createCertificationButton('certifySparrowsButton', 'I have fully described all sparrow sightings in my garden'),
            'topFlashingButtons': ['describe-garden', 'animal-sightings', 'sparrows'],
            'condition': async () => {

                const seenSparrows = layerMetadataManager.layerMetadataAnswer('sparrows', 'ever-seen-sparrows');
                if(seenSparrows !== 'yes') {
                    return true;
                }

                return await checkProgressMarker('certified-sparrows');
            }
        },
        {
            'id': 'seenSquirrels',
            'editions': ['purbeck'],
            'text': 'Report whether you have ever seen a squirrel in your garden.',
            'topFlashingButtons': ['describe-garden', 'animal-sightings', 'squirrels'],
            'condition': async () => {
                return layerMetadataManager.layerMetadataExists('squirrels');
            }
        },
        {
            'id': 'drawSquirrelOA',
            'editions': ['purbeck'],
            'text': 'Draw an area where you have seen squirrels.',
            'topFlashingButtons': ['describe-garden', 'animal-sightings', 'squirrels'],
            'condition': async () => {

                const seenSquirrels = layerMetadataManager.layerMetadataAnswer('squirrels', 'ever-seen-squirrels');
                if(seenSquirrels !== 'yes') {
                    return true;    
                }

                const squirrelFeatures = getGardenFeatures('squirrels');  
                return squirrelFeatures.some(feature => feature.get('metadata'));
            }
        },
        {
            'id': 'certifySquirrels',
            'editions': ['purbeck'],
            'text': `Continue adding areas you have seen squirrels, if necessary, until you can click to certify:`
                + createCertificationButton('certifySquirrelsButton', 'I have fully described all squirrel sightings in my garden'),
            'topFlashingButtons': ['describe-garden', 'animal-sightings', 'squirrels'],
            'condition': async () => {

                const seenSquirrels = layerMetadataManager.layerMetadataAnswer('squirrels', 'ever-seen-squirrels');
                if(seenSquirrels !== 'yes') {
                    return true;
                }

                return await checkProgressMarker('certified-squirrels');
            }
        },
        {
            'id': 'haveFeeders',
            'editions': ['prolific', 'purbeck'],
            'text': 'Report whether you have bird feeders in your garden.',
            'topFlashingButtons': ['describe-garden', 'features', 'bird-feeders'],
            'condition': async () => {
                return layerMetadataManager.layerMetadataExists('bird-feeders', 'existing');
            }
        },
        {
            'id': 'drawBirdFeeders',
            'editions': ['prolific', 'purbeck'],
            'text': 'Draw an area where you have bird feeders.',
            'topFlashingButtons': ['describe-garden', 'features', 'bird-feeders'],
            'condition': async () => {

                const haveFeeders = layerMetadataManager.layerMetadataAnswer('bird-feeders', 'have-bird-feeders', 'existing');
                if(haveFeeders !== 'yes') {
                    return true;    
                }

                const feederFeatures = getGardenFeatures('bird-feeders');  
                return feederFeatures.some(feature => feature.get('metadata'));
            }
        },
        {
            'id': 'certifyBirdFeeders',
            'editions': ['prolific', 'purbeck'],
            'text': `Continue adding areas where you have bird feeders, if necessary, until you can click to certify:`
                + createCertificationButton('certifyFeedersButton', 'I have fully described all bird feeders in my garden'),
            'topFlashingButtons': ['describe-garden', 'features', 'bird-feeders'],                
            'condition': async () => {

                const haveFeeders = layerMetadataManager.layerMetadataAnswer('bird-feeders', 'have-bird-feeders', 'existing');
                if(haveFeeders !== 'yes') {
                    return true;
                }

                return await checkProgressMarker('certified-bird-feeders');
            }
        },
        {
            'id': 'haveOaks',
            'editions': ['purbeck'],
            'text': 'Report whether you have oak trees in your garden.',
            'topFlashingButtons': ['describe-garden', 'features', 'oaks'],
            'condition': async () => {
                return layerMetadataManager.layerMetadataExists('oaks', 'existing');
            }
        },
        {
            'id': 'drawOaks',
            'editions': ['purbeck'],
            'text': 'Draw an oak tree in your garden.',
            'topFlashingButtons': ['describe-garden', 'features', 'oaks'],
            'condition': async () => {

                const haveOaks = layerMetadataManager.layerMetadataAnswer('oaks', 'have-oaks', 'existing');
                if(haveOaks !== 'yes') {
                    return true;    
                }

                const oakFeatures = getGardenFeatures('oaks');  
                return oakFeatures.some(feature => feature.get('metadata'));
            }
        },
        {
            'id': 'certifyOaks',
            'editions': ['purbeck'],
            'text': `Continue adding oak trees, if necessary, until you can click to certify:`
                + createCertificationButton('certifyOaksButton', 'I have fully described all oak trees in my garden'),
            'topFlashingButtons': ['describe-garden', 'features', 'oaks'],                
            'condition': async () => {

                const haveOaks = layerMetadataManager.layerMetadataAnswer('oaks', 'have-oaks', 'existing');
                if(haveOaks !== 'yes') {
                    return true;    
                }

                return await checkProgressMarker('certified-oaks');
            }
        },
        {
            'id': 'havePines',
            'editions': ['purbeck'],
            'text': 'Report whether you have pine trees in your garden.',
            'topFlashingButtons': ['describe-garden', 'features', 'pines'],
            'condition': async () => {
                return layerMetadataManager.layerMetadataExists('pines', 'existing');
            }
        },
        {
            'id': 'drawPines',
            'editions': ['purbeck'],
            'text': 'Draw an pine tree in your garden.',
            'topFlashingButtons': ['describe-garden', 'features', 'pines'],
            'condition': async () => {

                const havePines = layerMetadataManager.layerMetadataAnswer('pines', 'have-pines', 'existing');
                if(havePines !== 'yes'){
                    return true;    
                }

                const pineFeatures = getGardenFeatures('pines');  
                return pineFeatures.some(feature => feature.get('metadata'));
            }
        },
        {
            'id': 'certifyPines',
            'editions': ['purbeck'],
            'text': `Continue adding pine trees, if necessary, until you can click to certify:`
                + createCertificationButton('certifyPinesButton', 'I have fully described all pine trees in my garden'),
            'topFlashingButtons': ['describe-garden', 'features', 'pines'],                
            'condition': async () => {

                
                const havePines = layerMetadataManager.layerMetadataAnswer('pines', 'have-pines', 'existing');
                if(havePines !== 'yes'){
                    return true;    
                }

                return await checkProgressMarker('certified-pines');
            }
        },
        {
            'id': 'complete',
            'editions': ['prolific'],
            'text': `You have completed the final Task. Please return to the Qualtrics questionnaire that sent you here and enter the following completion symbol: &#x25B2;.`,
                //<a href="https://www.bbc.co.uk" class="underline text-blue-600">Return to the questionaire</a> and submit it to complete the study.
            //`,
            'condition': async () => {

                return false;
            }
        }
    ];



    function processPanelButton(progressMarker) {

        (async () => {
            const firstTimeCertifiedPatches = await addProgressMarker(progressMarker);
            if (firstTimeCertifiedPatches) {
                await checkTasks();
            }
        })();
    }

    function processRealnessButton(realness) {

        (async () => {
            setSetting('realness', realness);
            const firstTimeCertifiedPatches = await addProgressMarker('indicated-realness');
            if (firstTimeCertifiedPatches) {
                await checkTasks();
            }
        })();
    }

    function handleTaskButtonClick(event) {
        
        // This is rather roundabout way of accessing Svelte functions from the dynamically built task panel
        // Cannot directly access functions from an inline handled as they are compliled into something different
        // So, name the button and call functions from here

        switch (event.target.id ) {

            case 'certifyPatchesButton': 
                processPanelButton('certified-patches');
                break;
            case 'certifySparrowsButton': 
                processPanelButton('certified-sparrows');
                break;
            case 'certifySparrowBuildingsButton': 
                processPanelButton('certified-sparrow-buildings');
                break;
            case 'certifySquirrelsButton': 
                processPanelButton('certified-squirrels');
                break;
            case 'certifyFeedersButton': 
                processPanelButton('certified-bird-feeders');
                break;
            case 'certifyOaksButton': 
                processPanelButton('certified-oaks');
                break;                
            case 'certifyPinesButton': 
                processPanelButton('certified-pines');
                break; 
            case 'realButton': 
                processRealnessButton('real');
                break;                
            case 'testingButton': 
                processRealnessButton('testing');
                break;
            
        }
    }

    function createCertificationButton(id, text) {
        return `<div class="mt-1 flex justify-center space-x-4">
                    <button id="` + id + `" class="px-4 py-1 bg-red-500 text-white text-sm rounded-sm hover:bg-red-600 focus:outline-none focus:bg-red-600" >
                        ` + text + `
                    </button>
                </div>`;
    }

    /*** Panel drawing functions ***/
  
    let panelStyle = {
      left: '8px',
      top: '8px',
    };

    document.addEventListener('dragover', event => {
        event.preventDefault(); // Prevent the "illegal" drag icon
        // doesnt work event.dataTransfer.dropEffect = 'move'; // Change cursor to "move"
        // doesnt work document.body.style.cursor = 'grabbing'; // Closed hand cursor

    });

    document.addEventListener('dragenter', event => {
        event.preventDefault(); // Allow dragging over the element
    });

    function resetPosition() {
        panelMoved = false;
        panelStyle.left = '8px';
        panelStyle.top = '8px';
        setSetting('task-panel-position', JSON.stringify(panelStyle));
    }
  
    function onDragStart(event) {

        event.dataTransfer.setDragImage(new Image(), 0, 0); // Hide drag image
        event.target.startX = event.clientX - parseInt(panelStyle.left);
        event.target.startY = event.clientY - parseInt(panelStyle.top);
        // document.querySelector('.draggable-panel').classList.add('dragging'); // browser is overriding all attempts to adjust the cursor
        event.target.style.cursor = 'grabbing'; // Closed hand cursor
        event.dataTransfer.effectAllowed = "move"
    }
  
    function onDrag(event) {
        if (event.clientX === 0 && event.clientY === 0) return; // Skip invalid drag events
        event.preventDefault();
        const parentRect = event.target.parentElement.getBoundingClientRect();
        const panelRect = event.target.getBoundingClientRect();
    
        let newLeft = event.clientX - event.target.startX;
        let newTop = event.clientY - event.target.startY;
    
        // Boundary checks
        if (newLeft < 0) newLeft = 0;
        if (newLeft + panelRect.width > parentRect.width) newLeft = parentRect.width - panelRect.width - 1 ; // 1px for the margin (which is there to keep it line with the [i])
        if (newTop < 0) newTop = 0;
        if (newTop + panelRect.height > parentRect.height) newTop = parentRect.height - panelRect.height;
    
        panelStyle.left = newLeft + 'px';
        panelStyle.top = newTop + 'px';
    }
  
    function onDragEnd(event) {
        event.preventDefault();
        setSetting('task-panel-position', JSON.stringify(panelStyle));
        document.querySelector('.draggable-panel').classList.remove('dragging');
        event.target.style.cursor = ''; // Remove closed hand cursor
        panelMoved = true;
    }

    /*** Task management functions ***/

    export function getMapCoverage(gardenSource, gardenVersion, includeUnknown = false) {

        // noting that for the plan panel we are only interested in the existing version 
        // but that this function shouldnt be called when in plan version 

        // sometimes we want to include unknown patches in the coverage calculation
        // so that we can redirect to the describe panel, not the tidy panel

        // 2025-03-28 this has moved from GardenMap to here so it can be used by both

        let mapCoverage = 0;

        const patchGeometries = gardenSource.getFeatures()
            .filter(feature => feature.get('layer') === 'patch' 
                && (feature.get('type') !== 'unknown' || includeUnknown)
                && feature.get('garden-version') === gardenVersion)
            .map(feature => feature.getGeometry());

        let patchArea = 0;
        if(patchGeometries.length > 0) {
            patchArea = TopologyFunctions.getAreaOfPolygons(patchGeometries);
        }

        const boundaryGeometries = gardenSource.getFeatures()
            .filter(feature => feature.get('layer') === 'boundary' 
                && feature.get('garden-version') === gardenVersion)
            .map(feature => feature.getGeometry());

        let boundaryArea = 0;
        if(boundaryGeometries.length > 0) {
            boundaryArea = TopologyFunctions.getAreaOfPolygons(boundaryGeometries);
        }

        if(boundaryArea !== 0 && patchArea !== 0) {
            mapCoverage = Math.floor(patchArea * 1000 / boundaryArea);
        }   

        return mapCoverage;
    }

    const getGardenFeatures = (layer, version = '') => {

        const features = gardenSource.getFeatures();
        let versionFeatures = features;
        if(version.length > 0) {
            versionFeatures = features.filter(feature => feature.get('garden-version') === version);
        }
        return versionFeatures.filter(feature => feature.get('layer') === layer);
    }

    let strikeThrough = false;
    let hideLine = false;
    let fadeOut = false;
    let fadeIn = false;

    const updateText = (newText, topFlashingButtons, bottomFlashingButtons, complete = false) => {

        strikeThrough = false;
        hideLine = false;
        fadeOut = false;
        fadeIn = false;

        /* does the change task animation sequence */

        setTimeout(() => {
            strikeThrough = true;
            console.log('Taskupdate: start strokethrough');
            setTimeout(() => {
                hideLine = true; // Make the line disappear

                setTimeout(() => {
                    fadeOut = true; // Fade out old text

                    setTimeout(() => {
                        // console.log('Taskupdate: animation');
                        taskText = newText; // Change text
                        fadeOut = false;
                        fadeIn = true; // Fade in new text
                        strikeThrough = false;
                        hideLine = false;

                        topMenuAnimatedButtons.set(topFlashingButtons);
                        bottomMenuAnimatedButtons.set(bottomFlashingButtons);

                        isCheckingTasks = false;

                        /*
                        if(complete) {
                            setTimeout(() => {
                                panelVisible = false;
                            }, 5000);
                        }
                        */

                    }, 500);
                }, 300);
            }, 1000); //let the pen stroke linger before removing it
        }, 500);

    }

    function getCurrentTask() {

        let currentTask = null;
        for (const task of tasks) {
            if (task.editions.includes(edition) 
                    && !tasksCompleted.includes(task.id)) {
                currentTask = task;
                break;
            }
        }

        return currentTask;
    }


    let isCheckingTasks = false;

    export async function checkTasks() {

        // Get the user out of planning mode
        if(gardenVersion !== 'existing') {
            const currentTask = getCurrentTask();
            if(currentTask) {  // if there is a current task and we are in planning mode
                taskText = 'Stop planning to complete the tasks.';
                topMenuAnimatedButtons.set(['plan-garden', 'stop-planning']);
                bottomMenuAnimatedButtons.set([]);
                panelVisible = true; 
                return;                 
            }
        }
        
        // this solves the problem of finishing tasks quickly in succession. The second will wait for the first to finish
        while (isCheckingTasks) {
            await new Promise(resolve => setTimeout(resolve, 100)); // Wait until the task is finished
        }
        isCheckingTasks = true;

        let currentTask = null;
        let previousTaskCompleted = false;
        for (const task of tasks) {
            if (task.editions.includes(edition) 
                    && !tasksCompleted.includes(task.id)) {
                const conditionMet = await task.condition();
                if (conditionMet) {
                    tasksCompleted.push(task.id);
                    logEvent('task-completed', JSON.stringify({task: task.id}));
                    previousTaskCompleted = true;
                } 
                else { 
                    currentTask = task;
                    break;
                }
            }
        }

        if(currentTask) {
            if(previousTaskCompleted) {
                topMenuAnimatedButtons.set([]);
                bottomMenuAnimatedButtons.set([]);

                const topFlashingButtons = currentTask.topFlashingButtons || [];
                const bottomFlashingButtons = currentTask.bottomFlashingButtons || [];
                updateText(currentTask.text, topFlashingButtons, bottomFlashingButtons); // update with animation
            } 
            else {
                // console.log('Taskupdate: no animation');
                taskText = currentTask.text; //dont animate if the previous one wasnt just completed
                topMenuAnimatedButtons.set(currentTask.topFlashingButtons || []);
                bottomMenuAnimatedButtons.set(currentTask.bottomFlashingButtons || []);
                isCheckingTasks = false;
            }
            panelVisible = true; // show the task list
        } 
        else {
            /* 2025-06-16 now no longer sensible for when there is just one task (ie for new default)
            if(previousTaskCompleted) {
                updateText('You have completed all the tasks', [], [], true); // update with animation
            }
            else {
                panelVisible = false;
            }
            */
            panelVisible = false;
            isCheckingTasks = false;
        }

        await setSetting('tasks-completed', tasksCompleted);
        await storeGardenData();
    }

    export async function initialise() {

        /* onMount is called toooo laaaate for this*/
        
        edition = await editionManager.getEdition(true);

        // populates the tasks completed from the database
        // so that buttons are not animated if they have already been clicked
        // putting it here makes sure it is always available
        tasksCompleted = await getSetting('tasks-completed');
        if(!tasksCompleted) {
            tasksCompleted = [];
        }
        
        // initialise with the current task so that when the check is done it will get struck through
        // this is the best solution for returning from another page e.g. Tutorial
        const currentTask = getCurrentTask();
        if(currentTask) {
            // console.log('Taskupdate: initialise');
            taskText = currentTask.text;
            topMenuAnimatedButtons.set(currentTask.topFlashingButtons || []);
            bottomMenuAnimatedButtons.set(currentTask.bottomFlashingButtons || []);
        }

    }


    onMount(async() =>  {

        const savedPosition = await getSetting('task-panel-position');
        if (savedPosition) {
            panelStyle = JSON.parse(savedPosition);
            if(panelStyle.left !== "8px" || panelStyle.top !== "8px") {
                panelMoved = true;
            }
        }

    });


  </script>
  
{#if panelVisible}
<div class="draggable-panel absolute top-[8px] left-[8px] right-[8px] m-[1px] sm:w-[400px] p-2 bg-white text-gray-700 z-[70] rounded-[2px] text-sm"
    draggable="true"
    style="left: {panelStyle.left}; top: {panelStyle.top};"
    on:dragstart={onDragStart}
    on:drag={onDrag}
    on:dragend={onDragEnd}
    role="dialog"
>
    <div class="drag-handle absolute top-0 left-1/2 transform -translate-x-1/2">
        <svg class="drag-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
            <path d="M4 9h16v2H4zm0 4h16v2H4z"/>
        </svg>
    </div>
    <button class="reset-button absolute top-0 right-1 {panelMoved ? 'panel-moved' : 'panel-not-moved'} " on:click={resetPosition} >
        <svg class="reset-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
            <path d="M7 14l5-5 5 5z"/>
        </svg>
    </button>
    <h2 class="font-medium">Current Task</h2>
    <div on:click={handleTaskButtonClick} 
        class="text-container 
            {strikeThrough ? 'strike' : ''} 
            {hideLine ? 'hide-line' : ''} 
            {fadeOut ? 'fade-out' : ''} 
            {fadeIn ? 'fade-in' : ''} 
            {fadeIn ? 'no-line' : ''}">
        {@html taskText}
    </div>

</div>
{/if}
<EditionManager bind:this={editionManager}/>


<style>

    /* TODO - transfer these to Tailwind where poss */

    .draggable-panel {
        /*position: fixed;*/
        background: white;
        /*border: 1px solid black;
        padding: 10px;
        z-index: 1000;*/
        cursor: grab;
    }

    .dragging {
        cursor: grabbing;
    }

    .drag-icon, .reset-icon {
        width: 24px;
        height: 24px;
        fill: #AAA;
    }

    .panel-moved {
        display:block;
    }

    .panel-not-moved {
        display:none;
    }

    @media (max-width: 640px) {
        .drag-icon, .reset-icon {
            display: none;
        }
    }

    .text-container {
        display: inline-block;
        position: relative;
        transition: opacity 0.5s;
    }

    .text-container::after {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        width: 0;
        height: 100%;
        background: rgb(0, 255, 0);
        opacity: 0.7;
        transition: width 0.5s linear; 
    }

    /* Expand the red line */
    .strike::after {
        width: 100%;
    }

    /* Fade out the line without shrinking it */
    .hide-line::after {
        transition: opacity 0.3s ease-out;
    }

    /* Fading Effects */
    .fade-out {
        opacity: 0;
    }

    .fade-in {
        opacity: 1;
    }

    /* Ensure the new text doesn't inherit the red line */
    .no-line::after {
        content: none;
    }

</style>