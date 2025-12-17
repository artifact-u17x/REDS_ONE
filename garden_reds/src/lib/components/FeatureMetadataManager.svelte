<script>
    import { createEventDispatcher, onMount } from 'svelte';
    import { storeGardenData, logEvent } from '$lib/helpers/RemoteStore';
    import { trackEvent as trackFacebookEvent } from '$lib/helpers/FacebookPixel';

    import MetadataManager from './MetadataManager.svelte';
    import featureMetadata from '$lib/../../../shared/FeatureMetadata.json';

    const dispatch = createEventDispatcher();

    let feature; 
    let layer;
    let questions = [];
    let userAnswers = []; 
    let previousAnswers = [];
    let open = false;

    async function handleMetadataWizardComplete() {

        open = false;
        feature.set('metadata', structuredClone(userAnswers)); // without a structure clone there are terrible shared reference side effects - previous features that come through here are also updated!
        await logEvent('feature_metadata_recorded', JSON.stringify({ feature: feature.getId(), answers: userAnswers }));
        await trackFacebookEvent(layer + 'FeatureMetaDataRecorded', null);
        dispatch('metadataWizardComplete');
    }

    async function initialiseForFeature() {

        layer = feature.get('layer');

        const featureData = featureMetadata.find(l => l.layer === layer);
        if(featureData) {
            questions = featureData.questions;
            previousAnswers = feature.get('metadata') || [];
            await logEvent('feature_metadata_recording_initialised', JSON.stringify({ layer: layer }));
        }
    }

    export function showMetadataWizard(describingFeature) {
        userAnswers = [];
        feature = describingFeature;
        initialiseForFeature();
        open = true;
    }

</script>

{#if open}
    <MetadataManager {questions} {previousAnswers} bind:userAnswers={userAnswers} on:metadataWizardComplete={handleMetadataWizardComplete}/>
{/if}
