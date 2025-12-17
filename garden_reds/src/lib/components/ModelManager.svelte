<script>

    /**
     * ModelManager.svelte
     *
     * Manages the running of models and the checking of results
     * 
     * Models are started by calling runModels, with entries placed in the gardenDb.models table
     * If it is not already running, the model process timer is started by calling checkStartedModels
     * This timer checks the status of started (pending or processing) models every second.
     * 
     * Note that models can be started at different times, if need be
     * 
     */

     import pako from 'pako';

    import { PUBLIC_API_URL } from '$env/static/public';
    import { onMount } from 'svelte';
    import { gardenDb, getSetting } from '$lib/helpers/GardenDatabase';
    import { eventBus } from '$lib/helpers/EventBus';
    import { logEvent } from '$lib/helpers/RemoteStore';

    let modelProcessInterval;
    let modelStartedAt = []; //modelStartedAt is for the flashing buttons on the top menu, and so we dont have to await

    /* TODO
     * need to establish what status and API return values keep the timer and/or allow 
     * restarts of the model process
     */

    function decodeBase64(base64String) {

        const binaryString = atob(base64String);  // Decodes base64 to a binary string
        const charArray = new Uint8Array(binaryString.length);

        // Convert binary string to a Uint8Array
        for (let i = 0; i < binaryString.length; i++) {
            charArray[i] = binaryString.charCodeAt(i);
        }
        return charArray;
    }

    function decompressMapData(mapDataJSON) {
     
        let mapData = {};
        if(mapDataJSON) {
            const compressedMapData = decodeBase64(mapDataJSON);
            const decompressedMapData = pako.ungzip(compressedMapData, { to: 'string' });
            mapData = JSON.parse(decompressedMapData); //for consistency with the garden map, store as an object not a string 
        }
        return mapData;
    }
     
    async function checkModelResults(jobId) {

        try {
            const response = await fetch(`${PUBLIC_API_URL}/model-result/${jobId}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                }
            });

            const data = await response.json();

            if (response.ok) {
                if (data.success) {
                    return {
                        success: true,
                        result_value: data.resultValue,
                        result_map: data.resultMap,
                        status: data.status // note that this is the status of the model, not the network response
                    };
                } else {
                    // 20x response but not success (how?)
                    console.error('checkModelResults not successful:', data);
                    return { success: false, status: response.status, message: JSON.stringify(data)};
                }
            } else {
                // anything other than a 20x response
                console.error('checkModelResults network response was not ok:', response);
                return { success: false, status: response.status, message: data.message };
            }

        } catch (error) {
            // an error in this javascript
            console.error('checkModelResults fetch error:', error);
            return { success: false, status: 'unknown', message: 'checkModelResults ' + error.toString() };
        }
    }

    // Start the model process timer 
    function startModelProcessTimer() {

        modelProcessInterval = setInterval(async () => {
            // if no started models, stop the timer
            const startedModels = await gardenDb.models.where('status').anyOf('pending', 'processing').toArray(); //of course we have to get these again, because we are in a timer!
            if (startedModels.length === 0) {
                stopModelProcessTimer();
                return;
            }
            // otherwise check if there are any results
            for (const model of startedModels) {

                const response = await checkModelResults(model.job_id);
                if (!response.success) {

                    // failed to get anything back from the API
                    // dont think we need to do anything, just try again next interval

                } else {

                    if (response.status === 'completed') {

                        const result_map = decompressMapData(response.result_map);
                        await gardenDb.models.update(model.id, {
                            completed_at: new Date().toISOString(),
                            result_value: response.result_value,
                            result_map: result_map,
                            status: 'completed'
                        });

                        eventBus.emit({type: 'modelCompleted', model: model.model, map: result_map }); //updates the array of model result maps

                        logEvent('run_model_end_success', JSON.stringify({ model : model.model, jobId: model.job_id }));

                    } else if (response.status === 'failed') {
                        // only if the backend is reporting failed do we stop trying to get results
                        // if it was just a poor connection, keep trying
                        await gardenDb.models.update(model.id, {
                            completed_at: new Date().toISOString(),
                            result_value: null,
                            result_map: null,
                            status: 'failed'
                        });

                        eventBus.emit({type: 'modelFailed', model: model.model }); 

                        logEvent('run_model_end_failure', JSON.stringify({ model : model.model, jobId: model.job_id }));
                    }
                    else {
                        // still pending or processing        
                    }
                }
                
            }
        }, 1000);
    }

    // Stop the model process timer
    function stopModelProcessTimer() {
        clearInterval(modelProcessInterval);
        modelProcessInterval = null;
    }

    async function startModel(redsModel, gardenGuid) {
        try {
            const response = await fetch(`${PUBLIC_API_URL}/run-model`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    redsModel,
                    gardenGuid
                })
            });

            const data = await response.json();

            if (response.ok) {

                if (data.success) {
                    return {
                        success: true,
                        jobId: data['jobId']
                    };
                } else {
                    // 20x response but not success (how?)
                    console.error('startModel not successful:', data);
                    return { success: false, status: response.status, message: JSON.stringify(data)};
                }
            } else {
                // anything other than a 20x response
                console.error('startModel network response was not ok:', data);
                return { success: false, status: response.status, message: data.message };
            }

        } catch (error) {
            // an error in this javascript
            console.error('startModel fetch error:', error);
            return { success: false, status: 'unknown', message: 'startModel ' + error.toString() };
        }
    }

    // Run models
    export async function runModels(models, mapUpdatedAt) {
        const gardenGuid = await getSetting('garden-guid');
        
        for (const model of models) {
            const modelRecord = await gardenDb.models.where('model').equals(model).first();
            // console.log(new Date(mapUpdatedAt), new Date(modelRecord.started_at));
            // dont re-run the model if it has already been run and the map has not been updated since
            if (!modelRecord || modelRecord.status === 'failed' || new Date(mapUpdatedAt) > new Date(modelRecord.started_at)) {
                //console.log('Running model:', model);
                logEvent('run_model_started', JSON.stringify({ model : model }));

                // clear the map of the model
                // do this before the db update as otherwise its not showing in time
                eventBus.emit({type : 'modelStarted', model: model}); 
                
                const response = await startModel(model, gardenGuid); 
                if (!response.success) {

                    eventBus.emit({type: 'modelFailed', model: model }); 

                    logEvent('run_model_start_failure', JSON.stringify({ model : model, status: response.status, message: response.message }));

                } else {

                    await gardenDb.models.where('model').equals(model).delete(); // remove any previous records for this model
                    await gardenDb.models.put({
                        model,
                        started_at: new Date().toISOString(),
                        completed_at: null,
                        result_value: null,
                        result_map: null,
                        job_id: response.jobId,
                        status: 'pending'
                    });

                    modelStartedAt[model] = new Date().toISOString(); //for the flashing buttons on the top menu

                    logEvent('run_model_start_success', JSON.stringify({ model : model, jobId: response.jobId }));
                }
            }
        }

        await checkStartedModels(); //get that interval time ticking
    }

    // Check started models and start the timer if needed
    async function checkStartedModels() {
        
        const allModels = await gardenDb.models.toArray();
        allModels.forEach(model => {
            modelStartedAt[model.model] = model.started_at; //for the flashing buttons on the top menu
        });

        const startedModels = await gardenDb.models.where('status').anyOf('pending', 'processing').toArray();
        if (!modelProcessInterval && startedModels.length > 0) {
            startModelProcessTimer();
        }
    }

    // Check completed models on application load and set the top menu state in gardenMap via the eventBus
    /* moved to garden where it is needed to update the menu on page load and plan switch
    async function checkCompletedModels() {

        const completedModels = await gardenDb.models.where('status').equals('completed').toArray();
        for (const model of completedModels) {
            // update the model data
            eventBus.emit({type: 'updateModelMap', model: model.model, map: model.result_map }); 
        }
    }
    */

    //for the flashing buttons on the top menu
    export function checkModelOutdated(model, mapUpdatedAt) {

        let modelsOutdated = true;
        if(modelStartedAt[model]) {
            modelsOutdated = (new Date(mapUpdatedAt) > new Date(modelStartedAt[model]));
        }
        return modelsOutdated;
    }

    onMount(async () => {
        await checkStartedModels();
        // await checkCompletedModels();
    });
    
</script>


