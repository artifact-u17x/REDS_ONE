<script>
    import { createEventDispatcher, onMount } from 'svelte';
    import { gardenDb, getSetting, setSetting } from '$lib/helpers/GardenDatabase';
    import { storeGardenData, logEvent } from '$lib/helpers/RemoteStore';
    import { topMenuState, topMenuAnimatedButtons, topMenuDynamicData } from '$lib/helpers/MenuGlobals';
    import { trackEvent as trackFacebookEvent } from '$lib/helpers/FacebookPixel';

    import MetadataManager from './MetadataManager.svelte';

    import layerMetadata from '$lib/../../../shared/LayerMetadata.json';
    import gpapLayers from '$lib/../../../shared/GpapLayers.json';

    const dispatch = createEventDispatcher();

    let layer; 
    let metadataVersion = 'na'; // non-plannable GPAP layers have no version
    let questions = [];
    let fullUserAnswers = [];
    let userAnswers = [];
    let previousAnswers = [];
    let open = false;

    function getMetadataVersionFromGpapLayer(shapeLayer, gardenVersion) {

        const gpapLayer = gpapLayers.find(layer => layer.id === shapeLayer);
        return gpapLayer && gpapLayer.plannable ? gardenVersion : 'na';
    }

    async function handleMetadataWizardComplete() {

        const newLayerData = {
            layer: layer,
            version: metadataVersion,
            answers: structuredClone(userAnswers)
        };

        const layerIndex = fullUserAnswers.findIndex(item => item.layer === layer && item.version === metadataVersion);
        if (layerIndex !== -1) {
            fullUserAnswers[layerIndex] = newLayerData; //replace the answers
        } else {
            fullUserAnswers.push(newLayerData); 
        }

        open = false;
        await setSetting(`layer-metadata`, fullUserAnswers);
        await logEvent('layer_metadata_recorded', JSON.stringify(newLayerData));

        await trackFacebookEvent(layer + 'LayerMetaDataRecorded', null);
        
        dispatch('metadataWizardComplete');
    }

    function initialiseForLayer() {
        const layerData = layerMetadata.find(l => l.layer === layer);
        if(layerData) {
            questions = layerData.questions;
        }
    }

    export async function showMetadataWizard(questionLayer, gardenVersion, dontOpenIfDataExists = false) {

        layer = questionLayer;
        metadataVersion = getMetadataVersionFromGpapLayer(layer, gardenVersion);

        const layerAnswers = fullUserAnswers?.find(item => item.layer === layer && item.version === metadataVersion);
        previousAnswers = layerAnswers ? layerAnswers.answers : []; // we are not setting component level previousAnswers as we dont want to see them
        userAnswers = [];
        if (!dontOpenIfDataExists || previousAnswers.length === 0) {

            initialiseForLayer();
            open = true;
        }
    }

    export async function clearMetadata() {

        fullUserAnswers = [];
        await setSetting(`layer-metadata`, null);
        await logEvent('layer_metadata_cleared');
    }

    export function layerMetadataExists(layer, gardenVersion = 'na') {
        metadataVersion = getMetadataVersionFromGpapLayer(layer, gardenVersion);
        return fullUserAnswers.some(item => item.layer === layer && item.version === metadataVersion);
    }

    export function layerMetadataAnswer(layer, question, gardenVersion = 'na') {
        metadataVersion = getMetadataVersionFromGpapLayer(layer, gardenVersion);
        const layerMetadata = fullUserAnswers.find(item => item.layer === layer && item.version === metadataVersion);
        return layerMetadata?.answers.find(item => item.id === question)?.selected_option.id || '';
    }

    export function updateTopMenuForMetadata(gardenVersion) {
        
        /// set the top menus based on the answers given so far, in each layer
        /// this is called when the menus need refreshing from scratch e.g. on page load

        // remove any metadata for layers that are not plannable in the current garden version
        const filteredUserAnswers = fullUserAnswers.filter(item => item.version === gardenVersion || item.version === 'na');

        filteredUserAnswers.forEach(layer => {
            layer.answers.forEach(question => {
                const selectedOption = question.selected_option;
                if (selectedOption && selectedOption.menuStateChange) {
                    topMenuState.set(selectedOption.menuStateChange);
                }
            });
        });
    }

    export async function createPlan() {

        // begin by removing any metadata for layers that are plan versions
        fullUserAnswers = fullUserAnswers.filter(item => item.version !== 'plan');

        // now add copies of existing with the version set to plan
        const existingAnswers = fullUserAnswers.filter(item => item.version === 'existing');
        const newAnswers = existingAnswers.map(answer => {
            return { ...answer, version: 'plan' };
        });
        fullUserAnswers.push(...newAnswers);

        await setSetting(`layer-metadata`, fullUserAnswers);
    }

    onMount(async () => {
        
        fullUserAnswers = await getSetting(`layer-metadata`) || [];
    });

</script>

{#if open}
    <MetadataManager {questions} {previousAnswers} bind:userAnswers={userAnswers} on:metadataWizardComplete={handleMetadataWizardComplete}/>
{/if}
