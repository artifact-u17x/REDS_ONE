export const boundaryColour = '#FFFFFF';  // White
export const unknownFeatureColour = '#000000';  // Black
export const patchFunctionPrefix = 'describe-patch-as-';

export const patchTypes = [
    { id: 'building', text: "Building", colour: '#FF0000' },
    { id: 'lawn', text: "Grass", colour: '#00FF00' },
    { id: 'bushes', text: "Bushes", colour: '#FFFF00' },
    { id: 'trees', text: "Trees", colour: '#8000FF' },
    { id: 'water', text: "Water", colour: '#0000FF' },
    { id: 'cultivated-bed', text: "Cultivated bed", colour: '#00FFFF' },
    { id: 'hedge', text: "Hedge", colour: '#FFA500' },
    { id: 'artificial-surface', text: "Artificial surface", colour: '#FF00FF' },
];

export const topMenuPatchTypeButtons = patchTypes.map(patchType => ({
    text: patchType.text,
    menu: patchFunctionPrefix + patchType.id,
}));

export const getPatchColour = (id) => {
    const patchType = patchTypes.find(patch => patch.id === id);
    return patchType ? patchType.colour : unknownFeatureColour;
}

export const getPatchText = (id) => {
    const patchType = patchTypes.find(patch => patch.id === id);
    return patchType ? patchType.text : 'undescribed';
}





