import { getSetting, setSetting } from '$lib/helpers/GardenDatabase';
import { onMount } from 'svelte';

// 2025-03-26 I dont think we need to use a Svelte store for this

let progressMarkers = [];

export const addProgressMarker = async (marker) => {

    let newProgress = false;

    if(!progressMarkers.includes(marker)) {
        progressMarkers.push(marker);
        await setSetting('progress-markers', progressMarkers);
        newProgress = true;
    }

    console.log ('Progress markers:' +  marker, newProgress);

    return newProgress;
}

export const checkProgressMarker = async (marker) => {

    if (!progressMarkers) {
        return false;
    }
    return progressMarkers.includes(marker);
}

export const initialiseProgressMarkers = async () => {
    progressMarkers = await getSetting('progress-markers') || []; // Moved from addProgressMarker. Only want to be doing this expensive db check once and not every time we add a marker
};

