<script>

import { onMount, onDestroy } from 'svelte';
import { v4 as uuidv4 } from 'uuid';

import Intro from '$lib/components/Intro.svelte'
import TopMenu from '$lib/components/TopMenu.svelte'
import BottomMenu from '$lib/components/BottomMenu.svelte'
import GardenMap from '$lib/components/GardenMap.svelte'
import { storeGardenData, logEvent, logReferrer } from '$lib/helpers/RemoteStore';
import { getSetting, setSetting } from '$lib/helpers/GardenDatabase';
import { runVersionUpdates } from '$lib/helpers/ApplicationVersionManager';
import { parseUserAgent } from '$lib/helpers/DeviceData';
import { patchFunctionPrefix } from '$lib/../../../shared/PatchTypeData';
import gpapLayers from '$lib/../../../shared/GpapLayers.json';

import DataSync from '$lib/components/DataSync.svelte';

let viewedIntro = false;
let initialised = false; //initialised flag stops intro or main flashing up before the other is displayed

let topMenu = null; //TODO: not currently using this
let gardenMap = null; 


const topMenuButtonClick = (event) => {

    const handleLayerCases = (layer, buttonFunction) => {

        switch (buttonFunction) {
            case `${layer}`:
                console.log('showLayerMetadataWizard');
                gardenMap.showLayerMetadataWizard(layer, true);
                break;
            case `layer-metadata-${layer}`:
            case `layer-metadata-no-${layer}`:
                gardenMap.showLayerMetadataWizard(layer, false);
                break;
            case `add-${layer}`:
                // no zoom to boundary gardenMap.zoomToBoundary();
                break;
            case `trace-${layer}`:
                gardenMap.traceShape(layer);
                break;
            case `direct-${layer}`:
                gardenMap.cornersShape(layer, 'direct');
                break;
            case `delete-direct-${layer}-corner`:
                gardenMap.deleteLastCorner();
                break;
            case `complete-direct-${layer}`:
                gardenMap.completeShape();
                break;
            case `cross-${layer}`:
                gardenMap.cornersShape(layer, 'cross');
                break;
            case `create-cross-${layer}-corner`:
                gardenMap.createCorner();
                break;
            case `delete-cross-${layer}-corner`:
                gardenMap.deleteLastCorner();
                break;
            case `complete-cross-${layer}`:
                gardenMap.completeShape();
                break;
            case `walk-${layer}`:
                gardenMap.cornersShape(layer, 'walk');
                break;
            case `create-walk-${layer}-corner`:
                gardenMap.createCorner();
                break;
            case `complete-walk-${layer}`:
                gardenMap.completeShape();
                break;
            case `change-${layer}`:
                gardenMap.setEditMode(layer, 'change');
                break;
            case `delete-${layer}-corner`:
                gardenMap.deleteCorner(layer);
                break;
            case `describe-${layer}`:
                gardenMap.setEditMode(layer, 'describe');
                break;
            case `delete-${layer}`:
                gardenMap.setEditMode(layer, 'delete');
                break;
            case `confirm-delete-${layer}`:
                gardenMap.deleteArea();
                break;
            case `confirm-delete-all-${layer}`:
                gardenMap.deleteAllAreas(layer);
                gardenMap.showLayerMetadataWizard(layer, false);
                break;
            default:
                return false;
        }
        return true;
    }

    // we could handle button click by setting a store value which is reacted to by the map component
    // however I am slightly concerned about race conditions

    const buttonFunction = event.detail.buttonFunction;
    const buttonOn = !event.detail.buttonState;

    logEvent('top_menu_button_clicked', JSON.stringify({buttonFunction: buttonFunction, buttonOn: buttonOn}));

    if (buttonFunction.startsWith(patchFunctionPrefix) ) {
        // for the patch description button functions defined in PatchTypeData
        // do not reset modes or highlight
        gardenMap.setPatchType(buttonFunction.replace(patchFunctionPrefix, ''));
    }
    else {

        const keepModeFunctions = [
            ...['boundary', 'patch', ...gpapLayers.map(layer => layer.id)].flatMap(type => [
                `delete-direct-${type}-corner`,
                `complete-direct-${type}`,
                `create-cross-${type}-corner`,
                `delete-cross-${type}-corner`,
                `complete-cross-${type}`,
                `create-walk-${type}-corner`,
                `delete-walk-${type}-corner`,
                `complete-walk-${type}`,
                `delete-${type}-corner`
            ])
        ];

        // dont clear the modes if we are in the middle of a shape (boundary patch or gpap)
        if (!keepModeFunctions.includes(buttonFunction)) {
            gardenMap.clearModes();
        }

        const keepHighlightFunctions = [
            'delete-boundary-corner',
            'delete-patch-corner',
            'confirm-delete-patch',
            ...gpapLayers.flatMap(layer => [
                `delete-${layer.id}-corner`,
                `confirm-delete-${layer.id}`
            ])
        ];

        if (!keepHighlightFunctions.includes(buttonFunction)) {
            gardenMap.clearHighlight();
        }

        // show the relevant gpap layer
        // this is based on the string so be careful when naming gpap layers and buttons!
        // note that the sparrow model button functinos also needs to display sparrow gpaps (see below)
        gardenMap.hideGpaps();
        for (const gpapLayer of gpapLayers) {
            if (buttonFunction.includes(gpapLayer.id)) {
                gardenMap.showGpap(gpapLayer.id);
                break;
            }
        }

        if(!buttonOn) { //TODO do we need this?
        
            // functionality if a button is clicked off

        } else {
            // turning buttons on

            let handled = false;
            for (const gpapLayer of gpapLayers) {
                if (handleLayerCases(gpapLayer.id, buttonFunction)) {
                    handled = true;
                    break;
                }
            }

            if(!handled) {
                switch(buttonFunction) {
                    case 'jump-to-your-location':
                        gardenMap.jumpToDeviceLocation();
                        break;
                    case 'jump-to-postcode':
                        gardenMap.jumpToPostcode();
                        break;
                    case 'boundary':
                        gardenMap.zoomToBoundary();
                        break;                       
                    case 'trace-boundary':
                        gardenMap.traceShape('boundary');
                        break;
                    case 'direct-boundary':
                        gardenMap.cornersShape('boundary', 'direct');
                        break;
                    case 'delete-direct-boundary-corner':                
                        gardenMap.deleteLastCorner();
                        break;                    
                    case 'complete-direct-boundary':
                        gardenMap.completeShape();
                        break;
                    case 'cross-boundary':
                        gardenMap.cornersShape('boundary', 'cross');
                        break;
                    case 'create-cross-boundary-corner':
                        gardenMap.createCorner();
                        break;
                    case 'delete-cross-boundary-corner':                
                        gardenMap.deleteLastCorner();
                        break;                    
                    case 'complete-cross-boundary':
                        gardenMap.completeShape();
                        break;
                    case 'walk-boundary':
                        gardenMap.cornersShape('boundary', 'walk');
                        break;
                    case 'create-walk-boundary-corner':
                        gardenMap.createCorner();
                        break;
                    case 'complete-walk-boundary':
                        gardenMap.completeShape();
                        break;
                    case 'edit-boundary':
                        gardenMap.editBoundary();
                        break;  
                    case 'confirm-delete-boundary':
                        gardenMap.deleteBoundary();
                        break;
                    case 'delete-boundary-corner':
                        gardenMap.deleteCorner('boundary');
                        break;                    
                    case 'patches':
                        gardenMap.initialiseMapForPatches();
                        break;
                    case 'trace-patch':
                        gardenMap.traceShape('patch');
                        break;
                    case 'direct-patch':
                        gardenMap.cornersShape('patch', 'direct');
                        break;
                    case 'delete-direct-patch-corner':
                        gardenMap.deleteLastCorner();
                        break;
                    case 'complete-direct-patch':
                        gardenMap.completeShape();
                        break;                    
                    case 'cross-patch':
                        gardenMap.cornersShape('patch', 'cross');
                        break;
                    case 'create-cross-patch-corner':
                        gardenMap.createCorner();
                        break;
                    case 'delete-cross-patch-corner':
                        gardenMap.deleteLastCorner();
                        break;
                    case 'complete-cross-patch':
                        gardenMap.completeShape();
                        break;
                    case 'walk-patch':
                        gardenMap.cornersShape('patch', 'walk');
                        break;
                    case 'create-walk-patch-corner':
                        gardenMap.createCorner();
                        break;
                    case 'complete-walk-patch':
                        gardenMap.completeShape();
                        break;
                    case 'change-patch':
                        gardenMap.setEditMode('patch', 'change');
                        break;
                    case 'delete-patch-corner':
                        gardenMap.deleteCorner('patch');
                        break;                    
                    case 'describe-patch':
                        gardenMap.setEditMode('patch', 'describe');
                        break;
                    case 'delete-patch':
                        gardenMap.setEditMode('patch', 'delete');
                        break;
                    case 'confirm-delete-patch':
                        gardenMap.deleteArea();
                        break;
                    case 'help-patch-instructions':
                        gardenMap.patchHelpViewed();
                        break;
                    case 'help-patch-tutorial':
                        gardenMap.showTutorial(); 
                        break;
                    case 'tidy-fill-map':
                        gardenMap.tidyFillMap();
                        break;
                    case 'tidy-grow-patch':
                        gardenMap.setEditMode('patch', 'grow');
                        break;
                    case 'other-features':
                        gardenMap.showLayerMetadataWizard('other-features', false);
                        break;
                    case 'life-saved':
                        gardenMap.runModels();
                        break;
                    case 'sparrow-life-saved':
                    case 'sparrow-score-details':
                        gardenMap.showGpap('sparrows');
                        gardenMap.displayModelResults('sparrow-suitability');
                        break;
                    case 'human-life-saved':                    
                    case 'human-score-details':
                        gardenMap.displayModelResults('human-life-saved');
                        break;
                    case 'plan-garden':
                        gardenMap.initialisePlanning();
                        break;
                    case 'start-planning':
                        gardenMap.startPlanning(false);
                        break;                    
                    case 'stop-planning':
                        gardenMap.stopPlanning();
                        break;        
                    case 'confirm-reset-plan':
                        gardenMap.resetPlan();
                        break;      

                    default:
                        console.log('topMenuButtonClick: no handler for buttonFunction: ' + buttonFunction);
                }
            }
        }
    }
}

const handleIntroFinished = () => {

    setSetting('viewed-intro', new Date().toUTCString());
    viewedIntro = true;
}

const initialise = async () => {

    runVersionUpdates();

    // if no privacy setting, set one
    let privacySetting = await getSetting('privacy');
    if (!privacySetting) {
        privacySetting = 'scientists';
        await setSetting('privacy', privacySetting);
    }

    // if no realness setting, set one
    let realnessSetting = await getSetting('realness');
    if (!realnessSetting) {
        realnessSetting = 'real';
        await setSetting('realness', realnessSetting);
    }

    // if no guid, create one
    let gardenGuid = await getSetting('garden-guid');
    if(!gardenGuid) {
        gardenGuid = uuidv4();
        await setSetting('garden-guid', gardenGuid);
        console.log('gardenGuid: ' + gardenGuid);
        await setSetting('map-data', JSON.stringify({}));

        const deviceData = parseUserAgent(); 
        await setSetting('device-data', deviceData);

        await storeGardenData(); 
        await logEvent('garden_initialised'); // do not attempt to log before storeGardenData
    }

    //TODO get current-plaform and store if it has changed

    await logReferrer(); // could go inside the if block above but easier to debug here

    // if not viewed intro, show intro   
    viewedIntro = await getSetting('viewed-intro');

    await logEvent('app_map_opened');

    initialised = true;
};

onMount(async () => {
    await initialise();
});

onDestroy(() => {

});

</script>

{#if initialised}

    {#if !viewedIntro}

    <Intro on:introFinished="{handleIntroFinished}" />  

    {:else}

    <div class="flex flex-col" style="height:100vh;height:100dvh;">
        <div class="flex flex-grow flex-col lg:flex-row ">
            <div class="bg-white w-full lg:w-[400px] max-h-[30%] 2xs:max-h-[20%] lg:h-full lg:max-h-full flex flex-col order-1 lg:order-2 z-10" >
                <TopMenu bind:this={topMenu} on:buttonClick={topMenuButtonClick} />
                <!-- BottomMenu only on desktop, at bottom of right column -->
                <div class="hidden lg:block">
                    <BottomMenu />
                </div>
            </div>
            <div class="flex-grow lg:h-full order-2 lg:order-1">
                <GardenMap bind:this={gardenMap} />
            </div>
        </div>
        <!-- BottomMenu only on mobile, at bottom of page -->
        <div class="block lg:hidden">
            <BottomMenu />
        </div> 
    </div>

    {/if}

{/if}