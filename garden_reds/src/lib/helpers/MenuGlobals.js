import { writable } from 'svelte/store';

// reactive store to automatically update the menu from other areas on the application
export const topMenuState = writable(''); 

// reactive store for animated buttons
export const topMenuAnimatedButtons = writable([]);

// an array of data that will be used to populate text in the top menu
export const topMenuDynamicData = [];

// for flashing the bottom buttons
export const bottomMenuAnimatedButtons = writable([]);

// to make sure the bottom menu buttons never flash again after clicking
// this must be saved to the server and loaded with email retrieval
export const bottomMenuAnimatedButtonsClicked = writable([]);

