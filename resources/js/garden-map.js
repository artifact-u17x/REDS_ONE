import pako from 'pako'; 
import Map from 'ol/Map.js';
import {Google, Vector as VectorSource, Cluster as ClusterSource} from 'ol/source.js';
import {Tile as TileLayer, Vector as VectorLayer} from 'ol/layer.js';
import View from 'ol/View.js';
import Feature from 'ol/Feature.js';
import GeoJSON from 'ol/format/GeoJSON.js';
import {Style, Fill, Stroke, Circle, RegularShape, Text, Icon} from 'ol/style';
import * as olExtent from 'ol/extent';
import {Control, defaults as defaultControls} from 'ol/control.js';
import FullScreen from 'ol/control/FullScreen.js';
import ScaleLine from 'ol/control/ScaleLine.js';

/*
import VectorTileLayer from 'ol/layer/VectorTile.js';
import VectorTileSource from 'ol/source/VectorTile.js';
import TopoJSON from 'ol/format/TopoJSON.js';
import TileJSON from 'ol/source/TileJSON.js';
import TileGrid from 'ol/tilegrid/TileGrid.js';
import MVT from 'ol/format/MVT.js';
import ImageTileSource from 'ol/source/TileImage.js';
*/

import WMTSCapabilities from 'ol/format/WMTSCapabilities.js';
import WMTS, {optionsFromCapabilities} from 'ol/source/WMTS.js';

import proj4 from 'proj4';
import { register } from 'ol/proj/proj4.js';
import { transformExtent } from 'ol/proj.js';

import { fromLonLat } from 'ol/proj.js';
import {DragPan, MouseWheelZoom, defaults} from 'ol/interaction.js';
import {platformModifierKeyOnly} from 'ol/events/condition.js';

import { boundaryColour, unknownFeatureColour, getPatchColour, getPatchText} from '../../shared/PatchTypeData';
import * as MapperFunctions from '../../shared/MapperFunctions';
import gpapLayers from '../../shared/GpapLayers.json';


let map = null;
let mapView = null;
let mapData = null;
let basemapLayer = null;
let buildingsData = null;
let resultData = null;
let baseSource = null;
let osSource = null;
let osmSource = null;
let vectorSource = null;
let buildingsSource = null;
let resultsSource = null;
let mapApiKey = '';
let model = null;
let info = null;
let currentFeature = null;
const resultsStyleCache = {};

function getGpapLayerFromShapeLayer(shapeLayer) {

    return gpapLayers.find(layer => layer.id === shapeLayer);
}

function getFeatureColour(feature) {

    let colour = boundaryColour;
    const layer = feature.get('layer');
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

    const layer = feature.get('layer');

    const showExisting = document.getElementById('existing-checkbox').checked;
    const showPlan = document.getElementById('plan-checkbox').checked;

    let colour = getFeatureColour(feature);
    let lineWidth = 2;
    let fillColour = MapperFunctions.hexToRgba(colour, 0.25);

    let fill = new Fill({
        color: fillColour
    });

    let lineDash = null; 
    if (layer !== 'boundary' && layer !== 'patch') {
        const showGpap = document.getElementById(`${layer}-checkbox`).checked;
        if(!showGpap) {
            return null;
        }
        lineWidth = 4;
        lineDash = [10, 10] ;
    }

    if (feature.get('garden-version') === 'plan') {
        if(!showPlan) {
            return null;
        }
        lineWidth = 2;
        lineDash = [3, 7] ;
    }

    if (feature.get('garden-version') === 'existing') {
        if(!showExisting) {
            return null;
        }
    }

    return new Style({
        fill: fill,
        stroke: new Stroke({
            color: colour,
            width: lineWidth,
            lineDash: lineDash,
        }),
        // image: getPointImage(colour),
    });
}

function getBuildingsStyle(feature) {
    
    const showBuildings = document.getElementById('os-buildings-checkbox').checked;
    if(!showBuildings) {
        return null;
    }

    const colour = '#FF0000'; // Red color for buildings
    const lineWidth = 2; // Thicker line for building outlines
    const lineDash = [10, 5]; // Dashed line
    const fillColour = MapperFunctions.hexToRgba(colour, 0.5); // Semi-transparent fill for buildings

    const fill = new Fill({
        color: fillColour
    });

    const stroke = new Stroke({
        color: '#FFFF00', // Bright yellow for the border
        width: lineWidth,
        lineDash: lineDash
    });

    return new Style({
        fill: fill,
        stroke: stroke,
        zIndex: 10 // Ensure it appears on top of other features
    });

}


function updateLayerVisibility() {

    map.updateSize();

    const showBaseMap = document.getElementById('base-map-checkbox').checked;
    basemapLayer.setSource( showBaseMap ? baseSource : null );

    // remove the google furniture
    const googleLogoControl = map.getControls().getArray().find(ctrl => ctrl instanceof GoogleLogoControl);
    if (showBaseMap && !googleLogoControl) {
        map.addControl(new GoogleLogoControl());
    } else if (!showBaseMap && googleLogoControl) {
        map.removeControl(googleLogoControl);
    }

    const showOnGoogleMapsButton = document.getElementById('showOnGoogleMapsButton');
    if(showOnGoogleMapsButton) {
        if (!showBaseMap) {
            showOnGoogleMapsButton.style.setProperty('bottom', '0.5em', 'important');
        } else {
            showOnGoogleMapsButton.style.setProperty('bottom', '2.2em', 'important');
        }
    }

    const showScaleLine = document.getElementById('scale-line-checkbox').checked;
    const scaleLineControl = map.getControls().getArray().find(ctrl => ctrl instanceof ScaleLine);
    if (showScaleLine && !scaleLineControl) {
        map.addControl(new ScaleLine());
    } else if (!showScaleLine && scaleLineControl) {
        map.removeControl(scaleLineControl);
    }
    

    const showExisting = document.getElementById('existing-checkbox').checked;
    const showPlan = document.getElementById('plan-checkbox').checked;
    gpapLayers.forEach(layer => {
        layer.show = document.getElementById(`${layer.id}-checkbox`).checked;
    });

    vectorSource.getFeatures().forEach(feature => {
        const layer = feature.get('layer');
        const version = feature.get('garden-version');

        let visible = false;
        const gpapLayer = getGpapLayerFromShapeLayer(layer);
        if (gpapLayer && gpapLayer.show) {
            visible = true;
        }
        else if (version === 'existing' && showExisting) {
            visible = true;
        } 
        else if (version === 'plan' && showPlan) {
            visible = true;
        }

        feature.setStyle(visible ? getFeatureStyle(feature) : null);
    });

    buildingsSource.getFeatures().forEach(feature => {
        const showBuildings = document.getElementById('os-buildings-checkbox').checked;
        feature.setStyle(showBuildings ? getBuildingsStyle(feature) : null);
    });
    
}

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

        const iconFile = `/model-icons/sparrow-suitability/sparrow${suitabilityId}.png`;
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
    let iconFile = `/model-icons/human-life-saved/human-neutral.png`;
    if (model.includes('-impact')) {
        sign = '+';
        if(minutesSaved < 0) {
            sign = '-';
            iconFile = `/model-icons/human-life-saved/human-sad.png`;
        }
        if (minutesSaved > 0) {
            iconFile = `/model-icons/human-life-saved/human-happy.png`;
        }
    }
    else {
        // iconFile = `/human-life-saved/human-sad.png`;
        if(minutesSaved > 0) {
            iconFile = `/model-icons/human-life-saved/human-happy.png`;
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


function getResultsStyle(feature) {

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
}

const initialiseVectorSource = () => {
    vectorSource = new VectorSource({
        wrapX: false,
        features: new GeoJSON().readFeatures(mapData),
    });
}

const initialiseBuildingsSource = () => {
    buildingsSource = new VectorSource({
        wrapX: false,
        features: new GeoJSON().readFeatures(buildingsData),
    });
}

const initialiseResultSource = () => {
    
    if(resultData) {
        const features = new GeoJSON().readFeatures(resultData);

        const vectorSource = new VectorSource({
            features: features,
        });

        resultsSource = new ClusterSource({
            distance: 50,
            minDistance: 0, // dont set this or you get an offset from the center for the clustered point
            source: vectorSource,
        });
    }
}

const initialiseOSSource = () => {

    // Register EPSG:27700
    proj4.defs('EPSG:27700', '+proj=tmerc +lat_0=49 +lon_0=-2 +k=0.9996012717 +x_0=400000 +y_0=-100000 +ellps=airy +datum=OSGB36 +units=m +no_defs');
    register(proj4);

    //var url = 'https://api.os.uk/maps/vector/v1/vts';
    var key = 'ur2oJewPOTT16sYGvrF0nHwILiJjTRVX';

    var url = 'https://api.os.uk/maps/raster/v1/wmts?service=wmts&request=GetCapabilities&key=' + key;
    fetch(url)
        .then(response => response.text())
        .then(text => {
            // OpenLayers allows us to get the service information directly from the GetCapabilites document instead of hard coding it.
            var parser = new WMTSCapabilities();
            var result = parser.read(text);

            var options = optionsFromCapabilities(result, {
                layer: 'Outdoor_3857'
            });
            if(!options) {
                message.classList.add("warning");
                message.textContent = 'Failed to find the selected mapping style! Try selecting an alternative mapping style.';
                instructions.classList.remove("hidden");
                return;
            }
            // Set correct attribution for the data layer.
            options.attributions = '&copy; <a href="http://www.ordnancesurvey.co.uk/">Ordnance Survey</a>';

            osSource = new WMTS(options);
            
            // Error handling should the tiles fail to load. This can be extended to catch specific errors.
            osSource.on('tileloaderror', function(event) {
                message.classList.add("warning");
                message.textContent = 'Could not load a map tile. You may be attempting to access Premium data with an API key that only has access to OS OpenData.';
                instructions.classList.remove("hidden");
            });
            
            // Set up the view options, center of map, zoom level and projection information
            var viewOptions = {
                projection: options.projection,
                //center: [-121099, 7161610],
                resolutions: options.tileGrid.getResolutions(),
                zoom: 8
            };
            
            // If we are using a layer in British National Grid (EPSG:27700), then tranform the center point from
            // EPSG:3857 into BNG, and adjust the zoom level.
            /*
            if(options.projection === bng) {
                var point = new Point(viewOptions.center);
                point.transform('EPSG:3857', bng);
                viewOptions.center = point.getCoordinates();
                viewOptions.zoom = 3;
            }
                */
            initialiseMap();
            checkMapPanExtent(true); // set the pan extent
            zoomToBoundary(); // fit the view to the boundary extent  

        });
    
}


const initialiseBaseSource = () => {

    baseSource =  new Google({
        key: mapApiKey,
        scale: 'scaleFactor2x',
        highDpi: true,
        mapType: 'satellite',
        language: 'en-GB',
        region: 'GB'
    });

    baseSource.on('change', () => {
        if (baseSource.getState() === 'error') {
            console.log(baseSource.getError());
        }
    });
}

class GoogleLogoControl extends Control {
    constructor() {
        const element = document.createElement('img');
        const classNames = ['pointer-events-none', 'absolute', 'bottom-[.5em]', 'left-[.5em]'];
        element.classList.add(...classNames);
        element.src = '/images/GoogleMaps_Logo_WithDarkOutline_1x.png';
        super({
            element: element,
      });
    }
}

const initialiseOSMSource = () => {

    // with map tiler we can display all kinds of base maps
    // including OSM and openOS  https://cloud.maptiler.com/maps/

    const key = 'LqYecXsxfjGZbvpeXNas';

    const attributions =
        '<a href="https://www.maptiler.com/copyright/" target="_blank">&copy; MapTiler</a> ' +
        '<a href="https://www.openstreetmap.org/copyright" target="_blank">&copy; OpenStreetMap contributors</a>';

    osmSource = new TileJSON({
        //attributions: attributions,
        url: 'https://api.maptiler.com/maps/streets-v2/tiles.json?key=' + key,
        tileSize: 512,
        crossOrigin: 'anonymous'
        //maxZoom: 20,
    });

    /*
    osmSource.on('change', () => {
        if (osmSource.getState() === 'error') {
            console.log(osmSource.getError());
        }
    });
    */
}

const initialiseMap = () => {

    basemapLayer = new TileLayer({
        source: baseSource,
        visible: true,
        zIndex: 0,
    });
    
    mapView = new View({
        projection: 'EPSG:3857', // Main projection of your map
        center: [0, 0],
        zoom: 2,
        enableRotation: false
    });

    map = new Map({
        target: 'map',
        layers: [
            //new TileLayer({
            //    source: osmSource
            //}),
            //new TileLayer({
            //    source: osSource
            //}),
            basemapLayer,
            new VectorLayer({
                source: buildingsSource,
                style: getBuildingsStyle
            }),
            new VectorLayer({
                source: vectorSource,
                style: getFeatureStyle,
                renderOrder: function(feature1, feature2) {
                    
                    // Define the order for the layers
                    const layerOrder = {
                        'boundary': 1,
                        'patch': 2,
                    };

                    // add each gpap to layerOrder starting at 3
                    gpapLayers.forEach((layer, index) => {
                        layerOrder[layer.id] = index + 3;
                    });

                    // Define the order for the garden-version
                    const versionOrder = {
                        'existing': 1,
                        'plan': 2
                    };

                    // Get the layer and version order for each feature
                    const layerOrder1 = layerOrder[feature1.get('layer')] || 0;
                    const layerOrder2 = layerOrder[feature2.get('layer')] || 0;
                    const versionOrder1 = versionOrder[feature1.get('garden-version')] || 0;
                    const versionOrder2 = versionOrder[feature2.get('garden-version')] || 0;

                    // Compare the layer order first
                    if (layerOrder1 !== layerOrder2) {
                        return layerOrder1 - layerOrder2;
                    }

                    // If the layer order is the same, compare the version order
                    if (versionOrder1 !== versionOrder2) {
                        return versionOrder1 - versionOrder2;
                    }

                    // If both layer and version order are the same, use the feature order
                    return feature1.get('order') - feature2.get('order');
                }
            }),
            new VectorLayer({
                source: resultsSource,
                style: getResultsStyle
            }),
        ],
        view: mapView,
        controls: defaultControls({zoom: true, rotate: false, attribution: true}).extend([new GoogleLogoControl(), new FullScreen(), new ScaleLine()]),
    });

    map.on('pointermove', function (evt) {
        if (evt.dragging) {
          info.style.visibility = 'hidden';
          currentFeature = undefined;
          return;
        }
        const pixel = map.getEventPixel(evt.originalEvent);
        displayFeatureInfo(pixel, evt.originalEvent.target);
    });
      
    map.on('click', function (evt) {
        displayFeatureInfo(evt.pixel, evt.originalEvent.target);
    });
      
    map.getTargetElement().addEventListener('pointerleave', function () {
        currentFeature = undefined;
        info.style.visibility = 'hidden';
    });
};

const checkMapPanExtent = () => {
    
    // if there is a boundary, set the extent for the boundary layer only
    // but not every time a feature is added or removed

    const features = vectorSource.getFeatures();
    if (features.length > 0) {
      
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

}

const zoomToBoundary = () => {

    const extent = vectorSource.getExtent();
    if(extent && !olExtent.isEmpty(extent)) {
        mapView.fit(extent, {padding: [50, 50, 50, 50]});
    }
}

const displayFeatureInfo = (pixel, target) => {

    const feature = target.closest('.ol-control')
        ? undefined
        : map.forEachFeatureAtPixel(pixel, function (feature) {
            return feature;
        });


    let hideInfo = true;
    if (feature ) { 
        let infoContents;

        let area = 0;
        if (feature.getGeometry().getType() === 'Polygon' || feature.getGeometry().getType() === 'MultiPolygon') {
            area = feature.getGeometry().getArea();
        }
        const metadata = feature.get('metadata');
        if(metadata && metadata.length > 0) {

            infoContents = metadata.map(question => {
                return `
                    <p><span class="font-bold text-sm">${question.question}</span>
                    <span class="text-pink-300 text-sm italic">${question.selected_option.label}</span></p>
                `;
            }).join('');

        }
        else {
            const type = feature.get('type');
            if(type && type !== 'boundary') {
                infoContents = "Type: " + type;    
            }
        }

        if(infoContents) {

            infoContents = infoContents + `<br>Area: ${area.toFixed(5)} m<sup>2</sup>`;

            const mapRect = map.getTargetElement().getBoundingClientRect();
            info.style.left = (pixel[0] + mapRect.left) + 'px';
            info.style.top = (pixel[1] + mapRect.top) + 'px';
            if (feature !== currentFeature) {
                info.style.visibility = 'visible';
                info.innerHTML = infoContents;
            }
            hideInfo = false;
        }

    } 

    if(hideInfo) {
        info.style.visibility = 'hidden';
    }
    
    currentFeature = feature;
};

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
 
    let mapData = null;
    if(mapDataJSON) {
        const compressedMapData = decodeBase64(mapDataJSON);
        const decompressedMapData = pako.ungzip(compressedMapData, { to: 'string' });
        mapData = JSON.parse(decompressedMapData); //for consistency with the garden map, store as an object not a string 
    }
    return mapData;
}

document.addEventListener('DOMContentLoaded', function() {

    const mapElement = document.getElementById("map");
    if (mapElement) {

        mapData = JSON.parse(mapElement.getAttribute('data-map-data'));
        buildingsData = JSON.parse(mapElement.getAttribute('data-buildings-data'));   // for OS buildings
        resultData = decompressMapData(mapElement.getAttribute('data-result-data'));

        mapApiKey = mapElement.getAttribute('data-map-api-key');
        model = mapElement.getAttribute('data-model');

        info = document.getElementById('map_info');

        initialiseVectorSource();
        initialiseBuildingsSource(); 
        initialiseResultSource();
        initialiseBaseSource();
        //initialiseOSSource(); // to turn on OS map, comment out the above line and the three lines below
        //initialiseOSMSource();
        
        
        initialiseMap();
        checkMapPanExtent(true); // set the pan extent
        zoomToBoundary(); // fit the view to the boundary extent 
        

        const visibilitySwitches = ['Base Map', 'Scale Line', 'existing', 'plan', 'OS Buildings'];
        gpapLayers.forEach(layer => {
            visibilitySwitches.push(layer.id);
        });

        visibilitySwitches.forEach(type => {
            
            const checkboxId = type.toLowerCase().replace(/\s+/g, '-') + '-checkbox';
            const savedState = localStorage.getItem(checkboxId); // Get saved state from localStorage

            const label = document.createElement('label');
            label.className = 'text-gray-700 text-sm mr-3 inline-flex items-center';
            label.innerHTML = `<input type="checkbox" id="${checkboxId}" checked class=" mr-1 text-gray-700 h-4 w-4 rounded-sm focus:outline-none focus:ring-0"> ${type.charAt(0).toUpperCase() + type.slice(1)}`;
            document.getElementById('visibility_switches').appendChild(label);

            const checkbox = document.getElementById(checkboxId);
            checkbox.checked = savedState === null ? true : savedState === 'true';

            checkbox.addEventListener('change', function() {
                localStorage.setItem(checkboxId, checkbox.checked);
                updateLayerVisibility();
            })
        });

        updateLayerVisibility();
    }

});


