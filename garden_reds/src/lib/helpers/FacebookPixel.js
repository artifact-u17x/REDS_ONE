import { PUBLIC_FACEBOOK_PIXEL_ID } from '$env/static/public'; 
import { set } from 'ol/transform';
import { getSetting, setSetting } from './GardenDatabase';

// Check if the environment variable is set
export const pixelId = PUBLIC_FACEBOOK_PIXEL_ID;
export const pixelEnabled = PUBLIC_FACEBOOK_PIXEL_ID && PUBLIC_FACEBOOK_PIXEL_ID.trim() !== '';

export const trackEvent = async (event, params) => {
    const eventAlreadyFired = await getEventAlreadyFired(event);
    if (pixelEnabled && !eventAlreadyFired) {
        fbq('trackCustom', event, params);
        await setEventFired(event);
        console.log("Sent FB tracking event ", event, params);
    }
}

const getEventAlreadyFired = async (event) => {

    let eventFired = true;
    const eventsFired = await getSetting('facebook-events-fired');
    if (!eventsFired || !eventsFired.includes(event)) {
        eventFired = false;
    }
    return eventFired;
}

const setEventFired = async (event) => {
    let eventsFired = await getSetting('facebook-events-fired');
    if (!eventsFired) {
        eventsFired = [];
    }
    if (!eventsFired.includes(event)) {
        eventsFired.push(event);
    }
    await setSetting('facebook-events-fired', eventsFired);
}
