import { storeGardenData, logEvent } from '$lib/helpers/RemoteStore';
import { getSetting, setSetting } from '$lib/helpers/GardenDatabase';

export const getSkin = async () => {
    
     let skin = await getSetting('skin');
     if (!skin) {
         const urlParams = new URLSearchParams(window.location.search);
         const skinParam = urlParams.get('s');
         if (skinParam === 's') {
            skin = 'science';
         } 
         else if (skinParam === 'n') {
            skin = 'no-science';
         } 
         else {
            skin = 'science'; // 2025-06-19 I dont think this makes any longer Math.random() < 0.5 ? 'science' : 'no-science';
         }
         await setSetting('skin', skin);
         await storeGardenData(); 
         await logEvent('skin_set', JSON.stringify({skin: skin}));
     }

     return skin;
}
