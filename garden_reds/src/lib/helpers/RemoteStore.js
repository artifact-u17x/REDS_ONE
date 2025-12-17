import { PUBLIC_API_URL } from '$env/static/public';
import { gardenDb, getSetting, setSetting } from '$lib/helpers/GardenDatabase';

let mapDataAbortController = null;
let submitEmailAddressController = null;
let confirmEmailAddressController = null;

const getAbortSignal = (abortController) => {

    // abort any previous running saves and create a new controller so that we only keep the latest
    // TODO could build a timeout into this as well
    if (abortController) {
        abortController.abort('AbortedSignal');
    }
    abortController = new AbortController();
    return abortController.signal;
}

export async function storeGardenData(lowPriority = false) {

    let abortController = mapDataAbortController;
    if (abortController && lowPriority) { //dont override a real time save with the clean up
        return;
    }

    const signal = getAbortSignal(abortController);

    let gardenGuid = await getSetting('garden-guid');
    let mapData = await getSetting('map-data');
    let layerMetadata = await getSetting('layer-metadata');
    let deviceData = await getSetting('device-data');
    let privacy = await getSetting('privacy');
    let realness = await getSetting('realness');
    let skin = await getSetting('skin');
    let bottomMenuButtonsClicked = await getSetting('bottom-menu-animated-buttons-clicked');
    let edition = await getSetting('edition');
    let progressMarkers = await getSetting('progress-markers');
    let tasksCompleted = await getSetting('tasks-completed');
    await setSetting('current-map-stored', false);

    const body = JSON.stringify({
        gardenGuid: gardenGuid,
        mapData: mapData,
        layerMetadata: layerMetadata,
        deviceData: deviceData,
        privacy: privacy,
        realness: realness,
        skin: skin,
        bottomMenuButtonsClicked: bottomMenuButtonsClicked,
        edition: edition,
        progressMarkers: progressMarkers,
        tasksCompleted: tasksCompleted,
    });

    await fetch(`${PUBLIC_API_URL}/${gardenGuid}`, {
        signal,
        method: 'PUT',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json',
        },
        body: body,
    }).then(async response => {
        if (!response.ok) {
            throw new Error(`HTTP error, status = ${response.status}`);
        }
        await setSetting('current-map-stored', true);
    }).catch(err => {

        if (err !== 'AbortedSignal') {
            console.warn('Error saving garden data to the server. ', err);
        }
    }).finally(() => {
        abortController = null;
    });
}

export async function logEvent(event, details = '') {

    let gardenGuid = await getSetting('garden-guid');

    const body = JSON.stringify({
        gardenGuid: gardenGuid,
        event: event,
        details: details,
        loggedAt: new Date().toISOString(),
    });

    //** TODO - add a retry mechanism
    const logId = await gardenDb.logs.add({
        gardenGuid: gardenGuid,
        event: event,
        details: details,
        loggedAt: new Date().toISOString(),
    });

    await fetch(`${PUBLIC_API_URL}/log`, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json',
        },
        body: body,
    }).then(async response => {
        if (!response.ok) {
            throw new Error(`HTTP error, status = ${response.status}`);
        }
        await gardenDb.logs.delete(logId); //successfully logged, remove from local db
    }).catch(err => {

        if (err !== 'AbortedSignal') {
            console.warn('Error logging to the server. ', err);
        }
    });
}

export async function logReferrer() {

    const referrerLogged = await getSetting('referrer-logged'); //actually not needed as this will only happen on garden_guid creation
    if(!referrerLogged) {

        const gardenGuid = await getSetting('garden-guid');
        const urlParams = new URLSearchParams(window.location.search);
        const source = urlParams.get('utm_source');

        const body = JSON.stringify({
            gardenGuid: gardenGuid,
            referrerQuerystring: window.location.search,
            source: source,
        });

        await fetch(`${PUBLIC_API_URL}/log-referrer`, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
            },
            body: body,
        }).then(async response => {
            if (!response.ok) {
                throw new Error(`HTTP error, status = ${response.status}`);
            }
            await setSetting('referrer-logged', true);
            console.log('Referrer logged');
        }).catch(err => {

            if (err !== 'AbortedSignal') {
                console.warn('Error logging referrer to the server. ', err);
            }
        });
    }
}

const submitLoadSaveRequest = async (apiFunction, method, body, abortController) => {

    if (abortController) { 
        return;
    }

    const signal = getAbortSignal(abortController);

    try {
        const response = await fetch(`${PUBLIC_API_URL}/${apiFunction}`, {
            signal,
            method: method,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
            },
            body: body,
        });

        if (!response.ok) {
            const errorDetails = await response.json();
            if (response.status === 422) { //validation errors
                return { success: false, error: errorDetails.error };

            } else {
                throw new Error(errorDetails.message);
            }
        }

        const result = await response.json(); // Assuming the server responds with JSON
        return { success: true, data: result }; // Return the result from the server
    } 
    catch (err) {
        if (err.name !== 'AbortError') {
            console.warn('Error running ' + apiFunction + '. ', err);
        }
        throw err; // Rethrow the error to be handled by the caller
    } finally {
        abortController = null;
    }

}

export async function submitEmailAddress(emailAddress, isSave) {

    let gardenGuid = await getSetting('garden-guid');

    const body = JSON.stringify({
        gardenGuid: gardenGuid,
        emailAddress: emailAddress.trim(),
        isSave: isSave, 
    });

    return await submitLoadSaveRequest('submit-email', 'POST', body, submitEmailAddressController);
}

export async function confirmEmailAddress(token, isSave) {

    const body = JSON.stringify({
        token: token,
        isSave: isSave, 
    });

    return await submitLoadSaveRequest('confirm-email', 'POST', body, confirmEmailAddressController);
}
