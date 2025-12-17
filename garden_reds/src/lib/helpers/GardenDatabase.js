import Dexie from 'dexie';

export const gardenDb = new Dexie('GardenREDS');

// create the schema
gardenDb.version(1).stores({
    // maps: '++id, name', // locality, data, created_at, updated_at 2024-08-21 Not used
    // versions: '++version', // data, created_at 2024-08-21 Not used
    logs: '++id, gardenGuid, event, details',
    settings: 'key',
    models: '++id, model, started_at, completed_at, result_value, result_map, job_id, status'
});

export const getSetting = async (key) => {

    const setting = await gardenDb.settings.get(key);
    return setting ? setting.value : null;
}

export const setSetting = async (key, value) => {

    await gardenDb.settings.put({ key, value });
}

export const removeSetting = async (key) => {
    await gardenDb.settings.delete(key);
}