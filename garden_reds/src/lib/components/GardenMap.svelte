<script>

import { onMount, onDestroy } from 'svelte';
import { get } from 'svelte/store';

import {PUBLIC_GOOGLE_MAPS_API_KEY, PUBLIC_GOOGLE_GEOCODE_API_KEY } from '$env/static/public'; 
import * as TopMenuData from '$lib/helpers/TopMenuData';
import { topMenuState, topMenuAnimatedButtons, topMenuDynamicData, bottomMenuAnimatedButtons, bottomMenuAnimatedButtonsClicked } from '$lib/helpers/MenuGlobals';
import { boundaryColour, unknownFeatureColour, getPatchColour, getPatchText } from '$lib/../../../shared/PatchTypeData';
import gpapLayers from '$lib/../../../shared/GpapLayers.json';
import * as MapperFunctions from '$lib/../../../shared/MapperFunctions';
import * as TopologyFunctions from '$lib/helpers/TopologyFunctions' //N. B. put any calls to topolgy functions inside a try-catch block as they are mildly flaky (floating point errors probably)
import { storeGardenData, logEvent } from '$lib/helpers/RemoteStore';
import { gardenDb, getSetting, setSetting } from '$lib/helpers/GardenDatabase';
import { eventBus } from '$lib/helpers/EventBus';
import { trackEvent as trackFacebookEvent } from '$lib/helpers/FacebookPixel';
import { initialiseProgressMarkers, addProgressMarker } from '$lib/helpers/ProgressMarkerManager';
import { getTimeStringFromMinutes } from '$lib/helpers/TimeFunctions';
import { GoogleLogoAndAttribution } from '$lib/helpers/GoogleLogoAndAttribution.js';

import "ol/ol.css"
import {Map, View, Feature} from 'ol';
import {Point, Polygon, MultiPoint, MultiPolygon} from 'ol/geom';
import {Style, Fill, Stroke, Circle, RegularShape, Text, Icon } from 'ol/style';
import {Control, defaults as defaultControls} from 'ol/control.js';
import * as olExtent from 'ol/extent';
import * as olProj from 'ol/proj';
import {Tile as TileLayer, Vector as VectorLayer} from 'ol/layer';
import {Google, Vector as VectorSource, Cluster as ClusterSource} from 'ol/source';
import {Draw, Modify, Snap, Select, DragPan, defaults} from 'ol/interaction';
import {never, platformModifierKeyOnly} from 'ol/events/condition';
import {GeoJSON} from 'ol/format';
import Geolocation from 'ol/Geolocation.js';
import MapMessage from './MapMessage.svelte';
import ButtonCornerCross from './ButtonCornerCross.svelte';
import GpsSummary from './GpsSummary.svelte';
import ModelManager from './ModelManager.svelte';
import ModelMapPopup from './ModelMapPopup.svelte'; 
import LayerMetadataManager from './LayerMetadataManager.svelte';
import FeatureMetadataManager from './FeatureMetadataManager.svelte';
import VideoTutorial from './VideoTutorial.svelte';
import ZoomButtons from '$lib/components/ZoomButtons.svelte';
import TaskPanel from '$lib/components/TaskPanel.svelte';
import { error } from '@sveltejs/kit';

//what was this for? import { get } from 'express/lib/response';

let baseSource = null;
let gardenSource = null;
let resultsStatus = []; // contains the run status for each model (running, failed or complete)
let resultsSources = []; // contains an array of sources for the results
let resultsLayer = null; // this is an OpenLayers layer for displaying model results
let gardenVersion = 'existing'; // gardenVersion distinguishes between existing and plan. It is used in the geojson feature meta data
let updatedAt = []; // the last updated time for each version and the map itself, otherwise stored and retrieved from the geoJSON, used for models and plan existance but MUST NOT BE UPDATED when mapping gpaps
let currentLayer = 'boundary'; //currentLayer is a pseudo layer to distinguish between boundary, patch, gpaps. It is used in the geojson feature meta data
let currentModel = null; // to show (or hide) the correct model results
let cornerMethod = null; //null, direct, cross or walk (all except trace) - allows reuse of much of the corner code. Choosing searchable words rather than click and drag

let mapView = null;
let map = null;
let mapMessage = null;

let highlightedFeature = null; //can select without openlayers select - feature is styled differently but not with select style which highlights the corners
let selectedRing = -1;
let selectedCorner = -1;

let patchOrder = 0; // used to order the features, and to identify them
let zoomLevel = 0;
let zoomLevelForDrawing = 17;
let editing = false;
let editMode = 'none'; //none, change, describe, delete, grow

let drawInteraction = null;
let selectInteraction = null;
let modifyInteraction = null;
let snapInteraction = null;
let dragPanInteraction = null;

let totalDrawCoordinates = 0;
let geolocation = null;
let geoPosition = null; 
let lonLatPosition = null; 
let accuracy = null;
let mouseOverMap = true; // for direct click to work on mobile, this must be always on
let drawSketch = null; //used to hide the sketch when the mouse leaves the map

let modelManager = null; 
let layerMetadataManager = null;
let featureMetadataManager = null;
let videoTutorial = null;
let taskPanel = null;

let modelCoefficients = [];

/* redundant let planFlashButtons = []; */

async function updateTaskPanel() {

    await taskPanel.checkTasks(); 
}

function runProgressMarkerTimer (progressMarker, timeout) {
    setTimeout(() => {
        (async () => {
            const firstTimePatchHelpViewed = await addProgressMarker(progressMarker);
            if (firstTimePatchHelpViewed) {
                await updateTaskPanel();
            }
        })();
    }, timeout); 
}

function getGpapLayerFromShapeLayer(shapeLayer) {

    return gpapLayers.find(layer => layer.id === shapeLayer);
}

function checkMapPanExtent(loading = false) {

    // 2024-09-17 shouldnt need adjusting for the new version system
    // it doesnt matter which boundary or set of patches is used to set the extent
    
    // if there is a boundary, set the extent for the boundary layer only
    // but not every time a feature is added or removed
    const features = gardenSource.getFeatures();
    if (features.length > 0) {
        // limit the scroll area to 1km from the first feature
        // only need to reset the view if loading or if the first shape has just been drawn
        if(loading || features.length === 1) {

            const firstFeature = features[0];
            const extent = firstFeature.getGeometry().getExtent();
            const bufferedExtent = olExtent.buffer(extent, 1000);

            mapView = new View({
                center: mapView.getCenter(),
                zoom: mapView.getZoom(),
                extent: bufferedExtent
            })
            map.setView(mapView);
        }
    } else {

        // if there are no features, dont limit the scroll area
        mapView = new View({
            center: mapView.getCenter(),
            zoom: mapView.getZoom(),
        })
        map.setView(mapView);
    }
}

async function storeVersion() {

    // if we update the map layer when updating sparrows, the models will want to run again
    // and the life saved button will flash. DO NOT DO IT (but also remember this, just in case!)
    // 2025-03-05 Extended this to any map edits that are not model dependent
    // Currently all GPAPs but eventually should change for say bird feeders, if the models become depenedent on them
    // 2025-03-21 Fixed a bug whereby if going from a gpap straight to plan currentLayer didnt change and the updatedAt['plan'] was not set
    if(!getGpapLayerFromShapeLayer(currentLayer)) {
        updatedAt['map'] =  new Date().toISOString();
        updatedAt[gardenVersion]  = new Date().toISOString();
    }

    const geoJson = new GeoJSON().writeFeaturesObject(gardenSource.getFeatures());
    geoJson['updated-at'] = updatedAt;
    // await versionController.addVersion(geoJson);
    await setSetting('map-data', geoJson);
    await storeGardenData();

    await updatePlanPanel(); // coverage will have changed etc
    updateTidyPanel();
    updateLifePanels()
    checkMapPanExtent();

    /* redundant 
    // if we are already flashing buttons for plan, reset them depending on the new coverage
    if(planFlashButtons.length > 0) {
        updatePlanFlashButtons();
    }
    checkTopFlashingButtons();
    */

    await updateTaskPanel();
}

function getMapCoverage(includeUnknown = false) {

    // 2025-03-28 the map coverage function has moved from GardenMap to here so it can be used by both

    return taskPanel.getMapCoverage(gardenSource, gardenVersion, includeUnknown);
}


async function updateDescribePanels() {

    const features = gardenSource.getFeatures();

    // set the edit warning text before displaying the panels
    topMenuDynamicData['editing-existing-when-plan-started-warning'] = '';

    if(gardenVersion !=='plan' && updatedAt['plan']) {
        topMenuDynamicData['editing-existing-when-plan-started-warning'] = TopMenuData.dynamicStrings['editing-existing-when-plan-started-warning'];
    }

    // update according to layer meta data answers
    // ** this is the only place where we update the top menu outside of this component
    // ** check this doesnt cause all kinds of havoc 
    // ** e.g. if in plan mode and there is no boundary rather than to boundary recreation
    // ** it could mean nothing runs below this and the user is pointed to sparrows!
    // ** also noting that sparrow drawing is independent of plan or existing modes
    // ** 2025-03-05 it is more complicated than this  now as there are multiple gpap layers and some of these can be "planned"
    layerMetadataManager.updateTopMenuForMetadata(gardenVersion);

    // gpaps probably do not need to be updated for every version switch, but it doesnt hurt
    gpapLayers.forEach(gpapLayer => {
        const gpapFeatures = features.filter(feature => feature.get('layer') === gpapLayer.id
            && (!gpapLayer.plannable || feature.get('garden-version') === gardenVersion)); // or if a plannable gpap
        if(gpapFeatures.length > 0) { // do the gpaps first as we want to set the buttons but dont want to end up with these open
            topMenuState.set(gpapLayer.id + '-drawn');
        }
    });

    const versionFeatures = features.filter(feature => feature.get('garden-version') === gardenVersion);
    const boundaryFeatures = versionFeatures.filter(feature => feature.get('layer') === 'boundary');
    const patchFeatures = versionFeatures.filter(feature => feature.get('layer') === 'patch');
    const describedPatchFeatures = patchFeatures.filter(feature => feature.get('type') !== 'unknown');

    if(boundaryFeatures.length > 0) {
        topMenuState.set('boundary-drawn');
    }
    if(patchFeatures.length > 0) {
        topMenuState.set('patch-drawn');
    }
    if(describedPatchFeatures.length > 0) {
        topMenuState.set('patch-described-close-describe');
    }
    if(getMapCoverage() >= 999) { // nothing urgent needs to be done, display the menu root
        topMenuState.set('back-to-top');
    }

}

function updateTidyPanel() {

    topMenuDynamicData['tidy_cover_warning'] = '';

    const mapCoverage = getMapCoverage();
    if(mapCoverage < 600) {
        const mapCoveragePercent = mapCoverage / 10;
        topMenuDynamicData['tidy_cover_warning'] = TopMenuData.dynamicStrings['tidy_cover_warning'].replace('{{mapCoveragePercent}}', Math.round(mapCoveragePercent).toString());
    }
    if(mapCoverage > 0) {
        topMenuState.set('tidy-patches-available');
    }
}

function updateLifePanels() {

    topMenuState.set('life-saved-unavailable');
    topMenuState.set('impacts-of-plan-unavailable');

    const mapCoverage = getMapCoverage();
    const mapCoveragePercent = mapCoverage / 10;
    topMenuDynamicData['life_cover_warning'] = '<br>You will only get life scores for the {{mapCoveragePercent}}% of your garden that you have described with patches.'
    if( mapCoveragePercent < 99.9 ) {
      topMenuDynamicData['life_cover_warning'] = TopMenuData.dynamicStrings['life_cover_warning'].replace('{{mapCoveragePercent}}', Math.round(mapCoveragePercent).toString());
    } else {
      topMenuDynamicData['life_cover_warning'] = ""
    }
    const features = gardenSource.getFeatures();
    const patchFeatures = features.filter(feature => feature.get('layer') === 'patch');
    const describedPatchFeatures = patchFeatures.filter(feature => feature.get('type') !== 'unknown');

    const existingFeatures = describedPatchFeatures.filter(feature => feature.get('garden-version') === 'existing');
    const planFeatures = describedPatchFeatures.filter(feature => feature.get('garden-version') === 'plan');

    if(existingFeatures.length > 0) {
        topMenuState.set('life-saved-available');
    }

    if(planFeatures.length > 0) {
        topMenuState.set('impacts-of-plan-available');
    }
}

async function updatePlanPanel() {

    topMenuDynamicData['plan_cover_warning'] = '';

    let menuState = 'plan-garden-no-cover';
    if(gardenVersion !== 'plan') { 

        const planUpdatedAt = updatedAt['plan'];
        if( !planUpdatedAt ) { 
        
            // if the plan has never been started, check coverage

            const mapCoverage = getMapCoverage();
            if(mapCoverage > 0) {
                if(mapCoverage < 999) { //99.9% - rounding errors mean that adding individuals does not make 100%
                    const mapCoveragePercent = mapCoverage / 10;
                    // this was previously dealt with two stateChanges
                    topMenuDynamicData['plan_cover_warning'] = TopMenuData.dynamicStrings['plan_cover_warning'].replace('{{mapCoveragePercent}}', Math.round(mapCoveragePercent).toString());
                }
                menuState = 'plan-garden-some-cover';
            }
            else {
                menuState = 'plan-garden-no-cover';
            }
        } 
        else { 

            // update the plan panel for when a plan exists
            const existingUpdatedAt = updatedAt['existing'];
            if (planUpdatedAt < existingUpdatedAt ) {
                menuState = 'plan-garden-not-planning-existing-edited';
            }
            else { // plan is more recent than existing
                menuState = 'plan-garden-not-planning';
            }

        }
    }
    else { // in plan mode
        menuState = 'plan-garden-active';
    }

    topMenuState.set(menuState);
}

async function updateModelPanels() {

    const completedModels = await gardenDb.models.where('status').equals('completed').toArray();
    for (const model of completedModels) {
        // update the model data
        eventBus.emit({type: 'modelCompleted', model: model.model, map: model.result_map }); 
    }
}

async function initialiseMenuState() {

    // to be called any time the gardenVersion is set
    // on page load or on version switch

    // TODO note: if this is part of an undo/redo event
    // need to restore the menustate to default first

    // IMPORTANT cannot call until gardenSource is initialised

    // resetting the entire menu is probably overkill as we then need to reestablish 
    // the life panels and everything, but it is the safest way to ensure that the menu is in a consistent state
    topMenuState.set('reset');

    await updateDescribePanels();
    updateTidyPanel(); 
    updateLifePanels();
    await updateModelPanels(); //done here rather than in model manager as it is needed for plan switch
    await updatePlanPanel();
    // redundant checkTopFlashingButtons();
}

function getFeatureOrder(features, layer, base) {

    // get the order number of the last feature in the layer so that subsequent features can be added to the end

    let layerFeatureOrder = base;
    const layerFeatureOrders = features
        .filter(feature => feature.get('layer') === layer)
        .map(feature => parseInt(feature.get('order')));
    if (layerFeatureOrders && layerFeatureOrders.length > 0) {
        layerFeatureOrder = Math.max(...layerFeatureOrders);
    }

    return layerFeatureOrder;
}


async function loadGardenMap() {

    gardenSource.clear();

    //const geoJson = await versionController.getDataForCurrentVersion();
    const geoJson = await getSetting('map-data');
    //console.log(geoJson);
    if(geoJson && geoJson.features && geoJson.features.length > 0) { //if a map was deleted, this fixes a disappearing patch bug where feature order was calulated as -Infinity (and subsequently the second patch is given the same id, which is illegal)

        if(geoJson['updated-at']) {
            updatedAt = geoJson['updated-at'];
        }
     
        const features = new GeoJSON().readFeatures(geoJson);
        gardenSource.addFeatures(features);

        //get the last feature order value so that we can keep adding to it
        // 2024-09-17 shouldnt need adjusting for the new version system
        // just use the maximum out of either set of patches
        patchOrder = getFeatureOrder(features, 'patch', 0) + 1;
        gpapLayers.forEach((gpapLayer, index) => {
            gpapLayer.order = getFeatureOrder(features, gpapLayer.id, 100000 * (index + 1)) + 1;
        });
  
        // set the pan extent
        checkMapPanExtent(true);

        // fit the view to the boundary extent  
        zoomToBoundary();
    }

    await initialiseMenuState();
    // redundant checkBottomFlashingButtons();
    await updateTaskPanel(); // needs to be called after the gardenSource is loaded
}


function getPointImage(colour) {

    return new Circle({
        fill: new Fill({
            color: MapperFunctions.hexToRgba(colour, 1),
        }),
        stroke: new Stroke({
            color: MapperFunctions.hexToRgba('#FFF', 1),
            width: 1.5,
        }),
        radius: 6,
    });
    
}

function getSelectedPointStyle() {

    return new Style({
        image: new Circle({
            radius: 6,
            fill: new Fill({
                color: '#FF0000',
            }),
            stroke: new Stroke({
                color: '#FFFFFF',
                width: 1.5
            })
            
        }),
        geometry: function (feature) {
            if(selectedRing > -1 && selectedCorner > -1) {
                if(feature && feature.getGeometry()) {
                    if(feature.getGeometry().getType() === 'Polygon') {
                        const coordinates = feature.getGeometry().getCoordinates()[selectedRing][selectedCorner];
                        if(coordinates) { //fix for issue #20
                            return new Point(coordinates);
                        }
                    }
                }
            }
        },
    });
}

function getCoordinateImage(colour) {

    return new RegularShape({
        fill: new Fill({
            color: MapperFunctions.hexToRgba(colour, 1),
        }),
        stroke: new Stroke({
            color: MapperFunctions.hexToRgba('#FFF', 1),
            width: 1,
        }),
        points: 4,
        radius: 5,
        angle: Math.PI / 4,
    });
}

function getCoordinateStyle(colour) {

    return new Style({
        image: getCoordinateImage(colour),
        geometry: function (feature) {
            // return the coordinates of the first ring of the polygon
            let geometry = null;
            const coordinates = feature.getGeometry().getCoordinates();
            switch(feature.getGeometry().getType()) {
                case 'Polygon':
                    if(cornerMethod) {
                     
                        let modifiedCoordinates = [...coordinates[0]];
                        modifiedCoordinates.splice(modifiedCoordinates.length - 2, 2); // Remove the last two coordinates
                        // dont have a coordinate until it is drawn modifiedCoordinates.push(map.getView().getCenter()); // Add the center coordinate
                        geometry = new MultiPoint(modifiedCoordinates);
                    }
                    else {
                        if(!drawInteraction) { // dont show the points when drawing in trace
                            geometry = new MultiPoint(coordinates.flat(1)); //flatten in order specify coords for all linear rings
                        }
                    }

                    break;
                case 'MultiPolygon':
                    //only here in modify mode - flatten to depth 2
                    geometry = new MultiPoint(coordinates.flat(2)); //flatten in order specify coords for all polygons
                    break;                    
            }
            return geometry;
        },
    });
}

function getFeatureColour(feature) {

    let layer = feature.get('layer');
    let colour = unknownFeatureColour;
    switch(layer) {
        case 'boundary':
            colour = boundaryColour;
            break;
        case 'patch':   
            colour = getPatchColour(feature.get('type'));
            break;
        default:
            // if gpap, get the colour
            const gpapLayer = getGpapLayerFromShapeLayer(layer);
            if (gpapLayer) {
                colour = gpapLayer.colour;
            }
            break;
    }
    return colour;
}

function getFeatureStyle(feature) {

    // only show the garden version, existing or plan, that is set
     if(feature.get('garden-version') && feature.get('garden-version') !== gardenVersion ) {
        return null;
    }

    const gpapLayer = getGpapLayerFromShapeLayer(feature.get('layer')); //!! converts to a boolean

    // only display visible gpap layers
    if (gpapLayer && !gpapLayer.visible) {
        return null;
    }

    
    let opacity = 0.25;    
    /* background fill fade
    if(feature.get('layer') === 'boundary') {
        opacity = 0.15; 
    }
    */

    let colour = getFeatureColour(feature);
    let lineWidth = 2;
    let fillColour = MapperFunctions.hexToRgba(colour, opacity);
    if(feature === highlightedFeature) {
        fillColour = MapperFunctions.hexToRgba(colour, 0.75); // cross-hatching does your eyes in: MapperFunctions.crossHatch(colour, resolution, center) ; // '#FF0000'; 
        lineWidth = 4;
    }

    let lineDash = null; 
    if (gpapLayer) { //gpaps drawn with a dashed line
        lineWidth = 3;
        lineDash = [10, 10] ;
    }

    return new Style({
        fill: new Fill({
            color: fillColour
        }),
        stroke: new Stroke({
            color: colour,
            width: lineWidth,
            lineDash: lineDash
        }),
        image: getPointImage(colour),
    });
}

function getSelectStyle(feature) {

    const selectedStyle = getFeatureStyle(feature);
    selectedStyle.getStroke().setWidth(3);

    const colour = getFeatureColour(feature);
    const pointStyle = getCoordinateStyle(colour);
    const selectedPointStyle = getSelectedPointStyle();

    // not in the docs but you can stack as many styles as you like, each with geometry conditions
    return [ selectedStyle, pointStyle, selectedPointStyle ];
}

function getDrawStyle(colour) {

    let drawingKnib = undefined;
    if(!cornerMethod || cornerMethod === 'direct') {
        //drawingKnib = getPointImage('#3399CC');
        drawingKnib = getCoordinateImage(colour);
    }

    const getDrawStyleGeometry = (feature, includeCursor) => {
        let geometry = feature.getGeometry();
        // we can redraw the polygon used in drawing to not include the mouse position
        if(cornerMethod && !(cornerMethod === 'direct' && includeCursor)) {  // for direct click, draw the entire polygon when we want to "include centre"
            geometry = undefined; // only show polygon styles
            const coordinates = feature.getGeometry().getCoordinates();

            switch(feature.getGeometry().getType()) {
                
                case 'Polygon':
                    
                    let modifiedCoordinates = [...coordinates[0]];
                    modifiedCoordinates.splice(modifiedCoordinates.length - 2, 2); // Remove the last two coordinates
                    if(includeCursor) { // the corner drawing cross
                        modifiedCoordinates.push(map.getView().getCenter()); // Add the center coordinate
                    }
                    geometry = new Polygon([modifiedCoordinates]);
                
                break;
            }
        }

        // dont draw the dashed polygon when we are not over the map
        if(cornerMethod === 'direct' && includeCursor && !mouseOverMap) {
            geometry = null;
        }
        return geometry;
    }

    // Drawing two polygons, one solid for the actual polygon, one dashed for the polygon that includes the pointer/cross
    // and will become the polygon on next button or mouse click.
    // Three sets of circumstances:
    // 1. trace: both polygons are the same
    // 2. click-to-cross and gps: dash is polygon - pointer position + centre point, solid is polygon - pointer position
    // 3. click-to-pointer (direct): dash is polygon, solid is polygon - pointer position
    
    //style for polygon sketch including the cursor/center cross
    const dashedPolygonStyle = new Style({
        
        stroke: new Stroke({
            color: colour,
            lineDash: [2, 6],
            width: 3,
        }),
        image: drawingKnib, // initial drawing point
        geometry: function (feature) {

            return getDrawStyleGeometry(feature, true);
        },
    });

    //linestring style for the actual polygon boundary not including the cursor/center cross
    // this was working fine without the geometry, but then mysteriously stopped working. Note different geometry
    const solidPolygonStyle = new Style({
        fill: new Fill({
            color: MapperFunctions.hexToRgba(colour, 0.25),
        }),
        stroke: new Stroke({
            color: colour,
            width: 3,
        }),
        geometry: function (feature) {

            return getDrawStyleGeometry(feature, false);
        },
    });

    //line style for the polygon for actual coordinates, not including the cursor/center cross
    const drawCoordinateStyle = getCoordinateStyle(colour); //points around polygon

    return [ dashedPolygonStyle,  solidPolygonStyle, drawCoordinateStyle ];
}

const getModifyStyle = (feature) => {

    // this is the styling for the mouse-over cursor, by deafult a blue circle
    // it appears over a geomotry cooridinate and along its edge so that you can drag it

    // if the point is the selected point, we should colour it red

    let cursorColour = '#0099FF';

    // this is the attempt to colour it red but it does not work as the point has been deselected for all the drag period (on pointerdown)
    if(highlightedFeature && selectedRing > -1 && selectedCorner > -1) {
        const hoverCoordinates = feature.getGeometry().getCoordinates();
        const selectedCoordinate = highlightedFeature.getGeometry().getCoordinates()[selectedRing][selectedCorner];
        if(hoverCoordinates[0] === selectedCoordinate[0] && hoverCoordinates[1] === selectedCoordinate[1]) {
            cursorColour = '#FF0000';
        }
    }

    return new Style({
        image: new Circle({
            radius: 6,
            fill: new Fill({
                color: cursorColour,
            }),
            stroke: new Stroke({
                color: '#FFFFFF',
                width: 1.5
            })
            
        }),
    });
}

async function initialiseGardenVersion() {

    let storedGardenVersion = await getSetting('garden-version');
    if (!storedGardenVersion) {
        setGardenVersion(gardenVersion); // set the default (existing)
    }
    else {
        gardenVersion = storedGardenVersion;
    }
}

const getGoogleSessionToken = async () => {

    const sessionTokenRequest = {
        scale: 'scaleFactor2x',
        highDpi: true,
        mapType: 'satellite',
        language: 'en-GB',
        region: 'GB',
    }

    const createSessionUrl = 'https://tile.googleapis.com/v1/createSession';
    const url = createSessionUrl + '?key=' + PUBLIC_GOOGLE_MAPS_API_KEY;
    const config = {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(sessionTokenRequest),
    };

    const response = await fetch(url, config);
    if (!response.ok) {
      
        let errorMessage = 'undefined';
        try {
            const body = await response.json();
            errorMessage = body.error.message;
            
        } catch {
            errorMessage = 'Error fetching session token';
        }
        console.log(errorMessage);
        logEvent('google_session_failure', JSON.stringify({ error: errorMessage }));
        return;
    }

    const sessionTokenResponse = await response.json();
    const googleSessionToken = sessionTokenResponse.session;
    await setSetting('google-session-token', googleSessionToken);
    await setSetting('google-session-token-time', new Date().toISOString());

    console.log('New Google session token:', googleSessionToken);
    logEvent('google_session_renewal_success');
};

const checkGoogleSessionToken = async () => {

    // Google session tokens are handled rashly by OpenLayers, which will get a new one on each 
    // visit to the page. This means a new retrieval URL which cannot take advantage of the cache
    // and we use more expensive tiles than we should. By intercepting the tile URL and pasting in
    // a stored session token, we can avoid this. 

    const googleSessionToken = await getSetting('google-session-token');
    const googleSessionTokenTime = await getSetting('google-session-token-time');
    const oneWeekAgo = new Date();
    oneWeekAgo.setDate(oneWeekAgo.getDate() - 7); // Google tokens last for two weeks so it would be safe to get it again after one

    if (!googleSessionToken || !googleSessionTokenTime || new Date(googleSessionTokenTime) < oneWeekAgo) {
        await getGoogleSessionToken();
    }
}

let googleTileCount = 0;
let networkThreshold = 15; 
let cacheTimings = [];
let serverTimings = [];

const initialiseTileCount = async () => {
    const storedTileCount = await getSetting('google-tile-network-count');
    if (storedTileCount) {
        googleTileCount = storedTileCount;
        // console.log(`Restored Google tile count: ${googleTileCount}`);
    }
};

const loadTile = async (imageTile, src) => {
    const image = imageTile.getImage();
    let googleSessionToken = await getSetting('google-session-token');
    src = src.replace(/session=[^&]*/, `session=${googleSessionToken}`);
    
    const startTime = performance.now();
    
    image.onload = async () => {
        const loadTime = performance.now() - startTime;

        // Adaptive threshold: if we see very fast loads, adjust threshold down
        if (loadTime < 10) {
            cacheTimings.push(loadTime);
            // Keep last 20 cache timings to calculate adaptive threshold
            if (cacheTimings.length > 20) {
                cacheTimings.shift();
            }
            // Set threshold to 3x the average cache time
            const avgCacheTime = cacheTimings.reduce((a, b) => a + b, 0) / cacheTimings.length;
            networkThreshold = Math.max(avgCacheTime * 3, 15); // Minimum 15ms
            // console.log(`Average time from cache: ${avgCacheTime.toFixed(2)}ms`);

        }
        else {
            // Track network loads for calculating average
            serverTimings.push(loadTime);
            // Keep last 20 network timings to calculate average
            if (serverTimings.length > 20) {
                serverTimings.shift();
            }
            // Calculate and log average network time
            const avgNetworkTime = serverTimings.reduce((a, b) => a + b, 0) / serverTimings.length;
            // console.log(`Average time from server: ${avgNetworkTime.toFixed(2)}ms`);
        }

        if (loadTime > networkThreshold) {
            googleTileCount++;
            // console.log(`Google tiles loaded from server: ${googleTileCount} (${loadTime.toFixed(2)}ms, threshold: ${networkThreshold.toFixed(1)}ms)`);
            await setSetting('google-tile-network-count', googleTileCount);
        } 
        else {
            //console.log(`Google tile loaded from cache (${loadTime.toFixed(2)}ms)`);
        }
    };
    
    image.src = src;
};

const initialiseBaseSource = () => {

    baseSource =  new Google({
        key: PUBLIC_GOOGLE_MAPS_API_KEY,
        attributionsCollapsible: false,
        
        /* these have been moved to the session retrieval function */
        //scale: 'scaleFactor2x',
        //highDpi: true,
        //mapType: 'satellite',
        //language: 'en-GB',
        //region: 'GB',
        /*
        layerTypes: ["layerRoadmap"], //while this shows the placenames, it also gives a black tile when zoomed in
        overlay:  false,
        */
        tileLoadFunction: function(imageTile, src) {
            loadTile(imageTile, src);
        }    
    });

}

const initialiseGardenSource = () => {

    gardenSource = new VectorSource({
        wrapX: false,
        loader: function(extent, resolution, projection, success, failure) {
            console.log('loading garden source');
            loadGardenMap();
        }
    });
}

const initialiseResultsLayer = () => {

    resultsLayer = new VectorLayer({
        source: new VectorSource(),
    });
}

const initialiseSnapInteraction = () => {

    //TODO manage snap collection of both layers

    snapInteraction = new Snap({
        source: gardenSource
    });
}

const initialiseDragPanInteraction = () => {

    dragPanInteraction = new DragPan({
        condition: function (event) {
            return this.getPointerCount() === 2 || platformModifierKeyOnly(event); //two fingers or ctrl key
        },
    });
}

function initialiseMap() {

    mapView = new View({
        center: [0, 0],
        zoom: 2,
        enableRotation: false
    });

    map = new Map({
        target:  'map',
        layers: [
            new TileLayer({
                source: baseSource,
                preload: 2, // this makes zooming and panning much smoother but I believe also solves the problem of zoomintoofar->pan->whitespace
            }),
            new VectorLayer({
                source: gardenSource,
                style: getFeatureStyle,
                renderOrder: function(feature1, feature2) {

                    // display the selected feature on top
                    let renderOrder = feature1.get('order') - feature2.get('order');
                    if (feature1 === highlightedFeature) {
                        renderOrder = 1;
                    } else if (feature2 === highlightedFeature) {
                        renderOrder = -1;
                    }
                    return renderOrder;
                }
            }),
            resultsLayer
        ],
        view: mapView,
        interactions: defaults({
            pinchRotate: false,
            shiftDragZoom: false,
            doubleClickZoom: false,
            dragPan: true,
        }).extend([
            dragPanInteraction,
        ]),
        controls: defaultControls({zoom: false, rotate: false, attribution: true}).extend([new GoogleLogoAndAttribution()]),
    });

    map.once('postrender', function(event) {
        zoomToBritishIsles();
    });

    // use browser native events to handle the two finger draw horror
    // message is displayed if attempting two fingers and the user has to start again
    let twoFingerDrawAttempt = false;
    map.getViewport().addEventListener('touchstart', function (event) {
        if (event.touches.length > 1) {
            if (drawInteraction && !cornerMethod) {
                mapMessage.show('Use one finger to trace a shape. You cannot zoom or pan while tracing', true);
                map.removeInteraction(drawInteraction);
                drawInteraction = null; 
                twoFingerDrawAttempt = true;
            }
        }
    });

    map.getViewport().addEventListener('touchend', function (event) {
        if (twoFingerDrawAttempt && event.touches.length < 1) { // only restart drawing when both fingers are taken off (it wont work with one left on anyway)            
            startDraw();
            twoFingerDrawAttempt = false;
        }
    });

    map.getViewport().addEventListener('mouseover', function(event) {
       mouseOverMap = true;
    });

    
    map.getViewport().addEventListener('mouseout', function(event) {
        if (!window.matchMedia('(pointer: coarse)').matches) {
            mouseOverMap = false;
            if(drawSketch) { //redraw the draw sketch to remove the lines to cursor
                drawSketch.changed();
            }
        }
    });

    map.on('pointerup', function(event) { //TODO does pointerdown work better on desktop

        // States:
        // polygon selection when in patch-change mode, no need for it in boundary-change mode which is the same as edit-boundary
        // coordinate selection when in "edit-boundary" or "edit-patch" modes . Do we need to distinguish boundary from patches?

        // we also need to handle cases where multiple polygons share a point
        // shouldnt need to handle overlapping polygons as they are not allowed (though I bet floating point issues mean that they actually do)

        if(modifyInteraction || editMode !== 'none') {

            // this is how we select coordinates

            let selectingCorner = false;
            let coordinate = map.getCoordinateFromPixel(event.pixel);

            const selectCorner = (point) => {

                const polygonCoordinates = highlightedFeature.getGeometry().getCoordinates();
                const pointCoordinates = point.getCoordinates();

                // find point in each of the polygon rings

                for(let ringNum = 0; ringNum < polygonCoordinates.length; ringNum++) {
                    const index = polygonCoordinates[ringNum].findIndex(coord => coord[0] === pointCoordinates[0] && coord[1] === pointCoordinates[1]);
                    if(index > -1) {
                        selectedRing = ringNum;
                        selectedCorner = index;
                        if(polygonCoordinates[0].length > 4) {
                            topMenuState.set(currentLayer + '-corner-selected'); // to display the delete button
                        }
                        else {
                            topMenuState.set(currentLayer + '-corner-selected-coordinate-limit'); //to explain that you cannot delete the last three points
                        }
                        break;
                    }
                }

                highlightedFeature.changed(); //this updates the style on the feature to reflect the selected coordinate
            }
            
            map.forEachFeatureAtPixel(event.pixel, function(feature) {

                const featureType = feature.getGeometry().getType();
                if (featureType === 'Polygon') {

                    let polygon = feature.getGeometry();

                    if(!selectingCorner 
                            && editMode !== 'none' 
                            && feature.get('layer') === currentLayer   // dont select the boundary
                            && polygon.intersectsCoordinate(coordinate)) {  // because of the hitTolerance 20 for hitting the coordinate point, we need something more exact for the polygon
                        highlightedFeature = feature;
                        highlightedFeature.changed(); // redraws unselected and selected
                        
                        // functions according to patch mode
                        switch (editMode) {
                            case 'change':
                                clearModes();
                                editMode = 'change'; //put the mode back after clearing it, so that we can select again
                                modifyShape();
                                topMenuState.set('change-' + currentLayer + '-highlighted'); // to change the message
                                break;
                            case 'describe':
                                if(currentLayer === 'patch') {
                                    const patchType = highlightedFeature.get('type');
                                    setPatchTypeMenuText(patchType);
                                }
                                else { //gpaps
                                    showFeatureMetadataWizard();
                                }
                                break;
                            case 'delete':      
                                topMenuState.set('delete-' + currentLayer + '-highlighted'); // to display the delete button
                                break;
                            case 'grow':
                                growPatch();
                                break;
                        }

                        logEvent('select_area', JSON.stringify({ version: gardenVersion, layer : currentLayer, mode : editMode }));
                    }
                }

                if (featureType === 'Point') {
                    if(highlightedFeature) {
                        let point = feature.getGeometry();
                        selectCorner(point);
                        selectingCorner = true; // do not allow polygon selection if we are selecting a corner (Point always comes before Polygon)
                    }
                }

                if(!selectingCorner) {

                    // deselect the corner
                    clearSelectedCorner(); ///this is often called twice once for the patch and once for the boundary, but it is harmless
                    if(highlightedFeature) {
                        highlightedFeature.changed(); //update the styling
                    }

                }

            }, {
                hitTolerance: 20
            });
        }

    });

    zoomLevel = map.getView().getZoom(); //initialise zoom level
    map.on('moveend', function(event) { // this is the zoomed event
        const newZoomLevel = map.getView().getZoom();
        if(drawInteraction) {

            // only show the message if moving into or out of the drawing zoom level zone

            if(newZoomLevel < zoomLevelForDrawing && zoomLevel >= zoomLevelForDrawing) {
                drawInteraction.setActive(false);
                mapMessage.show('You are not zoomed in enough for accurate garden mapping. Zoom out and in by pinching and releasing your fingers on the screen', true);
            }

            if(newZoomLevel >= zoomLevelForDrawing && zoomLevel < zoomLevelForDrawing) {
                drawInteraction.setActive(true);
                mapMessage.show('You are now zoomed in enough for drawing', false);
            }

            // if in walk mode, move the GPS position back to the center of the phone
            if(cornerMethod === 'walk') {
                if(geoPosition) {
                    map.getView().setCenter(geoPosition);
                }
            }
        }

        if(newZoomLevel >= zoomLevelForDrawing) {

            (async () => {
                const firstTimeZoomedInEnough = await addProgressMarker('zoomed-to-garden-level');
                if (firstTimeZoomedInEnough) {
                    await updateTaskPanel();
                }
            })();
        }

        zoomLevel = newZoomLevel;
        // redundant checkTopFlashingButtons();
    });

   

}


const initialise = async () => {

    await checkGoogleSessionToken();
    await initialiseProgressMarkers();
    await taskPanel.initialise();
    await initialiseTileCount();
    initialiseGardenVersion();
    initialiseBaseSource();
    initialiseGardenSource();
    initialiseResultsLayer();
    initialiseSnapInteraction();
    initialiseDragPanInteraction();
    initialiseMap();
    await checkIntroCompleteFBConversion();

    return {
        destroy() {
            if (map) {
                map.setTarget(null);
                map = null;
            }
        }
    }
}

const zoomToLatLng = (latitude, longitude) => {

    const lonLat =  olProj.fromLonLat([longitude, latitude]);

    console.log('zooming to', lonLat);

    mapView.setCenter(lonLat);
    mapView.setZoom(zoomLevelForDrawing);

    // do not show this on mapMessage.show(`Jumped to lat: ${latitude} °, long: ${longitude} °`);
    mapMessage.show('');
}

const createFeature = (geometry, layer, type, highlightFeature) => {

    const gpapLayer = getGpapLayerFromShapeLayer(layer);

    let id = '';
    let order = 0;
    switch(layer) {
        case 'boundary':
            id = gardenVersion + '-boundary';
            order = 0;
            break;
        case 'patch':
            id = gardenVersion + '-patch-' + patchOrder;
            order = patchOrder;
            patchOrder++;
            break;
        default:
            if (gpapLayer) {
                id = gpapLayer.id + '-' + gpapLayer.order;
                if(gpapLayer.plannable) {
                    id = gardenVersion + '-' + id;
                }
                order = gpapLayer.order;
                gpapLayer.order++;
            }
            break;
    }

    if(geometry.getCoordinates()[0].length > 0) {

        let simplerGeometry = TopologyFunctions.removeCloseCoordinates(geometry);
        if (TopologyFunctions.getAreaOfPolygons([simplerGeometry]) < 0.0001) { // 1cm2

            console.log('Feature too small to create');
        } 
        else {
            
            const newFeature = new Feature();
            newFeature.setId(id);
            newFeature.setGeometry(geometry);
            newFeature.set('layer', layer);
            newFeature.set('type', type);
            newFeature.set('order', order);

            //get the gpap layer and check if it is plannable
            if (!gpapLayer || gpapLayer.plannable) {  //some gpaps are version free
                newFeature.set('garden-version', gardenVersion);
            }
            gardenSource.addFeature(newFeature);

            if(highlightFeature) {
                highlightedFeature = newFeature;
            }
        }
    } else {

        logEvent('create_feature_error', JSON.stringify({ reason: 'no_coordinates' }));
    }
}

const fixBoundaryEdits = (modifiedFeature) => {

    // moving or deleting corners may mean that the polygon is not long valid
    
    // if boundary, redraw so that it encloses the patches
    // this is the same as union on all polygons

    let versionGeometries = gardenSource.getFeatures()
        .filter(feature => feature.getGeometry() instanceof Polygon
            && feature.get('garden-version') === gardenVersion)
        .map(feature => feature.getGeometry());

    let union = TopologyFunctions.unionAllPolygons(versionGeometries);
    union = TopologyFunctions.removeCloseCoordinates(union);  // remove close coordinates
    modifiedFeature.setGeometry(union);    

}

const fixAreaEdits = (modifiedFeature, layer) => {

    // moving or deleting corners may mean that the polygon is not long valid

    // if patch or gpap, redraw as for drawing in the first place - inside boundary and outside other patches
    // DO NOT allow multipolygons 

    // contain inside boundary
    let geometry = highlightedFeature.getGeometry();
    const boundaryGeometry = gardenSource.getFeatureById(gardenVersion + '-boundary').getGeometry();
    const gpapLayer = getGpapLayerFromShapeLayer(layer);
    const patchGeometries = gardenSource.getFeatures()
        .filter(feature => feature.get('layer') === layer 
            && (layer === 'patch' ? feature.get('garden-version') === gardenVersion : true) //only filter by version if patch
            && (!gpapLayer || !gpapLayer.plannable || feature.get('garden-version') === gardenVersion) // or if a plannable gpap
            && feature.getId() !== highlightedFeature.getId())
        .map(feature => feature.getGeometry());
    geometry = TopologyFunctions.adaptToCurrentPolygons(geometry, boundaryGeometry, patchGeometries);

    // geometry may be a MultiPolygon that must be split
    if (geometry instanceof MultiPolygon) {
        const polygons = geometry.getPolygons();
        polygons[0] = TopologyFunctions.removeCloseCoordinates(polygons[0]);  // remove close coordinates              
        modifiedFeature.setGeometry(polygons[0]);
        for (let i = 1; i < polygons.length; i++) {
            let polygon = polygons[i];
            createFeature(polygon, layer, modifiedFeature.get('type'), false);
        }
    } else {
        geometry = TopologyFunctions.removeCloseCoordinates(geometry);  // remove close coordinates
        modifiedFeature.setGeometry(geometry);
    }

    //TODO create coordinates at all intersections on the boundary and 
    // so that we can drag shared points
    // possible this isnt necessary as clicking a point on anothers boundary might select it too (wishful thinking?)

}

const startDraw = () => {

    editing = true;

    map.removeInteraction(drawInteraction);

    drawInteraction = new Draw({
        type: 'Polygon',
        style: getDrawStyle('#FF0000'),
        freehand: !cornerMethod,  //note that freehand does not allow simultaneous drag with two fingers
        stopClick: true, //stops the double-click zoom in
        condition: function(event) {
            return !(cornerMethod) || cornerMethod === 'direct'; // only allow on map drawing if not in corner mode or if clicking direct on the map
        },
    });

    if (map.getView().getZoom() < zoomLevelForDrawing) {
        mapMessage.show('You are not zoomed in enough for accurate garden mapping. Zoom out and in by pinching and releasing your fingers on the screen', true);
        drawInteraction.setActive(false);
    }

    //count the number of coordinates in the polygon as we draw them, so we can react to it 
    if(cornerMethod) {
        drawInteraction.on('drawstart', function (event) {

            totalDrawCoordinates = 1; // to force the reactivity and the correct buttons to display - the change event only fires after the mouse moves, which doesnt happen on mobile

            drawSketch = event.feature; // 2025-02-10 this got module scope in order to redraw it when the mouse leaves the map
            drawSketch.getGeometry().on('change', function (event) {

                const coordinates = event.target.getCoordinates()[0];
                totalDrawCoordinates = coordinates.length - 2; //there are always two more coordinates in the geometry than will be in the actual shape
            });
        });
    }
    
    drawInteraction.on('drawend', function (event) {

        //drawSketch = null;
        
        let feature = event.feature;

        try {

            let geometry = feature.getGeometry();
            if(geometry) {

                let validShape = true;

                // the geometry should always be a simple polygon with no self-intersections or holes
                // make it so, or report an error ... 

                geometry = TopologyFunctions.removeExcessCoordinates(geometry);
                geometry = TopologyFunctions.removeEndLoop(geometry);

                if(!TopologyFunctions.isSimplePolygon(geometry)) {   
                    mapMessage.show("Edges can't cross over each other", true);
                    logEvent('draw_shape_invalid', JSON.stringify({ reason: 'crossing_edges' }));
                    validShape = false;
                } 
                else {
                    mapMessage.show('');
                    
                    let featureType = currentLayer;
                    if(currentLayer !== 'boundary') {  //patches or gpaps
                    
                        featureType = 'unknown';
                        
                        // snap to corners of nearby shapes (very hard)
                        // TODO though possibly no need

                        // contain inside boundary
                        const boundaryGeometry = gardenSource.getFeatureById(gardenVersion + '-boundary').getGeometry();
                        const gpapLayer = getGpapLayerFromShapeLayer(currentLayer);
                        const patchGeometries = gardenSource.getFeatures()
                            .filter(feature => feature.get('layer') === currentLayer 
                                && (currentLayer === 'patch' ? feature.get('garden-version') === gardenVersion : true)
                                && (!gpapLayer || !gpapLayer.plannable || feature.get('garden-version') === gardenVersion)) // som gpap layers are plannable
                            .map(feature => feature.getGeometry());
                        const constrainedGeometry = TopologyFunctions.adaptToCurrentPolygons(geometry, boundaryGeometry, patchGeometries);

                        if(constrainedGeometry.getCoordinates() < 1) { 

                            // no rings! Two reasons:
                                // - there is no empty space for the new area (which also covers Fill)
                                // - draw the area inside the boundary 
                            let reason = 'outside_boundary';
                            let message = 'Draw the area inside the boundary';
                            if(TopologyFunctions.polygonsOverlap(geometry, boundaryGeometry)) {                               
                                reason = 'no_unmapped_space';
                                message = 'There is no unmapped space for the new area';
                            }
                            mapMessage.show(message, true);
                            logEvent('draw_shape_invalid', JSON.stringify({ reason }));
                            validShape = false;
                        }
                        else {

                            // constrainedGeometry may be a MultiPolygon that must be split
                            if (constrainedGeometry instanceof MultiPolygon) {
                                const polygons = constrainedGeometry.getPolygons();
                                polygons.forEach((polygon) => {
                                    createFeature(polygon, currentLayer, featureType, true);
                                });
                            } else {
                                createFeature(constrainedGeometry, currentLayer, featureType, true);
                            }
                        }
                    }
                    else {
                        // boundary
                        createFeature(geometry, currentLayer, featureType, false);
                        checkBoundaryDrawnConversion();
                    }
                }

                if(validShape) {
                    map.removeInteraction(drawInteraction);
                    drawInteraction = null; //reactivity reshows the other expandables
                    cornerMethod = null;
                    totalDrawCoordinates = 0;

                    storeVersion();

                    // clear the adding menu
                    topMenuState.set(currentLayer + '-drawn');

                    // if we have highlighted a feature, open the describe patch menu to allow the user to set the type
                    if(highlightedFeature) {
                        if(currentLayer === 'patch') {
                            setPatchTypeMenuText('unknown');
                        }
                        else { // gpaps
                            showFeatureMetadataWizard();
                        }
                        editMode = "describe-new"; // this will apply describe change to all created features, and return to the base drawing panel
                    }

                    // done in storeVersion checkFlashingButtons();

                    logEvent('draw_shape_success');
                }

            }
        } catch (error) {
            // extreme cases cannot be fixed. report an error and keep them drawing
            console.log(error);
            mapMessage.show('Invalid shape, please draw it again', true);
            logEvent('draw_shape_error', JSON.stringify({ error }));
        }

    });

    map.addInteraction(drawInteraction);

    if(cornerMethod === 'direct' && !getGpapLayerFromShapeLayer(currentLayer)) {
        map.addInteraction(snapInteraction); //snap interaction must be added after the draw interaction
    }
}


const modifyShape = () => {

    editing = true;

    selectInteraction = new Select({
        wrapX: false,
        style: getSelectStyle,
        condition: never,
        /*filter: (feature, layer) => {
            return (
                feature.get('layer') === currentLayer // this will only allow selection of a feature set in a current "layer" ie if drawing the boundary dont allow patch selection and vice versa
            );
        },*/
    });
    map.addInteraction(selectInteraction);

    // programmatically add the feature to the selectInteraction
    selectInteraction.getFeatures().push(highlightedFeature);

    modifyInteraction = new Modify({
        features: selectInteraction.getFeatures(),
        pixelTolerance: 20,
        snapToPointer: true,
        style: getModifyStyle
    });

    let rollbackFeature = highlightedFeature.clone();

    modifyInteraction.on('modifystart', function(event) {

        rollbackFeature = highlightedFeature.clone();
        editMode = 'none'; // stop patch editing, or else mouse up on the modify may select another patch rather than complete the modify
    });

    modifyInteraction.on('modifyend', function(event) {

        try {

            const modifiedFeature = event.features.getArray()[0];
            if(!TopologyFunctions.isSimplePolygon(event.features.getArray()[0].getGeometry())) {
                mapMessage.show("Edges can't cross over each other", true);
                logEvent('change_shape_invalid', JSON.stringify({ reason: 'crossing_edges' }));

                // replace the feature geometry with the original
                modifiedFeature.setGeometry(rollbackFeature.getGeometry()); 
            }
            else {
                mapMessage.show('');

                // check legality of the feature
                if(currentLayer !== 'boundary') { //patches and gpaps
                    fixAreaEdits(modifiedFeature, currentLayer);
                }
                else {
                    fixBoundaryEdits(modifiedFeature);
                }

                storeVersion();

                logEvent('change_shape_success');
            }

        } catch (error) {
            // extreme cases cannot be fixed. report an error and keep them drawing
            console.log(error);
            mapMessage.show('Invalid shape, please draw it again', true);
            logEvent('change_shape_error', JSON.stringify({ error }));
        } finally {
            if(currentLayer !== 'boundary') {
                editMode = 'change'; //start patch editing again, so that we can select a different patch
            }
        }

        
    });

    map.addInteraction(modifyInteraction);
    map.addInteraction(snapInteraction); //must always be added after the modify interaction
}

/* check panning methods */

let dragPanStartTime = null;

function dragPanMisuseWarning(message) {

    //if has been dragging for a 500 ms without two fingers - show that warning
    if(!dragPanStartTime) {
        dragPanStartTime = Date.now();
    }
    else {
        const currentTime = Date.now();
        if(currentTime - dragPanStartTime > 500) {
            mapMessage.show(message, '#b91c1c' );
            dragPanStartTime = null; //reset drag pan in order to have the same delay before showing again
        }
    }
}

function handleTouchMove(event) {
    if (!editing && event.touches.length === 1) { 
        dragPanMisuseWarning('Use two fingers to drag the map around');
    }
}

function handleMouseMove(event) {
    if(!editing && event.buttons === 1 && !event.ctrlKey) { 
        dragPanMisuseWarning('Hold down CTRL before clicking to drag the map around');
    }
}

function handleMouseUp(event) {
    dragPanStartTime = null;
}

/* button handlers */

/* redundant button flashing

const checkTopFlashingButtons = () => {

    let flashingButtons = []; // clear all flashing buttons

    // if boundary drawn, show the patches button
    const totalVersionFeatures = gardenSource.getFeatures().filter(feature => feature.get('garden-version') === gardenVersion).length;

    /* The switch section is about flashing buttons depending on whether or features have been created
     * In the switch default, buttons flash depending on coverage, some of which is the quirky temporary button
     * flashing for plan 
     * /

    switch(totalVersionFeatures) {
        case 0: // nothing drawn

            if(map.getView().getZoom() < zoomLevelForDrawing) {
                // If not zoomed in enough, flash find
                flashingButtons = ['find']; // note that if you have clicked Find and zoomed in, then zoomed out, Find will not flash as it is still highlighted (in the path)
            }
            else { 
                //zoomed in enough to draw, flash describe and boundary
                flashingButtons = ['describe-garden', 'boundary']; // with the General Rule (TopMenuButton doesnt flash if its menu is open), setting describe and boundary at the same time means that Describe flashes when in a different top level menu and Boundary flashes if Describe is open
            }
            break;
        case 1: 
            // boundary drawn, flash describe and patches
            flashingButtons = ['describe-garden', 'patches'];
            break;
        default:

            // 2024-09-17
            // There is a requirement to flash description buttons if the garden is not fully covered
            // but this can only start when the Plan button is clicked
            // they also need to stop flashing when the buttons are clicked
            // this is done by filling a temporary array with the buttons to flash
            // I will note for any future developer that this makes me feel quite unwell, and is probably an entirely different kind of flashing button 
            // to the ones that are depending on system state above

            if(planFlashButtons.length > 0) {
                flashingButtons = planFlashButtons;
            }
            else {
                
                let mapCoverage = getMapCoverage(false);
                if(mapCoverage >= 999) {

                    /*** Complete coverage *** /
                    
                    // too complicated to also flash life-saved for plan. need to check two maps
                    // but not flash if plan still equals existing let model = 'sparrow-suitability' + (gardenVersion === 'plan' ? '-impact' : '');

                    // if any models not up to date, flash life-saved
                    if(gardenVersion === 'existing' && modelManager.checkModelOutdated('sparrow-suitability', updatedAt['existing'])) {
                        flashingButtons = ['life-saved'];
                    }
                    else {
                        // if not flashing life saved, check to flash sparrows
                        if(!layerMetadataManager.layerMetadataExists('sparrows')) { 
                            flashingButtons = ['describe-garden', 'animal-sightings', 'sparrows'];
                        } 
                    }
                }
                else {

                    /*** Incomplete coverage *** /

                    // check tidy coverage but now include unknowns, or else trouble
                    const mapCoverageWithUnknown = getMapCoverage(true);
                    // if coverage including unknowns is >=999 then there are unknown areas which need type to be set
                    if(mapCoverageWithUnknown >= 999 || mapCoverageWithUnknown !== mapCoverage) {
                        flashingButtons = ['describe-garden', 'patches', 'change-or-describe-patch', 'describe-patch'];
                    }
                    else {
                        if (mapCoverageWithUnknown > 900) {
                            flashingButtons = ['describe-garden', 'patches', 'tidy-patches'];
                        }
                    }
                    
                }
            }    
    }

    topMenuAnimatedButtons.set(flashingButtons);
    //console.log(flashingButtons);
}

const checkBottomFlashingButtons = () => {

    if(gardenVersion === 'existing') {

        const patchFeatures = gardenSource.getFeatures().filter(feature => feature.get('garden-version') === 'existing' && feature.get('layer') === 'patch');
        let animatedButtons = get(bottomMenuAnimatedButtons);
        let animatedButtonsClicked = get(bottomMenuAnimatedButtonsClicked); //dont animate buttons that have been clicked
        if (patchFeatures.length > 0 && !animatedButtons.includes('save') && !animatedButtonsClicked.includes('save')) {
            animatedButtons.push('save');
        }
        if (patchFeatures.length > 2 && !animatedButtons.includes('privacy') && !animatedButtonsClicked.includes('privacy')) {
            animatedButtons.push('privacy');
        }
        bottomMenuAnimatedButtons.set(animatedButtons);
    }
}

*/

const checkIntroCompleteFBConversion = async () => {

    // check that there isnt already a boundary, in which case will have been here before
    // 2025-02-04 - dont think above matters as the event will only fire once anyway
    const boundaryFeatures = gardenSource.getFeatures().filter(feature => feature.get('garden-version') === 'existing' && feature.get('layer') === 'boundary');
    if(boundaryFeatures.length < 1) {
        await trackFacebookEvent('IntroComplete', null);
    } 
}

const checkBoundaryDrawnConversion = async () => {

    // check there really is a boundary
    const boundaryFeatures = gardenSource.getFeatures().filter(feature => feature.get('garden-version') === 'existing' && feature.get('layer') === 'boundary');
    if(boundaryFeatures.length > 0) {
        await trackFacebookEvent('BoundaryDrawn', null);
    } 
}

const checkFiftyPercentFBConversion = async () => {

    // not that we can run this asynchronously, as nothing needs to wait for it

    let mapCoverage = getMapCoverage(false);
    if(mapCoverage >= 500) {
        await trackFacebookEvent('MapCoverageFiftyPercent', null);
    }
}

export const jumpToDeviceLocation = () => {

    logEvent('jump_to_location_started');

    function success(position) {

        const latitude = position.coords.latitude;
        const longitude = position.coords.longitude;
        zoomToLatLng(latitude, longitude);
        const location = {latitude,longitude};
        logEvent('jump_to_location_success', JSON.stringify({ location }));
        // redundant checkTopFlashingButtons();
    }

    function error(error) {
        mapMessage.show(error.message, true);
        logEvent('jump_to_location_error', JSON.stringify({ error }));
    }

    if (!navigator.geolocation) {
        mapMessage.show('Geolocation is not supported by your browser', true);
        logEvent('jump_to_location_not_supported');
    } else {
        mapMessage.show('Locating…');
        navigator.geolocation.getCurrentPosition(success, error);
    }
}

export const jumpToPostcode = async () => {
    try {
        logEvent('jump_to_postcode_started');

        let postcode = '';
        const postcodeSearchElement = document.getElementById('postcode-search-string');
        if(postcodeSearchElement) {
            postcode = postcodeSearchElement.value;
        }

        const response = await fetch(`https://maps.googleapis.com/maps/api/geocode/json?address=${encodeURIComponent(postcode)}&key=${PUBLIC_GOOGLE_GEOCODE_API_KEY}`);
        const data = await response.json();
        if (data.status === 'OK') {
            const location = data.results[0].geometry.location;
            zoomToLatLng(location.lat, location.lng);
            logEvent('jump_to_postcode_success', JSON.stringify({ postcode }));
            // redundant checkTopFlashingButtons();
        } else {
            mapMessage.show('No results found');
            logEvent('jump_to_postcode_not_found', JSON.stringify({ postcode }));
        }
    } catch (error) {
        mapMessage.show('Geocoding error: ' + error, true);
        logEvent('jump_to_postcode_error', JSON.stringify({ error }));
    }
}

export const zoomToBoundary = () => {

    const extent = gardenSource.getExtent();
    if(extent && !olExtent.isEmpty(extent)) {
        mapView.fit(extent, {padding: [50, 50, 50, 50]});

        // Google seems to have uk satellite tiles to zoom level 21
        // ** TODO a cleverer algorithm will test availability for the current latlng
        // e.g. MaxZoomService; https://developers.google.com/maps/documentation/javascript/maxzoom
        const currentZoomLevel = map.getView().getZoom();
        if(currentZoomLevel > 20) {
            map.getView().setZoom(20);
        }
    }
}

export const zoomToBritishIsles = () => {

    const extent = [-1212683,6372152,215275,8595765];
    const padding = [20, 20, 20, 20];
    mapView.fit(extent, { padding: padding});
}

export const traceShape = (layer) => {

    const details = { version: gardenVersion, method: 'trace', layer: layer};
    logEvent('draw_shape_started', JSON.stringify(details));

    currentLayer = layer;
    startDraw();
}

const turnOnGPS = () => {

    geolocation = new Geolocation({
        trackingOptions: {
            enableHighAccuracy: true,     // enableHighAccuracy must be set to true to have the heading value.

        },
        projection: mapView.getProjection(),
    });

    // handle geolocation error.
    geolocation.on('error', function (error) {
        mapMessage.show(error.message, true);
    });

    geolocation.on('change:position', function () {
        geoPosition = geolocation.getPosition();
        if(geoPosition) {
            map.getView().setCenter(geoPosition);
            lonLatPosition = olProj.toLonLat(geoPosition);
            console.log(lonLatPosition);
        }
    });

    geolocation.on('change:accuracy', function () {
        accuracy = geolocation.getAccuracy();
    });

    geolocation.setTracking(true);
}

export const cornersShape = (layer, method) => {
    const details = { version: gardenVersion, method: method + '-corners', layer: layer};
    logEvent('draw_shape_started', JSON.stringify(details));

    cornerMethod = method;
    currentLayer = layer;

    if(method === 'walk') {
        turnOnGPS();
    }
    startDraw();
}

export const createCorner = () => {

    if (map.getView().getZoom() < zoomLevelForDrawing) {
        mapMessage.show('You are not zoomed in enough for accurate garden mapping. Zoom out and in by pinching and releasing your fingers on the screen', true);
        drawInteraction.setActive(false);
    }

    let coordinates = map.getView().getCenter();
    if(cornerMethod === 'walk') {
        // just in case the user has been zooming or panning and map gps isnt centered (though I cant get to not be)
        coordinates = geoPosition;
        if(!coordinates) {
            mapMessage.show('GPS position not found', true);
        }
    }

    if(coordinates) {
        drawInteraction.appendCoordinates([coordinates]);
    }
}

export const deleteLastCorner = () => {

    if(drawInteraction) {
        drawInteraction.removeLastPoint();
    }
}

$: {
    //react to the changing totalDrawCoordinates
    if(drawInteraction && cornerMethod) {

        if(totalDrawCoordinates > 2) {
            topMenuState.set('clear-menu-state'); //need to change the state in order to rechange it TODO could do this always in page
            topMenuState.set('third-' + cornerMethod + '-' + currentLayer + '-corner-created'); // allow completion
        }
        else {
            if(totalDrawCoordinates > 0 ) {
                
                topMenuState.set('clear-menu-state'); //need to change the state in order to rechange it TODO could do this always in page
                topMenuState.set(cornerMethod + '-' + currentLayer + '-corner-created'); // allow deletion
            }
            else {
                topMenuState.set('clear-menu-state'); //need to change the state in order to rechange it TODO could do this always in page
                topMenuState.set(cornerMethod + '-' + currentLayer + '-corner-reset'); //clear menu back to default state
            }
        }
    }

    //react to the changing cornerMethod
    if (cornerMethod !== 'walk') {
        //mapMessage.show('Turned off GPS', false);
        geolocation = null;
    }

}
 
export const completeShape = () => {

    drawInteraction.finishDrawing();
}

export function deleteCorner(layer) {

    currentLayer = layer;
    
    if(highlightedFeature) {

        try {

            const coordinates = highlightedFeature.getGeometry().getCoordinates();
            if(selectedCorner < 1) { //if selected coordinate is the first one, need to remove last and make first the same as the new last
                coordinates[selectedRing].pop();
                coordinates[selectedRing].shift();
                coordinates[selectedRing].push(coordinates[selectedRing][0]);
            }
            else {
                coordinates[selectedRing].splice(selectedCorner, 1);
            }

            // check if the shape is still valid
            let testGeometry = new Polygon(coordinates);
            if(!TopologyFunctions.isSimplePolygon(testGeometry)) {
                mapMessage.show('Deleting this corner will make border edges cross, which is not allowed', true);
                logEvent('delete_corner_invalid', JSON.stringify({ reason: 'crossing_edges'}));

                topMenuState.set('clear-menu-state'); //need to change the state in order to rechange it TODO could do this always in page
                topMenuState.set(layer + '-corner-selected'); // keep the delete button
            }
            else {

                highlightedFeature.getGeometry().setCoordinates(coordinates);

                // check legality of the feature
                if(currentLayer !== 'boundary') { //patches and gpaps
                    fixAreaEdits(highlightedFeature, currentLayer);
                }
                else {
                    fixBoundaryEdits(highlightedFeature);
                }
                    
                storeVersion();
                clearSelectedCorner();
                highlightedFeature.changed(); //update the styling

                logEvent('delete_corner_success');
            }

        } catch (error) {
            // extreme cases cannot be fixed. report an error and keep them drawing
            // to be fair, this is unlikely here as there is nothing that extreme happening
            console.log(error);
            mapMessage.show('Invalid shape, please draw it again', true);
            logEvent('delete_corner_error', JSON.stringify({ error }));
        }    
    }

}

export const editBoundary = () => {

    logEvent('edit_boundary_started', JSON.stringify({ version: gardenVersion }));

    currentLayer = 'boundary';
    highlightedFeature = gardenSource.getFeatureById(gardenVersion + '-boundary'); 
    modifyShape();
}

export const deleteBoundary = () => {

    // 2024-09-17 no longer deletes everything, but only the version boundary and patches

    // do not do this with gardenversion gardenSource.clear();

    // 2024-12-04 ** suspecting that deleting existing should also delete plan
    // although deleting plan should not delete existing or unplannable gpaps

    // remove all version features
    const versionFeatures = gardenSource.getFeatures().filter(feature => feature.get('garden-version') === gardenVersion);
    versionFeatures.forEach(feature => gardenSource.removeFeature(feature));

    // 2024-12-04 if deleting existing boundary, clear all gpap data 
    if(gardenVersion === 'existing') {

        // ** suspecting that deleting existing should also delete plan
        
        // delete gpap features
        gpapLayers.forEach(gpapLayer => {
            const gpapFeatures = gardenSource.getFeatures().filter(feature => feature.get('layer') === gpapLayer.id);
            gpapFeatures.forEach(feature => gardenSource.removeFeature(feature));
        });

        // delete layer meta data
        layerMetadataManager.clearMetadata();
    }

    storeVersion();

    // no - this doesnt take account of gardenVersion patchOrder = 0; //not absolutely necessary, we can just keep adding to whatever it was, but probs for the best to reset it

    topMenuState.set('map-deleted'); 

    // done in store version checkFlashingButtons();

    logEvent('delete_map_success');
}

export const initialiseMapForPatches = () => {

    // No zooming to boundary zoomToBoundary();
}

const setPatchTypeMenuText = (patchType) => {

    if(patchType === 'unknown') {
        topMenuState.set('unknown-patch-highlighted'); 
    }
    else {
        topMenuDynamicData['selected-patch-type'] = '<b style="color:' + getPatchColour(patchType) + '">' + getPatchText(patchType).toLowerCase() + '</b>';  // set the topMenuDynamicData
        topMenuState.set('clear-menu-state'); //need to change the state in order to rechange it TODO could do this always in page
        topMenuState.set('describe-patch-highlighted'); 
    }
}

export const setEditMode = (layer, newEditMode)  => {

    currentLayer = layer;
    editMode = newEditMode; //change, describe or delete
}

export const setPatchType = (patchType)  => {

    if(highlightedFeature) {
        highlightedFeature.set('type', patchType);
        highlightedFeature.changed(); //update the styling       
        storeVersion();

        setPatchTypeMenuText(patchType); // if hiding the describe menu, this is no longer required

        topMenuState.set('patch-described'); // hides the describe menu by deselecting buttons on the patch menu

        // redundant checkBottomFlashingButtons();
        checkFiftyPercentFBConversion();

        logEvent('describe_patch_success', JSON.stringify({ version: gardenVersion, type : patchType }));
    }

    if(editMode === 'describe-new') {

        // in the case where we are describing a new patch, we should describe all created patches at the same time
        // and take the user back to the patch menu for creating a new one

        const featuresToUpdate = gardenSource.getFeatures().filter(feature =>
            feature.get('layer') === 'patch' && 
            feature.get('garden-version') === gardenVersion && 
            (!feature.get('type') || feature.get('type') === 'unknown')
        );

        featuresToUpdate.forEach(feature => {
            feature.set('type', patchType);
            feature.changed();
        });

        topMenuState.set('new-patch-described'); 
        clearHighlight();
        clearModes(); // make sure shapes are no longer selectable

        storeVersion();
    }

}

export const deleteArea = () => {

    if(highlightedFeature) {

        const layer = highlightedFeature.get('layer');
        gardenSource.removeFeature(highlightedFeature);
        storeVersion();

        const gpapLayer = getGpapLayerFromShapeLayer(layer);
        const remainingFeatures = gardenSource.getFeatures().filter(feature => 
            feature.get('layer') === layer
            && (layer === 'patch' ? feature.get('garden-version') === gardenVersion : true)
            && (!gpapLayer || !gpapLayer.plannable || feature.get('garden-version') === gardenVersion) //some gpaps are plannable
        );
        if(remainingFeatures.length > 0) {
            topMenuState.set('no-' + layer + '-highlighted');
            editMode = "delete"; // allow more patch deleting
        }
        else {
            topMenuState.set('last-' + layer + '-deleted');
        }

        logEvent('delete_' + layer + '_success');
    }
}

export const deleteAllAreas = (layer) => {

    const gpapLayer = getGpapLayerFromShapeLayer(layer);
    const featuresToRemove = gardenSource.getFeatures().filter(feature => 
        feature.get('layer') === layer && 
        (!gpapLayer || !gpapLayer.plannable || feature.get('garden-version') === gardenVersion)
    );
    featuresToRemove.forEach(feature => gardenSource.removeFeature(feature));
    storeVersion();

    topMenuState.set('last-' + layer + '-deleted');

    logEvent('delete_all_' + layer + '_success');
}

export const showGpap = (gpapLayerId) => {
    const localGpapLayer = getGpapLayerFromShapeLayer(gpapLayerId);
    if (localGpapLayer) {
        localGpapLayer.visible = true;
    }
    console.log(localGpapLayer);
}

export function hideGpaps() {
    gpapLayers.forEach(layer => {
        layer.visible = false;
    });
}   


/*************************/
/* TIDY */
/*************************/

export function tidyFillMap() {

    // note that the plan flash buttons will keep going until the type is set

    logEvent('tidy_fill_map');
    
    currentLayer = 'patch';

    // prime fill so that it works immediately again 
    // this is for the case that fill fails, there is no redirection, and the user clicks Fill again
    topMenuState.set('clear-menu-state'); //need to change the state in order to rechange it TODO could do this always in page
    topMenuState.set('fill-clicked'); // 

    const boundaryFeature = gardenSource.getFeatureById(gardenVersion + '-boundary');
    if (boundaryFeature) {

        // get a square that encloses the boundary
        const boundaryGeometry = boundaryFeature.getGeometry();
        const extent = boundaryGeometry.getExtent();
        const [minE, minN, maxE, maxN] = extent;
        // console.log(`minE: ${minE}, maxE: ${maxE}, minN: ${minN}, maxN: ${maxN}`);

        startDraw();
        drawInteraction.appendCoordinates([[minE, minN], [maxE, minN], [maxE, maxN], [minE, maxN], [minE, minN]]);
        drawInteraction.finishDrawing();

        // remove the draw interaction which, if failure, has been left hanging
        if(drawInteraction) {
            map.removeInteraction(drawInteraction);
            drawInteraction = null;
        }
    } 
}

function growPatch() {

    if (highlightedFeature) {
        const geometry = highlightedFeature.getGeometry();

        const bufferedGeometry = TopologyFunctions.offsetGeometry(geometry, 1); 
        highlightedFeature.setGeometry(bufferedGeometry);
        fixAreaEdits(highlightedFeature, 'patch');

        storeVersion();
        highlightedFeature.changed(); // update the styling
    }
}

/************************/
/* Meta Data Management */
/************************/

export const showLayerMetadataWizard = (questionLayer, dontOpenIfDataExists) => {

    // dont show the meta data wizard until there is a boundary

    const features = gardenSource.getFeatures();
    const versionFeatures = features.filter(feature => feature.get('garden-version') === 'existing');
    const boundaryFeatures = versionFeatures.filter(feature => feature.get('layer') === 'boundary');
    if(boundaryFeatures.length > 0) {
        layerMetadataManager.showMetadataWizard(questionLayer, gardenVersion, dontOpenIfDataExists);
    }

    // prime the button so it can be clicked again. Only implemented for features layer data
    topMenuState.set('clear-menu-state'); //need to change the state in order to rechange it 
    topMenuState.set(questionLayer + '-clicked'); // 
}

const handleLayerMetadataWizardComplete = async () => {

    await storeGardenData();  
    await updateTaskPanel();

    // top menu state has already been set in the wizard

    // *** preferred method:
    // *** if there are already menu items and the user has selected yes, display these and 
    // *** set the sparrows_drawn state, otherwise hide them by set a flag in the feature which makes them invisible
    // *** the annoying thing is that this requires hard coding both a menu state change and a map function 
    // *** to an answer when, without this, it is excellent that the layer metadata can be defined in JSON

}

export const showFeatureMetadataWizard = () => {

    // *** Do not confuse the feature layer metadata with FeatureMetadata only used for gpap patches atm
    
    if(highlightedFeature) {
        topMenuState.set('describe-' + currentLayer + '-highlighted');
        featureMetadataManager.showMetadataWizard(highlightedFeature);
    }
}

const handleFeatureMetadataWizardComplete = () => {

    topMenuState.set(currentLayer + '-described'); 

    if(highlightedFeature && editMode === 'describe-new') {

        // in the case where we are describing a new gpap, we should describe all created gpaps of this type at the same time
        // and take the user back to the gpap menu for creating a new one

        const metadata = highlightedFeature.get('metadata');

        const gpapFeaturesWithoutMetadata = gardenSource.getFeatures().filter(feature => 
            feature.get('layer') === currentLayer && !feature.get('metadata')
        );

        gpapFeaturesWithoutMetadata.forEach(feature => {
            feature.set('metadata', metadata);
        });

        topMenuState.set('new-' + currentLayer + '-described'); 
        clearHighlight();
        clearModes(); // make sure shapes are no longer selected or selectable
    }

    storeVersion();
}



/*************************/
/* MODEL RESULT HANDLING */
/*************************/

const calculateMeanSuitabilityPercent = (features) => {

    let totalSuitability = 0;
    features.forEach(feature => {
        totalSuitability += feature.get('suitability');
    });

    return Math.round(100 * totalSuitability / features.length);
}

const calculateMinutesSaved = (features) => {

    let totalMinutesSaved = 0;
    features.forEach(feature => {
        totalMinutesSaved += feature.get('minutes_saved');
    });

    return totalMinutesSaved;
}

const getLifeSavedString = (minutesSaved) => {
    let lifeSavedString = '';
    const MINUTES_IN_DAY = 1440; // 24 hours * 60 minutes
    
    if (minutesSaved < MINUTES_IN_DAY) { // Less than 1 day
        const hours = Math.floor(minutesSaved / 60);
        const minutes = Math.abs(Math.round(minutesSaved % 60));
        lifeSavedString = `${Math.abs(hours).toString().padStart(2, '0')}h:${minutes.toString().padStart(2, '0')}m`;
    } else {
        let decimalPoints = 0;
        if(minutesSaved < 14400.0) { // Less than 10 days
            decimalPoints = 1;
        }
        const days = (minutesSaved / MINUTES_IN_DAY).toFixed(decimalPoints);
        lifeSavedString = `${days} days`;
    }
    return lifeSavedString;
}

const updateResultSource = (event) => {

    console.log('updating result source', event);

    const model = event.model;
    const type = event.type;

    resultsStatus[model] = type; // in order to have the menu status for whenever we display the model results 

    // clear up the old vector source, in order to avoid memory leaks
    // do this whatever the event as, if model ran successful, we will replace it
    if (resultsSources[model]) {
        const oldSource = resultsSources[model].getSource();
        if (oldSource) {
            oldSource.clear();
        }
        resultsSources[model] = null; // clear the map
    }

    modelCoefficients[model] = null; // clear these in case the model has changed

    if(type === 'modelCompleted') {
       
        const resultsMap = event.map;

        if(resultsMap && resultsMap.modelCoefficients) {
            modelCoefficients[model] = resultsMap.modelCoefficients;
        }

        if(resultsMap && resultsMap.features && resultsMap.features.length > 0) { 

            const features = new GeoJSON().readFeatures(resultsMap);

            const vectorSource = new VectorSource({
                features: features,
            });

            resultsSources[model] = new ClusterSource({
                distance: 50,
                minDistance: 0, // dont set this or you get an offset from the center for the clustered point
                source: vectorSource,
            });

            // calc the overall score here (dont use the one calculated in the back end)
            let overallScore = 0;
            let overallScoreString = '';
            if (model.includes('human-life-saved')) {
                overallScore = calculateMinutesSaved(features);
                overallScoreString = getTimeStringFromMinutes(Math.abs(overallScore));
            }
            else {
                overallScore = Math.abs(calculateMeanSuitabilityPercent(features));
                overallScoreString = overallScore.toString();
            }

            topMenuDynamicData[model + '.change-direction'] = (overallScore < 0 ? 'decrease' : 'increase'); //only used by impact models
            topMenuDynamicData[model + '.overall-score'] = overallScoreString;
        }
        else {

            // no map data available, which means the model has not got suitable habitats (just water or buildings?)
            resultsSources[model] = null; // clear the map
            topMenuDynamicData[model + '.change-direction'] = 'increase'
            topMenuDynamicData[model + '.overall-score'] = 0;
        }
    }

    if(currentModel === model) {
        displayResults(model);
    }

}

const getSparrowSuitabilityResultsStyle = (features, model) => {

    const suitabilityPercent = calculateMeanSuitabilityPercent(features); //round to the nearest integer
    let suitabilityId = 1;
    let plusSign = '';

    switch(model) {
        case 'sparrow-suitability':
            suitabilityId = Math.floor(suitabilityPercent / 10.0) + 1; // + 1 so that 0-9 is 1, 10-19 is 2 etc
            break;
        case 'sparrow-suitability-impact':
            const thresholds = [-70, -50, -30, -10, 0, 10, 30, 50, 70, 100];
            suitabilityId = thresholds.findIndex(threshold => suitabilityPercent < threshold) + 1; 
            if(suitabilityPercent > 0 )
                plusSign = '+';
            break;
    }
    if(suitabilityId > 10) {
        suitabilityId = 10; //the very rare case of 100% suitability
    }

    let style = resultsStyleCache[model + '-' + suitabilityPercent]; // cache speeds things up but watch out for caching things that are actually different (i.e. using the wrong key)
    if (!style) {

        const iconFile = `/sparrow-suitability/sparrow${suitabilityId}.png`;
        style = new Style({
            image: new Icon({
                src: iconFile,
                scale: 1, // Adjust the scale as needed
            }),
            text: new Text({
                text: plusSign + suitabilityPercent.toString() + '%',
                font: 'bold 14px Calibri,sans-serif',
                fill: new Fill({
                    color: '#000',
                }),
                offsetY: -2,
                offsetX: -1,
            }),
        });

        resultsStyleCache[model + '-' + suitabilityPercent] = style;
    }

    return style;
}

const getHumanLifeSavedResultsStyle = (features, model) => {

    const minutesSaved = calculateMinutesSaved(features);
    const lifeSavedString = getLifeSavedString(minutesSaved); //round to the nearest integer
    let sign = '';
    let iconFile = `/human-life-saved/human-neutral.png`;
    if (model.includes('-impact')) {
        sign = '+';
        if(minutesSaved < 0) {
            sign = '-';
            iconFile = `/human-life-saved/human-sad.png`;
        }
        if (minutesSaved > 0) {
            iconFile = `/human-life-saved/human-happy.png`;
        }
    }
    else {
        // iconFile = `/human-life-saved/human-sad.png`;
        if(minutesSaved > 0) {
            iconFile = `/human-life-saved/human-happy.png`;
        }
    }

    let textColour = '#FFF';
    if(minutesSaved < 0) {
        textColour = '#FF5C00';
    }
    else if(minutesSaved > 0) {
        textColour = '#39FF14';
    }

    // note no need for a cache as there are so few icons
    
    const style = new Style({
        image: new Icon({
            src: iconFile,
            scale: 1, // Adjust the scale as needed
        }),
        text: new Text({
            text: sign + lifeSavedString,
            font: 'bold 15px "LCD",sans-serif', // 'bold 14px Calibri,sans-serif', 
            fill: new Fill({
                color: textColour, // '#39FF14',
            }),
            offsetY: 9,
            offsetX: 0,
        }),
    });

    return style;
}

const resultsStyleCache = {};
export const displayResults = (model) => {

    console.log("displayResults", model);

    currentModel = model;

    // display the menu
    switch(resultsStatus[model]) {
        case 'modelStarted':
            topMenuState.set(model + '-model-calculating'); // show the loading message
            break;
        case 'modelFailed':
            topMenuState.set(model + '-model-failed'); // show the failed message
            break;
        case 'modelCompleted':
            topMenuState.set(model + '-model-data-available'); // show the data
            break;
        default:
            topMenuState.set(model + '-model-not-run'); // show the not run message
    }
    
    // display the map
    if(resultsSources[model]) {

        resultsLayer.setSource(resultsSources[model]);
            
        // ** TODO the style will need to change depending on the model
        // probably these should be functions
        resultsLayer.setStyle(function (feature) {

            let features = feature.get('features');
            let style = null;
            const modelBase = model.replace('-impact', '');
            switch(modelBase) {
                case 'sparrow-suitability':
                    style = getSparrowSuitabilityResultsStyle(features, model);
                    break;
                case 'human-life-saved':
                    style = getHumanLifeSavedResultsStyle(features, model);
                    break;
            }

            return style;
        });
    }
}


/* 2024-09-30 The following two functions have moved from the page
 * as they now share a button and depend on map version
 */
export const displayModelResults = (model) => {
    
    if(gardenVersion !== 'plan') {
        displayResults(model);
    }
    else {
        displayResults(model + '-impact');
    }
}

export const runModels = async () => {

    // this patch existence check is only necessary so that there isnt an error message 
    // in the back end when the models run without data
    const features = gardenSource.getFeatures();
    const patchFeatures = features.filter(feature => feature.get('layer') === 'patch');
    const describedPatchFeatures = patchFeatures.filter(feature => feature.get('type') !== 'unknown');
    const existingFeatures = describedPatchFeatures.filter(feature => feature.get('garden-version') === 'existing');

    if(existingFeatures.length > 0) {
     
        let mapUpdatedAt = null;
        let modelList = [];
        if(gardenVersion !== 'plan') {
            mapUpdatedAt = updatedAt['existing']; // dont rerun the model if the existing map hasnt changed
            modelList = ['sparrow-suitability', 'human-life-saved']; 
        }
        else {
            mapUpdatedAt = updatedAt['map']; //run the model if anything about the map has changed
            modelList = ['sparrow-suitability-impact', 'human-life-saved-impact']; 
        }
        modelManager.runModels(modelList, mapUpdatedAt); 
    }
}


/******************/
/* PLAN HANDLING */
/*****************/

function createPlan() {

    // remove all existing plan features
    const planFeatures = gardenSource.getFeatures().filter(feature => feature.get('garden-version') === 'plan');
    planFeatures.forEach(feature => gardenSource.removeFeature(feature));

    // clone all existing features and set the garden-version to plan
    const existingFeatures = gardenSource.getFeatures().filter(feature => feature.get('garden-version') === 'existing');
    const newFeatures = existingFeatures.map(feature => {
        const newFeature = feature.clone();
        newFeature.set('garden-version', 'plan');
        newFeature.setId(feature.getId().replace('existing', 'plan'));
        return newFeature;
    });
    newFeatures.forEach(feature => gardenSource.addFeature(feature));

    storeVersion();

    layerMetadataManager.createPlan();
}

function setGardenVersion(version) {

    gardenVersion = version;
    setSetting('garden-version', gardenVersion);

    gardenSource.changed(); // update the styling on the layer
}

/* redundant
async function updatePlanFlashButtons() {

    // called from +Page.svelte on button press

    // this is entirely about the temporary flashing buttons
    // cannot temporarily set in updatePlanPanel as they may not be reset
    // before we come back to this function (and therefore wont flash)

    planFlashButtons = [];

    if(gardenVersion !== 'plan') { 

        const planUpdatedAt = updatedAt['plan'];
        if( !planUpdatedAt ) { 

            let mapCoverage = getMapCoverage(true); // get all the patches including unknown ones
            if(mapCoverage < 999) { //99.9% - floating point rounding means that adding patch areas may not make 100%
                // the flashing buttons will be set when the user clicks the Plan button
                planFlashButtons = ['describe-garden', 'patches', 'tidy-patches'];
                if(mapCoverage < 800) {
                    planFlashButtons = ['describe-garden', 'patches'];
                }
            }
            else {
                // looks like we are full, but some of those patches may not be described
                //check that the patches are are drawn but not described
                mapCoverage = getMapCoverage(false); // get all the patches excluding unknown ones
                if(mapCoverage < 999) { 
                    planFlashButtons = ['describe-garden', 'patches', 'change-or-describe-patch', 'describe-patch'];
                }
            }
        }
    }
    // console.log(planFlashButtons);
}
*/

export function initialisePlanning() {

    /* redundant 
    updatePlanFlashButtons();
    checkTopFlashingButtons(); 
    */
}

export async function startPlanning(forceCreate) {

    currentLayer = 'patch'; // this is the default layer for the plan panel (but also a horrible hack to make sure that the updateAt is updated in the storeVersion function)

    setGardenVersion('plan'); // do this before createPlan, so that the updated-at is set correctly

    // cant do the following: if plan has been created and deleted keep it in that state
    // const planFeatures = gardenSource.getFeatures().filter(feature => feature.get('garden-version') === 'plan');
    // if(planFeatures.length < 1) {
    // if forcing a recreate or there has never been a plan, create one
    if( forceCreate || !updatedAt['plan']) {
        createPlan();
    }

    gardenSource.changed(); // update the styling on the layer, to show the plan rather than existing

    await initialiseMenuState();  // note that store version in createPlan may also have done this, if we need to save some cycles

    topMenuState.set('plan-garden-open'); // call this to make sure we end up on the plan panel

    /* redundant
    // clear those horrible plan flashing buttons
    planFlashButtons = [];
    checkTopFlashingButtons();
    */

    await updateTaskPanel();

    logEvent('planning_started');
}

export async function stopPlanning() {

    setGardenVersion('existing');

    gardenSource.changed(); // update the styling on the layer, to show the existing rather than the plan
  
    await initialiseMenuState();

    topMenuState.set('plan-garden-open'); // call this to make sure we end up on the plan panel

    await updateTaskPanel();

    logEvent('planning_stopped');
}

export function resetPlan() {

    logEvent('plan_reset');

    startPlanning(true);
}

export function patchHelpViewed(){

    runProgressMarkerTimer('viewed-patch-help', 5000); // delay to make sure the user has had time to read the help
}

export function showTutorial() {

    runProgressMarkerTimer('watched-tutorial', 60000); // backup autocomplete to avoid stuck Prolific workers
    videoTutorial.show();

    topMenuState.set('clear-menu-state'); //need to change the state in order to rechange it TODO could do this always in page
    topMenuState.set('tutorial-clicked'); 
}

async function handleTutorialClosed() {
    await updateTaskPanel();
}

export const clearHighlight = () => {

    highlightedFeature = null;
    gardenSource.changed(); // update the styling on the entire layer

    topMenuState.set('no-patch-highlighted'); 
    gpapLayers.forEach(gpapLayer => {
        topMenuState.set('no-' + gpapLayer.id + '-highlighted'); 
    });
}

const clearSelectedCorner = () => {

    selectedRing = -1;
    selectedCorner = -1;

    topMenuState.set('clear-menu-state'); //need to change the state in order to rechange it TODO could do this always in page
    topMenuState.set('boundary-corner-deselected');
    topMenuState.set('patch-corner-deselected');
    gpapLayers.forEach(gpapLayer => {
        topMenuState.set(gpapLayer.id + '-corner-deselected');
    });
}

export const clearModes = () => {

    mapMessage.show('');

    // clear results
    currentModel = null;
    resultsLayer.setSource(null);

    // clear interactions
    if(drawInteraction) {
        map.removeInteraction(drawInteraction);
        drawInteraction = null;
    }

    if(modifyInteraction) {
        map.removeInteraction(snapInteraction);
        map.removeInteraction(modifyInteraction);
        modifyInteraction = null;
    }

    if(selectInteraction) {
        map.removeInteraction(selectInteraction);
        selectInteraction = null;
    }

    clearSelectedCorner();

    totalDrawCoordinates = 0;
    editMode = 'none';
    cornerMethod = null;
    editing = false;

}

onMount(() => {

    initialise();

    eventBus.subscribe(event => {
        if (event !== null) {
            updateResultSource(event);
        }
    });

});

</script>


<div id='map' 
    class="bg-grey-600 flex flex-grow relative h-full" 
    class:cursor-pen={drawInteraction}
    role="presentation">

{#if gardenVersion === 'plan'}
    <div class="absolute bottom-[8px] left-[8px] sm:bottom-auto sm:left-auto sm:top-[8px] sm:right-[8px] px-[4px] py-[1.2px] rounded-sm bg-white text-red-700 text-sm font-medium z-30">
        PLANNING CHANGES
    </div>
{/if}   
    <ModelMapPopup {map} model={currentModel} modelCoefficients={modelCoefficients}/>
    <MapMessage bind:this={mapMessage} />
    <ButtonCornerCross {cornerMethod} />
    <GpsSummary {cornerMethod} {lonLatPosition} {accuracy}/>
    <ModelManager bind:this={modelManager} />
    <LayerMetadataManager bind:this={layerMetadataManager} on:metadataWizardComplete={handleLayerMetadataWizardComplete} />
    <FeatureMetadataManager bind:this={featureMetadataManager} on:metadataWizardComplete={handleFeatureMetadataWizardComplete} />
    <VideoTutorial bind:this={videoTutorial} on:tutorialClosed={handleTutorialClosed}/>
    <ZoomButtons mapView={mapView} vectorSource={gardenSource} /> 
    <TaskPanel bind:this={taskPanel} gardenSource={gardenSource} gardenVersion={gardenVersion} layerMetadataManager={layerMetadataManager}/>
</div>

