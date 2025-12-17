import * as jstsGeom from 'jsts/org/locationtech/jts/geom';
import IsValidOp from 'jsts/org/locationtech/jts/operation/valid/IsValidOp';
import UnionOp from 'jsts/org/locationtech/jts/operation/union/UnionOp';
import BufferOp from 'jsts/org/locationtech/jts/operation/buffer/BufferOp';
import OverlayOp from 'jsts/org/locationtech/jts/operation/overlay/OverlayOp';
import RelateOp from 'jsts/org/locationtech/jts/operation/relate/RelateOp';
import TopologyPreservingSimplifier from 'jsts/org/locationtech/jts/simplify/TopologyPreservingSimplifier';
import GeoJsonWriter from 'jsts/org/locationtech/jts/io/GeoJSONWriter';
import GeoJsonReader from 'jsts/org/locationtech/jts/io/GeoJSONReader';
import OL3Parser from 'jsts/org/locationtech/jts/io/OL3Parser';

import {Point, LineString, LinearRing, Polygon, MultiPoint, MultiLineString, MultiPolygon} from 'ol/geom';
import ClipperLib from 'js-clipper';

import * as simplepolygon from 'simplepolygon';

const simplifyGeometry = (jstsGeometry, toleranceFactor = 50) => {

    // this removes points from the polygon
    // not to be confused with the concept of a simple polygon (which can still have lots of points)

    let tolerance = Math.sqrt(jstsGeometry.getArea()) / toleranceFactor; // tolerance is sqrt of the area divided by 200 ie 1m would give tolerance of 5mm - this approximately decimates the number of points
    const simplifier = new TopologyPreservingSimplifier(jstsGeometry);
    simplifier.setDistanceTolerance(tolerance);
    const simplified = simplifier.getResultGeometry();

    return simplified;
}

const adjustDuplicateCoordinates = (coordinates) => {

    const adjustedCoordinates = [];
    const coordSet = new Set();

    for (let i = 0; i < coordinates.length; i++) {
        const coord = coordinates[i];
        let adjustedCoord = [...coord];
        if (i < coordinates.length - 1) { // Not the last coordinate
            while (coordSet.has(JSON.stringify(adjustedCoord))) {
                adjustedCoord[0] += 0.00001; // Add 1mm to the x-coordinate and check again
            }
            coordSet.add(JSON.stringify(adjustedCoord));
        }
        adjustedCoordinates.push(adjustedCoord);
    }

    return adjustedCoordinates;
}

export const removeExcessCoordinates = (geometry) => {

    let jstsParser = initialiseJstsParser();
    let jstsGeometry = jstsParser.read(geometry);

    //simplify all the geometries to start with
    const cleaned = simplifyGeometry(jstsGeometry); 

    return jstsParser.write(cleaned);
}

export const bufferGeometry = (geometry, buffer) => {

    let jstsParser = initialiseJstsParser();
    let jstsGeometry = jstsParser.read(geometry);

    const bufferedGeometry = BufferOp.bufferOp(jstsGeometry, buffer); 
    // removed because the wrong corner points are chosen 
    const cleaned = simplifyGeometry(bufferedGeometry, 200); 
    //const cleaned = bufferedGeometry; 

    return jstsParser.write(cleaned);
}

export const removeEndLoop = (geometry) => {

    // Remove the second last coordinate (the last is the same as the first) until the polygon is simple
    // This is stop the annoying loops caused when trying to join the last point to the first
    
    let coordinates = geometry.getCoordinates()[0];
    const initialLength = coordinates.length;
    const halfLength = Math.ceil(initialLength / 2);
    while (coordinates.length > halfLength) {
        if (isSimplePolygon(geometry)) {
            break;
        } else {
            coordinates.splice(-2, 1); // Remove the second last coordinate
            geometry.setCoordinates([coordinates]); // Update the geometry with the modified coordinates
        }
    }

    return geometry;
}

export const cleanPolygon = (geometry) => {

    let jstsParser = initialiseJstsParser();
    let jstsGeometry = jstsParser.read(geometry);

    //simplify all the geometries to start with
    let cleaned = simplifyGeometry(jstsGeometry);

    // check if polygon is a valid simple polygon
    if(!IsValidOp.isValid(jstsGeometry)) {

        // if it isnt convert it to one!
        // not trivial
        // https://web.archive.org/web/20100805164131/http://www.cis.southalabama.edu/~hain/general/Theses/Subramaniam_thesis.pdf
        // https://github.com/mclaeysb/simplepolygon?tab=readme-ov-file

        // convert the jsts geometry to a GeoJson feature
        const geoJsonWriter = new GeoJsonWriter();
        const geoJsonGeometry = geoJsonWriter.write(jstsGeometry);

        let geoJsonFeature = {
            type: "Feature",
            geometry: geoJsonGeometry
        };

        // move duplicate coords (SimplePolygon doesnt like those)
        const newCoordinates = adjustDuplicateCoordinates(geoJsonGeometry.coordinates[0]);
        geoJsonFeature.geometry.coordinates[0] = newCoordinates;

        // simplify using the Subramaniam algo
        let simplePolygons = simplepolygon.default(geoJsonFeature);

        // convert the GeoJson GeometryCollection back to jsts (an array of features)
        const geoJsonReader = new GeoJsonReader();
        const jstsFeatures = geoJsonReader.read(simplePolygons);

        // union the features, adding a small buffer so that the polygons overlap (otherwise union produces MultiPolygon not a single Polygon)
        // and simplify so that points are not too close
        let unioned = BufferOp.bufferOp(jstsFeatures.features[0].geometry, 0.05);
        for(let i = 1; i < jstsFeatures.features.length; i++) {
            const buffered = BufferOp.bufferOp(jstsFeatures.features[i].geometry, 0.05);
            const simplified = simplifyGeometry(buffered);
            unioned = UnionOp.union(unioned, simplified);
        }

        // remove holes
        // note that if a scrawl has produced a MultiPolygon and not a Polygon this will throw an error
        // (we cant easily build a Polygon from a MultiPolygon)
        const shell = unioned.getExteriorRing();
        const geometryFactory = new jstsGeom.GeometryFactory();
        const unionedNoHoles = geometryFactory.createPolygon(shell);

        // simplify one more time
        cleaned = simplifyGeometry(unionedNoHoles);
        
    }
    return jstsParser.write(cleaned);
}

const initialiseJstsParser = () => {

    const jstsParser = new OL3Parser();
    jstsParser.inject(Point, LineString, LinearRing, Polygon, MultiPoint, MultiLineString, MultiPolygon);

    return jstsParser;
}

export const isSimplePolygon = (geometry) => {

    let jstsParser = initialiseJstsParser();
    let jstsGeometry = jstsParser.read(geometry);

    // remove a sliver so that touching edges are not considered as overlapping
    // doesnt work const shrunk = BufferOp.bufferOp(jstsGeometry, -0.001);

    // check if polygon is a valid simple polygon
    return IsValidOp.isValid(jstsGeometry);
}

// not used
export const containWithinBoundary = (geometry, boundaryGeometry) => {

    const jstsParser = initialiseJstsParser();
    const jstsBoundary = jstsParser.read(boundaryGeometry);
    const jstsGeometry = jstsParser.read(geometry);

    const intersection = OverlayOp.intersection(jstsGeometry, jstsBoundary);
    return jstsParser.write(intersection);
}

export const adaptToCurrentPolygons = (geometry, boundaryGeometry, otherGeometries) => {

    const jstsParser = initialiseJstsParser();

    // Convert your polygons and boundary to JSTS geometries
    const jstsGeometry = jstsParser.read(geometry);
    const jstsBoundary = jstsParser.read(boundaryGeometry);
    const jstsOtherGeometries = otherGeometries.map(polygon => jstsParser.read(polygon));

    // Create a union of all the polygons
    let union = jstsOtherGeometries[0];
    for (let i = 1; i < jstsOtherGeometries.length; i++) {
        union = UnionOp.union(union, jstsOtherGeometries[i]);
    }

    // Find the difference between the boundary and the union of polygons
    let difference = jstsBoundary;
    if(union) {
        const bufferedUnion = BufferOp.bufferOp(union, 0.001); // 2024-10-10 shrunk the buffer which means less likely to be gaps between ploys // this means that there is proper overlap of the boundary and the union, otherwise we get non-noded intersection errors (rounding point with the edges being the same)
        difference = OverlayOp.difference(jstsBoundary, bufferedUnion);
        // difference = OverlayOp.difference(jstsBoundary, union); // this is the original code but it can cause non-noded intersection errors
    }

    const intersection = OverlayOp.intersection(jstsGeometry, difference);
    return jstsParser.write(intersection);
}

export const unionAllPolygons = (geometries) => {

    const jstsParser = initialiseJstsParser();

    // Convert to JSTS geometries
    const jstsGeometries = geometries.map(polygon => jstsParser.read(polygon));

    // Create a union of all the polygons
    let union = jstsGeometries[0];
    for (let i = 1; i < jstsGeometries.length; i++) {
        union = UnionOp.union(union, jstsGeometries[i]);
    }
    const bufferedUnion = union; //2024-04-25 do not buffer the union as this is causing the tiny spikes BufferOp.bufferOp(union, 0.001); // otherwise we might get multipolygons

    // And remove holes
    const cleanedUnion = bufferedUnion.getExteriorRing();
    const geometryFactory = new jstsGeom.GeometryFactory();
    const unionWithoutHoles = geometryFactory.createPolygon(cleanedUnion);

    return jstsParser.write(unionWithoutHoles);
}

const coordinatesAreClose = (coord1, coord2) => {

    const distance = Math.sqrt(Math.pow(coord2.x - coord1.x, 2) + Math.pow(coord2.y - coord1.y, 2));
    //console.log('Distance: ' + distance);
    return distance < 0.01; //1cm // by approximating closeness we sometimes end up with small spaces between polygons

    //duplicate return coord1.x === coord2.x && coord1.y === coord2.y;
}

const removeCloseCoordinatesFromRing = (coordinates) => {

    const adjustedCoordinates = [];
    for (let i = 0; i < coordinates.length; i++) {
        const coord = coordinates[i];
        if (i === 0 || !coordinatesAreClose(coord, coordinates[i - 1])) {
            adjustedCoordinates.push(coord);
        }
        else {
            if(i === coordinates.length - 1 ) {
                //if we have removed the last coordinate
                // replace first coordinate with new last coordinate
                adjustedCoordinates[0] = adjustedCoordinates[adjustedCoordinates.length - 1];
            }
        }
    }
    
    return adjustedCoordinates;
}

export const removeCloseCoordinates = (geometry) => {

    const geometryFactory = new jstsGeom.GeometryFactory();

    //not duplicates but as close as
    const jstsParser = initialiseJstsParser();
    const jstsGeometry = jstsParser.read(geometry);

    // Remove duplicates from the shell
    const shellCoordinates = jstsGeometry.getExteriorRing().getCoordinates();
    let cleanedShellCoordinates = removeCloseCoordinatesFromRing(shellCoordinates);
    if(cleanedShellCoordinates.length < 4) {
        cleanedShellCoordinates = shellCoordinates; //we dont have enough for a polygon, roll back
    }            
    const cleanedShell = geometryFactory.createLinearRing(cleanedShellCoordinates);

    // Remove duplicates from each hole
    const cleanedHoles = [];
    for (let i = 0; i < jstsGeometry.getNumInteriorRing(); i++) {
        const cleanedHoleCoordinates =   removeCloseCoordinatesFromRing(jstsGeometry.getInteriorRingN(i).getCoordinates());  
        if(cleanedShellCoordinates.length > 3) { //we dont have enough for a polygon, dont add the hole
            const cleanedHole = geometryFactory.createLinearRing(cleanedHoleCoordinates)
            cleanedHoles.push(cleanedHole);
        }
    }

    // Create a new polygon with cleaned coordinates
    const cleanedPolygon = geometryFactory.createPolygon(cleanedShell, cleanedHoles);

    return jstsParser.write(cleanedPolygon);

}

export const getAreaOfPolygons = (geometries) => {

    const jstsParser = initialiseJstsParser();

    let totalArea = 0;

    for (const geometry of geometries) {
        let jstsGeometry = jstsParser.read(geometry);
        totalArea += jstsGeometry.getArea();
    }

    return totalArea;
}

export const polygonsOverlap = (geometry1, geometry2) => {
    
    const jstsParser = initialiseJstsParser();

    let jstsGeometry1 = jstsParser.read(geometry1);
    let jstsGeometry2 = jstsParser.read(geometry2);
    return RelateOp.intersects(jstsGeometry1,jstsGeometry2);
}

function geometryToClipperPath(geometry, scaleFactor) {

    if (!geometry || geometry.getType() !== 'Polygon') {
        throw new Error('Feature must have a Polygon geometry');
    }

    const rings = geometry.getCoordinates();  // Get all coordinates of the polygon (outer ring + inner rings)

    // Convert each ring (outer and inner) to Clipper format
    const clipperPaths = rings.map(ring =>
        ring.slice(0, -1).map(([x, y]) => ({
            X:Math.round(x * scaleFactor),
            Y:Math.round(y * scaleFactor),
        }))
    );

    return clipperPaths;
}


function clipperPathToGeometry(paths, scaleFactor) {

    if (!Array.isArray(paths) || paths.length === 0) {
        throw new Error('Paths must be a non-empty array');
    }

    // Convert each Clipper path back to OL coordinates
    const rings = paths.map(path => {
        const ring = path.map(point => [point.X / scaleFactor, point.Y / scaleFactor]);
        ring.push(ring[0]); // Add the first point to the end to close the ring
        return ring;
    });

    return new Polygon(rings); // Create a new OL Polygon geometry from the rings
}

export function offsetGeometry(geometry, offset) {

    // This function uses the jsClipper 6  to apply an offset to a geometry as an alternative to the Jsts buffer
    // which causes problems with the grow function (after it is simplified)

    const scaleFactor = 100000; // jsClipper cant handle floats. This scale factor should sort things

    const path = geometryToClipperPath(geometry, scaleFactor) // convert the geometry to a clipper-friendly path

    const co = new ClipperLib.ClipperOffset();
    co.AddPaths(path, ClipperLib.JoinType.jtMiter, ClipperLib.EndType.etClosedPolygon);
    var offsetPath = new ClipperLib.Paths();
    co.Execute(offsetPath, offset * scaleFactor);

    const offsetGeometry = clipperPathToGeometry(offsetPath, scaleFactor); // convert the path back to a geometry 
    return offsetGeometry;
}


