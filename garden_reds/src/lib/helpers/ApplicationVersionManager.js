import { gardenDb, getSetting, setSetting } from '$lib/helpers/GardenDatabase';

async function getCurrentVersion() {
    const version = await getSetting('application-version'); 
    return version || '0.0';
}

async function setCurrentVersion(version) {
    await setSetting('application-version', version); // Replace with actual DB call
}

function compareVersions(v1, v2) {
    const v1Parts = v1.split('.').map(Number);
    const v2Parts = v2.split('.').map(Number);

    for (let i = 0; i < Math.max(v1Parts.length, v2Parts.length); i++) {
        const v1Part = v1Parts[i] || 0;
        const v2Part = v2Parts[i] || 0;

        if (v1Part > v2Part) return 1;
        if (v1Part < v2Part) return -1;
    }

    return 0;
}


export async function runVersionUpdates() {

    // 2025-03-21 To update data for a new version
    // just add the version number and the update function to the versionFunctions object
    // The version number will be stored and the function will run

    const currentVersion = await getCurrentVersion();
    const versionFunctions = {
        '0.1': async () => {  // 2024-09-26
            
            // for each feature that isnt sparrows, add the garden-version property and append 'existing-' to the id
            const mapData = await getSetting('map-data');
            if (mapData && mapData.features) {
                mapData.features = mapData.features.map(feature => {
                    if (feature.id !== 'sparrows') {
                        if(!feature.id.startsWith('existing-')) {
                            feature.id = 'existing-' + feature.id;
                        }
                        if (!feature.properties['garden-version']) {
                            feature.properties = {
                                ...feature.properties,
                                'garden-version': 'existing'
                            };
                        }
                    }
                    return feature;
                });
                await setSetting('map-data', mapData);
            }
        },
        /*
        '1.0': async () => { 
            /* Update logic for version 1.0 * / 
            await setSetting('xxx', 1.0);  
        },
        */
        '1.1': async () => { 
            // Add version property to each layer metadata item
            const layerMetadata = await getSetting('layer-metadata');
            if (layerMetadata && Array.isArray(layerMetadata)) {
                layerMetadata.forEach(layer => {
                    if (!layer.version) {
                        layer.version = 'na';
                    }
                });
                await setSetting('layer-metadata', layerMetadata);
            }
        },
        /*
        '2.0': async () => { 
            /* Update logic for version 2.0 * / 
        },*/
    };

    const versions = Object.keys(versionFunctions).sort(compareVersions);

    for (const version of versions) {
        if (compareVersions(version, currentVersion) > 0) {
            await versionFunctions[version]();
            await setCurrentVersion(version);
        }
    }
}

