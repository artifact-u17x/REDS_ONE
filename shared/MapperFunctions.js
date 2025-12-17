function convertDegreesMinutesSeconds(coordinate) {

    const positive = coordinate >= 0;
    coordinate = Math.abs(coordinate);
    const degrees = Math.floor(coordinate);
    const minutesNotTruncated = (coordinate - degrees) * 60;
    const minutes = Math.floor(minutesNotTruncated);
    const seconds = Math.round((minutesNotTruncated - minutes) * 60 * 10) / 10; // replace 1 with a multiple of 10 for decimal places
    
    return {
        degrees: positive ? degrees : -degrees,
        minutes,
        seconds
    };
}

export function getlatLonInDegreesMinutesSeconds(lonLat) {

    const lonDMS = convertDegreesMinutesSeconds(lonLat[0]);
    const latDMS = convertDegreesMinutesSeconds(lonLat[1]);

    const lonString = `${lonDMS.degrees}°${lonDMS.minutes}'${lonDMS.seconds}"` + (lonLat[0] < 0 ? 'W' : 'E');
    const latString = `${latDMS.degrees}°${latDMS.minutes}'${latDMS.seconds}"` + (lonLat[1] < 0 ? 'S' : 'N');
    const latLonString = (latString + ',' + lonString).replaceAll('-','');

    return latLonString;
}

export function hexToRgba(hexColor, alpha = 1) {

    hexColor = hexColor.replace('#', '');

    // Check if short hex format
    if (hexColor.length === 3) {
        hexColor = hexColor
            .split('')
            .map((char) => char + char)
            .join('');
    }

    const r = parseInt(hexColor.substring(0, 2), 16);
    const g = parseInt(hexColor.substring(2, 4), 16);
    const b = parseInt(hexColor.substring(4, 6), 16);

    return `rgba(${r},${g},${b},${alpha})`;

}

export const crossHatch = (fillColour, resolution) => {

    // 2024-05-01: This function is not used . There is some inexplicable offset in the pattern that means there 
    // is a flicker as we zoom in and out. Panning causes a jump after a dragging an unknown number of pixels. It is all a little baffling.

    const patternCanvas = document.createElement('canvas');
    const patternContext = patternCanvas.getContext('2d');
    
    const CANVAS_SIDE_LENGTH = 512; //adjust this for thicker lines
    const WIDTH = CANVAS_SIDE_LENGTH;
    const HEIGHT = CANVAS_SIDE_LENGTH;
    const DIVISIONS = 8;

    patternCanvas.width = WIDTH;
    patternCanvas.height = HEIGHT;
    patternContext.fillStyle = fillColour;

    
    // Top line
    patternContext.beginPath();
    patternContext.moveTo(0, HEIGHT * (1 / DIVISIONS));
    patternContext.lineTo(WIDTH * (1 / DIVISIONS), 0);
    patternContext.lineTo(0, 0);
    patternContext.lineTo(0, HEIGHT * (1 / DIVISIONS));
    patternContext.fill();

    
    // Middle line
    patternContext.beginPath();
    patternContext.moveTo(WIDTH, HEIGHT * (1 / DIVISIONS));
    patternContext.lineTo(WIDTH * (1 / DIVISIONS), HEIGHT);
    patternContext.lineTo(0, HEIGHT);
    patternContext.lineTo(0, HEIGHT * ((DIVISIONS - 1) / DIVISIONS));
    patternContext.lineTo(WIDTH * ((DIVISIONS - 1) / DIVISIONS), 0);
    patternContext.lineTo(WIDTH, 0);
    patternContext.lineTo(WIDTH, HEIGHT * (1 / DIVISIONS));
    patternContext.fill();

    // Bottom line
    patternContext.beginPath();
    patternContext.moveTo(WIDTH, HEIGHT * ((DIVISIONS - 1) / DIVISIONS));
    patternContext.lineTo(WIDTH * ((DIVISIONS - 1) / DIVISIONS), HEIGHT);
    patternContext.lineTo(WIDTH, HEIGHT);
    patternContext.lineTo(WIDTH, HEIGHT * ((DIVISIONS - 1) / DIVISIONS));
    patternContext.fill();
    
    return patternContext.createPattern(patternCanvas, 'repeat');

}