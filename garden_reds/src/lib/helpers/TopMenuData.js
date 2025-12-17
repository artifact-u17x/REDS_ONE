 import { topMenuPatchTypeButtons} from  '$lib/../../../shared/PatchTypeData';
 import gpapLayers from '$lib/../../../shared/GpapLayers.json';
 
 //Runtime colour classes built from the paletter and topMenuData at transpile time in tailwind.config.js 

 const palette = { 
  white: '#FFFFFF',
  lightBlue: '#E0F2FF',
  pastelYellow: '#FFD580',
  lavender: '#D5CDF3',
  goldenRodYellow: '#FAFAD2',  
  terracotta: '#D9944D',
  coral: '#FFA080',
  sage: '#9CAF88',
  periwinkle: '#8E9DCC',
  seafoam: '#88D8C0',
  blush: '#F7D9D9',
  peach: '#FFCBA4',
  lilac: '#C8A2C8',
  skyBlue: '#87CEEB',
  pearl: '#F0EAD6',
  paleRose: '#FF66b2',
  mint: '#98FF98',
  burlyWood: '#D2B48C',
  lightCoral: '#FFB6C1',
  turquoise: '#AFEEEE',
  lightGreen: '#98FB98',
  powderBlue: '#B0E0E6',
  pink: '#FFD1DC',
  lightYellow: '#FFFFE0',
  lightRed: '#FFCCCB',
  cyan: '#E0FFFF',
  thistle: '#E6E6FA',
  honeydew: '#F0FFF0',
  mistyRose: '#FFE4E1',
  seashell: '#FFF5EE',
  champagne: '#F7E7CE',
  lightOrange: '#FFDAB9', 
  khaki: '#F0E68C',
  apricot: '#FFB865',
  mintGreen: '#CAE9bE', 
  salmon: '#FFA07A',
  seaGreen: '#90B2AA',
  skyerBlue: '#87CEFA',

  pinkishBrown: '#CFA19C', //sparrows gpap panel
  grayishBlue:'#2A3439', // grey squirrels gpap panel
  pastelBlue:'#C2C2E0', // bird feeders gpap panel

  // not used yet (were used by autocolourer)
  babyBlue: '#A0D1E8', 
  greenYellow: '#ADFF2F',
  cosmicLatte: '#FFF8E7', 
  lightGray: '#D3D3D3', 
  lemonChiffon: '#FFFACD',
  lightPink: '#FADADD',
  linen: '#FAF0E6',
  lightLilac: '#E0BBE4',
  lightGold: '#FFFACD', 

    slateGray: '#77D899',
  steelBlue: '#B0C4DE',
  yellowGreen: '#9ACD32',
  tomato: '#FF6347',
  orchid: '#DA70D6',
  plum: '#DDA0DD',
  thistle2: '#D8BFD8',
  violet: '#EE82EE',
  wheat: '#F5DEB3',
  azure: '#F0FFFF',
  beige: '#F5F5DC',
  bisque: '#FFE4C4',
  blanchedAlmond: '#FFEBCD',
  blueViolet: '#8AABE2',
  brown: '#A57A7A',
  cadetBlue: '#5F9EA0',
  chartreuse: '#7FFF70',
  chocolate: '#D2691E',
  coralRed: '#FF4040',
  cornflowerBlue: '#6495ED',
  crimson: '#DC643C',
  paleGoldenRod: '#EEE8AA', // Replacing darkGoldenRod
  paleGreen: '#A8FB98', // Replacing darkGreen
  paleKhaki: '#F3E5AB', // Replacing darkKhaki
  paleOliveGreen: '#B2C248', // Replacing darkOliveGreen
  paleOrange: '#FFDAC9', // Replacing darkOrange
  paleOrchid: '#E6A8D7', // Replacing darkOrchid
  paleRed: '#FF6F61', // Replacing darkRed
  paleSalmon: '#FFC07A', // Replacing darkSalmon
  paleSeaGreen: '#9FE2BF', // Replacing darkSeaGreen
  paleSlateBlue: '#C8C8FA', // Replacing darkSlateBlue
  paleSlateGray: '#3FC3C3', // Replacing darkSlateGray
  paleTurquoise: '#AFFEFE', // Replacing darkTurquoise
  paleViolet: '#D8DFD8', // Replacing darkViolet
  deepPink: '#FF9493',
  deepSkyBlue: '#00BFFF',
  dimGray: '#69F969',
  dodgerBlue: '#1E90FF',
  fireBrick: '#B22222',
  floralWhite: '#FFFAF0',
  forestGreen: '#D4FFE7',
  fuchsia: '#FFF0FF',
  gainsboro: '#DCDCDC',
  ghostWhite: '#F8F8FF',
  gold: '#FFD700',
  goldenRod: '#DAA520',
  hotPink: '#FF69B4',
  indianRed: '#CD5C5C',
  paleIndigo: '#D9D4FF',
  lawnGreen: '#AAFC00',
  ivory: '#FFFFF0',
  mintCream: '#F5FFFA',
};

const animatedSpinner = `<svg aria-hidden="true" class="inline w-4 h-4 text-gray-200 animate-spin dark:text-gray-600 fill-gray-700 mr-1" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg"> 
  <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/> 
  <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentFill"/>
</svg>`;

// Clicking and walking boundaries and patches need such a similar set of button data that we could use the same function to generate them
// Other similar functions could help to organise the menu more effectively and re-use code
// **TODO

// Note that there are two ways of managing changing text in the menu:
// 1. Use a stateChange object to change the text of a menu item using topMenuState.set(stateChange);
// 2. Using the placeholder {{name-of-replacement}} and setting it with topMenuDynamicData['name-of-replacement'] = 'replcement text'; remebering to call a topMenuStateSet after it to refresh the panel
// The second method avoids repeated strings in the topMenuData 

// Noting here that a redesign of the menu system could just have states, which would mean you would not need to repeat text
// for a state that changed back to its default. To change state, you would call all needed when needed ie each stateChange looks after one panel only
// There are relatively few stateChanges that involve multiple panels - mostly to do with drawing (the first area of functionality)
// But later changes are proving that we do need to be able to change panels in finer detail

const cornerShapePanelDescription = (method, layerPanelText) => {

    let panelDescription = 'undefined';

    switch(method) {
        case 'walk':
            panelDescription = 'Walk with your device so the cross is at a corner of ' + layerPanelText + ', then tap &apos;Create corner where cross is&apos;.';
            break;
        case 'cross':
            panelDescription = 'Move the map so the cross is at a corner of ' + layerPanelText + ', then tap &apos;Create corner where cross is&apos;.';
            break;
        case 'direct':
            panelDescription = 'Click around the edge of ' + layerPanelText + ' to mark the corners.';
            break;
        default:
            break;
    }

    return panelDescription;
}    

const cornerShapeMenu = (layer, method, treeDepth) => {

    const shapeMenuId =  method + '-' + layer;

    let finishButtonText = 'undefined';
    let panelDescription = 'undefined';
    switch(layer) {
        case 'boundary':
            panelDescription = cornerShapePanelDescription(method, 'your garden boundary');
            finishButtonText = 'Boundary finished';
            break;
        case 'patch':
            panelDescription = cornerShapePanelDescription(method, 'the patch');
            finishButtonText = 'Patch finished';
            break;
        default:
            // all gpaps
            panelDescription = '{' + method + '-description}';
            finishButtonText = '{finish-drawing-button}';
            break;
    }

    let createButton = [{ text: 'Create corner where cross is', menu: 'create-' + shapeMenuId + '-corner' }];
    let displayCondition = null; //to avoid the js warning
    displayCondition = { function: 'create-' + shapeMenuId + '-corner', state: true };
    if (method === 'direct') {
        createButton = [];
        displayCondition = { function: 'delete-' + shapeMenuId + '-corner', state: true };
    }

    return [
      { 
        id: shapeMenuId, type: "menu", treeDepth: treeDepth, 
        colour: palette.periwinkle,
        description: panelDescription,
        buttons: createButton,
      },
              { 
                id: shapeMenuId + '-corner-reset', type: "stateChange",
                //display: displayCondition, //2025-02-10 why was this in here? Causes issues with new "direct" method
                modifications: [{
                  menu: shapeMenuId,
                  default: true,
                }]
              },
              { 
                id: shapeMenuId + '-corner-created', type: "stateChange",
                display: displayCondition,
                modifications: [{
                  menu: shapeMenuId,
                  description: 'Continue marking corners. To delete the last corner, tap &apos;Delete last corner&apos;',
                  buttons: [
                    ...createButton,
                    { text: 'Delete last corner', menu: 'delete-' + shapeMenuId + '-corner' },],
                  }]
              },
              { 
                id: 'third-' + shapeMenuId + '-corner-created', type: "stateChange",
                display: displayCondition,
                modifications: [{
                  menu: shapeMenuId,
                  description: panelDescription,
                  buttons: [
                    ...createButton,
                    { text: 'Delete last corner', menu: 'delete-' + shapeMenuId + '-corner' },
                    { text: finishButtonText, menu: 'complete-' + shapeMenuId },],
                  }]
              }
      ];
}

const gpapMenuText = {
  "sparrows": {
     "no-data-description": "Please answer some questions about sparrows",
     "no-sightings-description": "You can change your mind about having seen sparrows.",
     "draw-area-description": "Draw around the area where you most commonly see sparrows. Don&apos;t yet include places you see sparrows less often. If they are equally common in the whole garden, just trace around the whole of it.",
     "add-area-description": "Please draw around the area where you saw sparrows, using your preferred method.",
     "continue-drawing-description": "Please continue drawing sparrow sighting areas until you have covered all areas where you see sparrows in your garden. Draw areas separately when sparrows are more or less common there than in other areas.",
     "change-drawing-description": "Change a sparrow area shape or sighting details.",
     "delete-all-description": "Are you sure you want to remove your sparrow observations?",
     "direct-description": "Click around the edge of the area where you saw sparrows to mark the corners.",
     "trace-description": "Trace the area you saw sparrows.",
     "cross-description": "Move the map so the cross is at a corner of the area where you saw sparrows, then tap &apos;Create corner where cross is&apos;.",
     "walk-description": "Walk with your device so the cross is at a corner of the area where you saw sparrows, then tap &apos;Create corner where cross is&apos;.",
     "change-select-description": "Tap the sparrow shape you want to change.",
     "describe-area-description": "Tap the sparrow area you want to describe.",
     "describe-highlighted-description": "Describe the sparrow area by answering the questions.",
     "delete-area-description": "Tap the sparrow area you want to delete.",
     "delete-hightlighted-description": "Are you sure you want to delete this sparrow area?",
     
     "sightings-button": "I have seen sparrows",
     "no-sightings-button": "Actually, no sparrows",
     "draw-area-button": "Draw sparrow area",
     "change-area-button": "Change sparrow area",
     "delete-area-button": "Delete sparrow area",
     "delete-all-button": "Yes, delete all the sparrow observations",
     "deleted-highlighted-button": "Yes, delete this sparrow area" ,
     "finish-drawing-button": "Sparrow area finished",
  },
  "squirrels": {
    "no-data-description": "Please answer some questions about squirrels",
    "no-sightings-description": "You can change your mind about having seen squirrels.",
    "draw-area-description": "Draw around the area where you most commonly see squirrels. Don&apos;t yet include places you see squirrels less often. If they are equally common in the whole garden, just trace around the whole of it.",
    "add-area-description": "Please draw around the area where you saw squirrels, using your preferred method.",
    "continue-drawing-description": "Please continue drawing squirrel sighting areas until you have covered all areas where you see squirrels in your garden. Draw areas separately when squirrels are more or less common there than in other areas.",
    "change-drawing-description": "Change a squirrel area shape or sighting details.",
    "delete-all-description": "Are you sure you want to remove your squirrel observations?",
    "direct-description": "Click around the edge of the area where you saw squirrels to mark the corners.",
    "trace-description": "Trace the area you saw squirrels.",
    "cross-description": "Move the map so the cross is at a corner of the area where you saw squirrels, then tap &apos;Create corner where cross is&apos;.",
    "walk-description": "Walk with your device so the cross is at a corner of the area where you saw squirrels, then tap &apos;Create corner where cross is&apos;.",
    "change-select-description": "Tap the squirrel shape you want to change.",
    "describe-area-description": "Tap the squirrel area you want to describe.",
    "describe-highlighted-description": "Describe the squirrel area by answering the questions.",
    "delete-area-description": "Tap the squirrel area you want to delete.",
    "delete-hightlighted-description": "Are you sure you want to delete this squirrel area?",
    
    "sightings-button": "I have seen squirrels",
    "no-sightings-button": "Actually, no squirrels",
    "draw-area-button": "Draw squirrel area",
    "change-area-button": "Change squirrel area",
    "delete-area-button": "Delete squirrel area",
    "delete-all-button": "Yes, delete all the squirrel observations",
    "deleted-highlighted-button": "Yes, delete this squirrel area" ,
    "finish-drawing-button": "Squirrel area finished",
  },
  "hedgehogs": {
    "no-data-description": "Please answer some questions about hedgehogs",
    "no-sightings-description": "You can change your mind about having seen hedgehogs.",
    "draw-area-description": "Draw around the area where you most commonly see hedgehogs. Don&apos;t yet include places you see hedgehogs less often. If they are equally common in the whole garden, just trace around the whole of it.",
    "add-area-description": "Please draw around the area where you saw hedgehogs, using your preferred method.",
    "continue-drawing-description": "Please continue drawing hedgehog sighting areas until you have covered all areas where you see hedgehogs in your garden. Draw areas separately when hedgehogs are more or less common there than in other areas.",
    "change-drawing-description": "Change a hedgehog area shape or sighting details.",
    "delete-all-description": "Are you sure you want to remove your hedgehog observations?",
    "direct-description": "Click around the edge of the area where you saw hedgehogs to mark the corners.",
    "trace-description": "Trace the area you saw hedgehogs.",
    "cross-description": "Move the map so the cross is at a corner of the area where you saw hedgehogs, then tap &apos;Create corner where cross is&apos;.",
    "walk-description": "Walk with your device so the cross is at a corner of the area where you saw hedgehogs, then tap &apos;Create corner where cross is&apos;.",
    "change-select-description": "Tap the hedgehog shape you want to change.",
    "describe-area-description": "Tap the hedgehog area you want to describe.",
    "describe-highlighted-description": "Describe the hedgehog area by answering the questions.",
    "delete-area-description": "Tap the hedgehog area you want to delete.",
    "delete-hightlighted-description": "Are you sure you want to delete this hedgehog area?",
    
    "sightings-button": "I have seen hedgehogs",
    "no-sightings-button": "Actually, no hedgehogs",
    "draw-area-button": "Draw hedgehog area",
    "change-area-button": "Change hedgehog area",
    "delete-area-button": "Delete hedgehog area",
    "delete-all-button": "Yes, delete all the hedgehog observations",
    "deleted-highlighted-button": "Yes, delete this hedgehog area" ,
    "finish-drawing-button": "Hedgehog area finished",
  },
  "blackbirds": {
    "no-data-description": "Please answer some questions about blackbirds",
    "no-sightings-description": "You can change your mind about having seen blackbirds.",
    "draw-area-description": "Draw around the area where you most commonly see blackbirds. Don&apos;t yet include places you see blackbirds less often. If they are equally common in the whole garden, just trace around the whole of it.",
    "add-area-description": "Please draw around the area where you saw blackbirds, using your preferred method.",
    "continue-drawing-description": "Please continue drawing blackbird sighting areas until you have covered all areas where you see blackbirds in your garden. Draw areas separately when blackbirds are more or less common there than in other areas.",
    "change-drawing-description": "Change a blackbird area shape or sighting details.",
    "delete-all-description": "Are you sure you want to remove your blackbird observations?",
    "direct-description": "Click around the edge of the area where you saw blackbirds to mark the corners.",
    "trace-description": "Trace the area you saw blackbirds.",
    "cross-description": "Move the map so the cross is at a corner of the area where you saw blackbirds, then tap &apos;Create corner where cross is&apos;.",
    "walk-description": "Walk with your device so the cross is at a corner of the area where you saw blackbirds, then tap &apos;Create corner where cross is&apos;.",
    "change-select-description": "Tap the blackbird shape you want to change.",
    "describe-area-description": "Tap the blackbird area you want to describe.",
    "describe-highlighted-description": "Describe the blackbird area by answering the questions.",
    "delete-area-description": "Tap the blackbird area you want to delete.",
    "delete-hightlighted-description": "Are you sure you want to delete this blackbird area?",
    
    "sightings-button": "I have seen blackbirds",
    "no-sightings-button": "Actually, no blackbirds",
    "draw-area-button": "Draw blackbird area",
    "change-area-button": "Change blackbird area",
    "delete-area-button": "Delete blackbird area",
    "delete-all-button": "Yes, delete all the blackbird observations",
    "deleted-highlighted-button": "Yes, delete this blackbird area" ,
    "finish-drawing-button": "Blackbird area finished",
  },
  "bird-feeders": {
    "no-data-description": "Please answer some questions about bird feeders",
    "no-sightings-description": "You can change your mind about having bird feeders.",
    "draw-area-description": "Draw around the bird feeder area.",
    "add-area-description": "Please draw around the area where you have bird feeders, using your preferred method.",
    "continue-drawing-description": "Please continue drawing bird feeder areas until you have covered all areas where you have bird feeders in your garden.",
    "change-drawing-description": "Change a bird feeder shape.",
    "delete-all-description": "Are you sure you want to remove all your bird feeders?",
    "direct-description": "Click around the edge of the area where you have bird feeders.",
    "trace-description": "Trace the area where you have bird feeders.",
    "cross-description": "Move the map so the cross is at a corner of the area where you have bird feeders, then tap &apos;Create corner where cross is&apos;.",
    "walk-description": "Walk with your device so the cross is at a corner of the area where you have bird feeders, then tap &apos;Create corner where cross is&apos;.",
    "change-select-description": "Tap the bird feeder shape you want to change.",
    "describe-area-description": "Tap the bird feeder area you want to describe.",
    "describe-highlighted-description": "Describe the bird feeder area by answering the questions.",
    "delete-area-description": "Tap the bird feeder area you want to delete.",
    "delete-hightlighted-description": "Are you sure you want to delete this bird feeder area?",
    
    "sightings-button": "I do have bird feeders",
    "no-sightings-button": "Actually, no bird feeders",
    "draw-area-button": "Draw feeder area",
    "change-area-button": "Change feeder area",
    "delete-area-button": "Delete feeder area",
    "delete-all-button": "Yes, delete all the bird feeders",
    "deleted-highlighted-button": "Yes, delete this feeder area" ,
    "finish-drawing-button": "Bird feeder area finished",
  },
  "oaks": {
    "no-data-description": "Please answer some questions about oak trees",
    "no-sightings-description": "You can change your mind about having oaks in your garden.",
    "draw-area-description": "Draw around the oak canopy.",
    "add-area-description": "Please draw around the area where there is an oak tree, using your preferred method.",
    "continue-drawing-description": "Please continue drawing oak trees until you have drawn all the oaks in your garden.",
    "change-drawing-description": "Change an oak shape.",
    "delete-all-description": "Are you sure you want to remove all the oaks in your garden?",
    "direct-description": "Click around the edge of the area where you have an oak tree.",
    "trace-description": "Trace the area where you have an oak tree.",
    "cross-description": "Move the map so the cross is at a corner of the area where you have an oak tree, then tap &apos;Create corner where cross is&apos;.",
    "walk-description": "Walk with your device so the cross is at a corner of the area where you have an oak tree, then tap &apos;Create corner where cross is&apos;.",
    "change-select-description": "Tap the oak tree shape you want to change.",
    "describe-area-description": "Tap the oak tree you want to describe.",
    "describe-highlighted-description": "Describe the oak tree by answering the questions.",
    "delete-area-description": "Tap the oak tree you want to delete.",
    "delete-hightlighted-description": "Are you sure you want to delete this oak tree?",

    "sightings-button": "I do have oak trees",
    "no-sightings-button": "Actually, no oak trees",
    "draw-area-button": "Draw oak tree",
    "change-area-button": "Change oak tree",
    "delete-area-button": "Delete oak tree",
    "delete-all-button": "Yes, delete all the oak trees",
    "deleted-highlighted-button": "Yes, delete this oak tree" ,
    "finish-drawing-button": "Oak tree finished",
  },
  "pines": {
    "no-data-description": "Please answer some questions about pine trees",
    "no-sightings-description": "You can change your mind about having pines in your garden.",
    "draw-area-description": "Draw around the pine canopy.",
    "add-area-description": "Please draw around the area where there is an pine tree, using your preferred method.",
    "continue-drawing-description": "Please continue drawing oak trees until you have drawn all the pines in your garden.",
    "change-drawing-description": "Change an pine shape.",
    "delete-all-description": "Are you sure you want to remove all the pines in your garden?",
    "direct-description": "Click around the edge of the area where you have an pine tree.",
    "trace-description": "Trace the area where you have an pine tree.",
    "cross-description": "Move the map so the cross is at a corner of the area where you have an pine tree, then tap &apos;Create corner where cross is&apos;.",
    "walk-description": "Walk with your device so the cross is at a corner of the area where you have an pine tree, then tap &apos;Create corner where cross is&apos;.",
    "change-select-description": "Tap the pine tree shape you want to change.",
    "describe-area-description": "Tap the pine tree you want to describe.",
    "describe-highlighted-description": "Describe the pine tree by answering the questions.",
    "delete-area-description": "Tap the pine tree you want to delete.",
    "delete-hightlighted-description": "Are you sure you want to delete this pine tree?",

    "sightings-button": "I do have pine trees",
    "no-sightings-button": "Actually, no pine trees",
    "draw-area-button": "Draw pine tree",
    "change-area-button": "Change pine tree",
    "delete-area-button": "Delete pine tree",
    "delete-all-button": "Yes, delete all the pine trees",
    "deleted-highlighted-button": "Yes, delete this pine tree" ,
    "finish-drawing-button": "Pine tree finished",
  }
};

function replaceTextForLayer(layer, menuData) {

  const layerText = gpapMenuText[layer];
  if (!layerText) return menuData;

  const replaceText = (text) => layerText[text.replace(/[{}]/g, '')] || text;

  return menuData.map(item => {
    item.description = replaceText(item.description || '');

    if (item.buttons) {
      item.buttons = item.buttons.map(button => ({
        ...button,
        text: replaceText(button.text)
      }));
    }

    if (item.modifications) {
      item.modifications = item.modifications.map(modification => ({
        ...modification,
        description: replaceText(modification.description || ''),
        buttons: modification.buttons ? modification.buttons.map(button => ({
          ...button,
          text: replaceText(button.text)
        })) : []
      }));
    }

    return item;
  });
}

const gpapMenu = (layer, treeDepth, panelColour) => {

    let gpapMenuData =  [
      { id: layer, type: "menu", treeDepth: treeDepth,
        colour: panelColour,
        description: '{no-data-description}',
        buttons: [
        ],
      },
                { id: 'layer-metadata-complete-no-' + layer, type: "stateChange",
                  display: {function: layer, state: false}, 
                  modifications: [
                    { menu: layer,
                      description: '{no-sightings-description}',
                      buttons: [
                        { text: "{sightings-button}", menu: 'layer-metadata-' + layer},
                      ],
                    },
                  ]
                },
                { id: 'layer-metadata-complete-' + layer, type: "stateChange",
                  display: {function: layer, state: false}, 
                  modifications: [
                    { menu: layer,
                       description: '{draw-area-description}',
                       buttons: [
                        { text: '{draw-area-button}', menu: 'add-' + layer }, 
                        { text: "{no-sightings-button}", menu: 'layer-metadata-no-' + layer },
                      ]
                    },
                  ]
                },
                { id: 'no-' + layer + '-highlighted', type: "stateChange",
                  modifications: [
                    { menu: 'change-' + layer,
                      default: true,
                    },
                    { menu: 'describe-' + layer,
                      default: true,
                    },
                    { menu: 'delete-' + layer,
                      default: true,
                    },
                  ]
                },
        { id: 'add-' + layer, type: "menu", treeDepth: treeDepth + 1,
          colour: palette.burlyWood,
          description: '{add-area-description}',
          buttons: [
            { text: 'Click', menu: 'direct-' + layer },
            { text: 'Trace', menu: 'trace-' + layer },
            { text: 'Drag', menu: 'cross-' + layer },
            { text: 'Walk', menu: 'walk-' + layer },
          ],
        },
                { id: layer + '-drawn', type: "stateChange",
                  display: {function: 'add-' + layer, state: false}, 
                  modifications: [
                    { menu: layer,
                      description: '{continue-drawing-description}',
                      buttons: [
                        { text: "{draw-area-button}", menu: 'add-' + layer },
                        { text: "{change-area-button}", menu: 'change-or-describe-' + layer },
                        { text: "{delete-area-button}", menu: 'delete-' + layer },
                        { text: "{no-sightings-button}", menu: 'delete-all-' + layer },
                      ]
                    },
                    { menu: 'direct-' + layer,
                      default:true,
                    },
                    { menu: 'trace-' + layer,
                      default: true,
                    },
                    { menu: 'cross-' + layer,
                      default:true,
                    },
                    { menu: 'walk-' + layer,
                      default:true,
                    },
                  ]
                },
        { id: 'change-or-describe-' + layer, type: "menu", treeDepth: treeDepth + 1,
          colour: palette.mint,
          description: '{change-drawing-description}',
          buttons: [
            { text: "Change shape", menu: 'change-' + layer },
            { text: "Change or check details", menu: 'describe-' + layer },
          ],
        },
        { id: 'delete-all-' + layer, type: "menu", treeDepth: treeDepth + 1,
            colour: palette.pink, 
            description: '{delete-all-description}',
            buttons: [ { text: '{delete-all-button}', menu: 'confirm-delete-all-' + layer } ],
        },
          { id: 'trace-' + layer, type: "menu", treeDepth: treeDepth + 2, 
            colour: palette.lightCoral,
            description: '{trace-description}',
            buttons: [],
          },
          { id: 'change-' + layer, type: "menu", treeDepth: treeDepth + 2, 
            colour: palette.powderBlue,
            description: '{change-select-description}',
            buttons: [],
          },
                { id: 'change-' + layer + '-highlighted', type: "stateChange",
                  modifications: [
                    { menu: 'change-' + layer,
                      description: 'Drag a corner to move it. Zoom in for accuracy. Drag an edge to make a new corner. Tap a corner to be able to delete it.',
                    },
                  ]
                },
                { id: layer + '-corner-selected', type: "stateChange",
                  display: {function: 'delete-' + layer + '-corner', state: true},
                  modifications: [{ 
                      menu: 'change-' + layer,
                      buttons: [{ text: 'Delete corner', menu: 'delete-' + layer + '-corner' },]
                  },]
                },
                { id: layer + '-corner-selected-coordinate-limit', type: "stateChange",
                  modifications: [{ 
                      menu: 'change-' + layer,
                      description: 'You cannot delete one of the last three corners but you can still drag them to move them.',
                      buttons: []
                  },]
                },
                { id: layer + '-corner-deselected', type: "stateChange",
                  modifications: [{ 
                      menu: 'change-' + layer,
                      description: 'Drag a corner to move it. Zoom in for accuracy. Drag an edge to make a new corner. Tap a corner to be able to delete it.',
                      buttons: []
                  },]
                },
          { id: 'describe-' + layer, type: "menu", treeDepth: treeDepth + 2, 
            colour: palette.pearl,
            description: "{describe-area-description}",
            buttons: [],
          },
                  { id: 'describe-' + layer + '-highlighted', type: "stateChange",
                    display: {function: 'describe-' + layer, state: false},
                    modifications: [
                      { menu: 'describe-' + layer,
                        description: '{describe-highlighted-description}',
                        buttons: [],
                      },
                    ]
                  },
                  { id: layer + '-described', type: "stateChange",
                    display: {function: 'describe-' + layer, state: false}, 
                    modifications: [
                      { menu: 'describe-' + layer,
                        default: true,
                      },
                    ]
                  },
                  { id: 'new-'+ layer + '-described', type: "stateChange",
                    display: {function: layer, state: false}, 
                    modifications: []
                  },
        { id: 'delete-' + layer, type: "menu", treeDepth: treeDepth + 1, 
          colour: palette.lightGreen,
          description: '{delete-area-description}',
          buttons: [],
        },
              { id: 'delete-' + layer + '-highlighted', type: "stateChange",
                display: {function: 'delete-' + layer, state: false},
                modifications: [
                  { menu: 'delete-' + layer,
                    description: '{delete-hightlighted-description}',
                    buttons: [ { text: '{deleted-highlighted-button}', menu: 'confirm-delete-' + layer } ],
                  },
                ]
              },
              { id: 'last-' + layer + '-deleted', type: "stateChange",
                display: {function: layer, state: false}, //so that the button is reset and we can draw more patches
                modifications: [
                  { menu: layer,
                    description: '{draw-area-description}',
                    buttons: [ 
                      { text: "{draw-area-button}", menu: 'add-' + layer },
                      { text: "{no-sightings-button}", menu: 'layer-metadata-no-' + layer },
                    ]
                  },
                ]
              },
    ];

    gpapMenuData.push(...cornerShapeMenu(layer, 'walk', treeDepth + 2));
    gpapMenuData.push(...cornerShapeMenu(layer, 'cross', treeDepth + 2));
    gpapMenuData.push(...cornerShapeMenu(layer, 'direct', treeDepth + 2));

    gpapMenuData = replaceTextForLayer(layer, gpapMenuData);

    return gpapMenuData;
}

const topMenuData = [
    { id: 'topmost', type: "menu", treeDepth: 1,
      colour: palette.lightBlue,
      description: 'Find your garden, then describe it. Then, you can see how much life it saves, and plan changes.',
      buttons: [
        { text: 'Find', menu: 'find' },
        { text: 'Describe', menu: 'describe-garden' },
        { text: 'Life saved', menu: 'life-saved' },
        { text: 'Plan', menu: 'plan-garden' },
      ],
    },
                { id: 'back-to-top', type: "stateChange", 
                  display: {function: 'topmost', state: true},
                },
      { id: 'find', type: "menu", treeDepth: 2,
        colour: palette.lavender,
        description: 'Find your garden on the map.',
        buttons: [
          { text: 'Jump to where you are now', menu: 'jump-to-your-location' },
          { text: 'Jump to address', menu: 'jump-to-address' }
        ],
      },
      { id: 'jump-to-address', type: "menu", treeDepth: 3,
        colour: palette.sage,
        description:
          `<form class="flex items-center max-w-sm mx-auto">   
            <label for="simple-search" class="sr-only">Search</label>
            <div class="relative w-full">
              <input type="text" id="postcode-search-string" 
              class="bg-gray-50 border border-gray-600 text-gray-900 text-sm rounded-sm focus:ring-blue-500 focus:border-blue-500 block ps-4 p-1 mx-auto w-80" 
              placeholder="Enter postcode or address ..."  />
            </div>
          </form>`,
        buttons: [{ text: 'Jump to entered address', menu: 'jump-to-postcode' }],
      },
      { id: 'jump-to-your-location', type: "function", treeDepth: 3,
        colour: palette.goldenRodYellow,  
      },
      { id: 'describe-garden', type: "menu", treeDepth: 2,
        colour: palette.pastelYellow,
        description: 'Before describing patches or animal sightings in your garden, you must first draw the boundary.',
        buttons: [
          { text: 'Boundary', menu: 'boundary' },
          { text: 'Patches', menu: 'patches' },
          { text: 'Sightings', menu: 'animal-sightings' },
          { text: 'Features', menu: 'features' },
        ],
      },
        { id: 'boundary', type: "menu", treeDepth: 3,
          colour: palette.coral,
          description: 'How will you draw the boundary? Clicking is easiest for straight lines, tracing or dragging for curves.',
          buttons: [
            { text: 'Click', menu: 'direct-boundary' },
            { text: 'Trace', menu: 'trace-boundary' },
            { text: 'Drag', menu: 'cross-boundary' },
            { text: 'Walk', menu: 'walk-boundary' },
          ],
        },
                { id: 'boundary-drawn', type: "stateChange",
                  display: {function: 'boundary', state: false}, 
                  modifications: [
                    { menu: 'describe-garden',
                      description: 'Now you have a boundary, you can add garden patches, animal sightings, and describe other features.',
                    },
                    { menu: 'boundary',
                      description: '{{editing-existing-when-plan-started-warning}}You have a boundary but you can change or delete it.',
                      buttons: [
                        { text: 'Change boundary', menu: 'edit-boundary' }, // swapped these buttons round as delete is less like so should be on right
                        { text: 'Delete boundary', menu: 'delete-boundary' },
                      ]
                    },
                    { menu: 'direct-boundary',
                      default: true,
                    },
                    { menu: 'cross-boundary',
                      default: true,
                    },
                    { menu: 'walk-boundary',
                      default: true,
                    },
                    { menu: 'patches',
                      description: 'Add your first patch.',
                      buttons: [ { text: "Add patch", menu: 'add-patch' } ]
                    },
                    { menu: 'animal-sightings',
                      description: 'Describe animals that you have seen in your garden.',
                      buttons: [ 
                        { text: "Sparrows", menu: 'sparrows' },
                        { text: "Squirrels", menu: 'squirrels' },
                        { text: "Hedgehogs", menu: 'hedgehogs' },
                        { text: "Blackbirds", menu: 'blackbirds' },
                      ]
                    },
                    { menu: 'features',
                      description: 'Describe features that you have in your garden.',
                      buttons: [ 
                        { text: "Bird Feeders", menu: 'bird-feeders' },
                        { text: "Oaks", menu: 'oaks' },
                        { text: "Pines", menu: 'pines' },
                        { text: "Other Features", menu: 'other-features' },
                      ]
                    },
                  ]
                },
          { id: 'trace-boundary', type: "menu", treeDepth: 4, 
            colour: palette.periwinkle,
            description: 'Trace the boundary all around your garden, with your finger or with a mouse. Include buildings. It doesn&apos;t have to be perfect - you can correct it later.',
            buttons: [],
          },
          { id: 'delete-boundary', type: "menu", treeDepth: 4, 
            colour: palette.blush,
            description: 'Are you sure you want to delete the boundary? This will also delete all your patches.',
            buttons: [ { text: 'Yes, delete entire garden', menu: 'confirm-delete-boundary' } ],
          },
                  { id: 'map-deleted', type: "stateChange",
                    display: {function: 'boundary', state: false},
                    modifications: [
                      { menu: 'boundary',
                        default: true,
                      },
                      { menu: 'trace-boundary',
                        default: true,
                      },
                      { menu: 'patches',
                        default: true,
                      },
                      { menu: 'animal-sightings',
                        default: true,
                      },
                      { menu: 'features',
                        default: true,
                      },
                      { menu: 'describe-garden',
                        default: true,
                      },
                      /* TODO replace
                      { menu: 'sparrows',
                        default: true,
                      }, */
                    ]
                  },
          { id: 'edit-boundary', type: "menu", treeDepth: 4, 
            colour: palette.peach,
            description: 'Drag a corner to move it. Zoom in for accuracy. Drag an edge to make a new corner. Tap a corner to be able to delete it.',
            buttons: [],
          },
                  { id: 'boundary-corner-selected', type: "stateChange",
                    display: {function: 'delete-boundary-corner', state: true},
                    modifications: [{ 
                        menu: 'edit-boundary',
                        buttons: [{ text: 'Delete corner', menu: 'delete-boundary-corner' },]
                    },]
                  },
                  { id: 'boundary-corner-selected-coordinate-limit', type: "stateChange",
                    modifications: [{ 
                        menu: 'edit-boundary',
                        description: 'You cannot delete one of the last three corners but you can still drag them to move them.',
                        buttons: []
                    },]
                  },
                  { id: 'boundary-corner-deselected', type: "stateChange",
                    modifications: [{ 
                        menu: 'edit-boundary',
                        default: true,
                    },]
                  },
        { id: 'patches', type: "menu", treeDepth: 3,
          colour: palette.lilac,
          description: 'To draw patches, first draw a boundary.',
          buttons: [],
        },
                { id: 'no-patch-highlighted', type: "stateChange",
                  modifications: [
                    { menu: 'change-patch',
                      default: true,
                    },
                    { menu: 'describe-patch',
                      default: true,
                    },
                    { menu: 'delete-patch',
                      default: true,
                    },
                  ]
                },
          { id: 'add-patch', type: "menu", treeDepth: 4,
            colour: palette.seafoam,
            description: 'How will you draw the patch? Clicking is easiest for straight lines, tracing or dragging for curves.',
            buttons: [
              { text: 'Click', menu: 'direct-patch' },
              { text: 'Trace', menu: 'trace-patch' },
              { text: 'Drag', menu: 'cross-patch' },
              { text: 'Walk', menu: 'walk-patch' }
            ] 
          },
                  { id: 'patch-drawn', type: "stateChange",
                    display: {function: 'patches', state: false}, //so that the button is reset and we can draw more patches
                    modifications: [
                      { menu: 'patches',
                        description: '{{editing-existing-when-plan-started-warning}}Add a garden patch, change or delete one, tidy them (grow them or fill empty space), or get help.',
                        buttons: [
                          { text: "Add", menu: 'add-patch' },
                          { text: "Change", menu: 'change-or-describe-patch' },
                          { text: "Delete", menu: 'delete-patch' },
                          { text: 'Tidy', menu: 'tidy-patches' },
                          { text: "Help", menu: 'help-patch' },
                        ]
                      },
                      { menu: 'direct-patch',
                        default: true,
                      },
                      { menu: 'trace-patch',
                        default: true,
                      },
                      { menu: 'cross-patch',
                        default:true,
                      },
                      { menu: 'walk-patch',
                        default:true,
                      },
                    ]
                  },
          { id: 'change-or-describe-patch', type: "menu", treeDepth: 4,
              colour: palette.seashell,
              description: 'Change a garden patch shape or describe its type.',
              buttons: [
                { text: "Shape", menu: 'change-patch' },
                { text: "Type", menu: 'describe-patch' },
              ],
          },
            { id: 'trace-patch', type: "menu", treeDepth: 5,
                colour: palette.terracotta,
                description: 'Trace a garden patch such as a building, lawn, or flower bed. It doesn’t have to be perfect - you can correct it later.',
                buttons: [],
            },
            { id: 'change-patch', type: "menu", treeDepth: 5, 
              colour: palette.peach,
              description: 'Tap the patch you want to change.',
              buttons: [],
            },
                  { id: 'change-patch-highlighted', type: "stateChange",
                    modifications: [
                      { menu: 'change-patch',
                        description: 'Drag a corner to move it. Zoom in for accuracy. Drag an edge to make a new corner. Tap a corner to be able to delete it.',
                      },
                    ]
                  },
                  { id: 'patch-corner-selected', type: "stateChange",
                    display: {function: 'delete-patch-corner', state: true},
                    modifications: [{ 
                        menu: 'change-patch',
                        buttons: [{ text: 'Delete corner', menu: 'delete-patch-corner' },]
                    },]
                  },
                  { id: 'patch-corner-selected-coordinate-limit', type: "stateChange",
                    modifications: [{ 
                        menu: 'change-patch',
                        description: 'You cannot delete one of the last three corners but you can still drag them to move them.',
                        buttons: []
                    },]
                  },
                  { id: 'patch-corner-deselected', type: "stateChange",
                    modifications: [{ 
                        menu: 'change-patch',
                        description: 'Drag a corner to move it. Zoom in for accuracy. Drag an edge to make a new corner. Tap a corner to be able to delete it.',
                        buttons: []
                    },]
                  },
            { id: 'describe-patch', type: "menu", treeDepth: 5, 
              colour: palette.pearl,
              description: "Tap the patch you want to describe.",
              buttons: [],
            },
                  { id: 'unknown-patch-highlighted', type: "stateChange",
                    display: {function: 'describe-patch', state: false},
                    modifications: [
                      { menu: 'describe-patch',
                        description: 'This patch is undescribed. Do you want to describe it?',
                        buttons: topMenuPatchTypeButtons,
                      },
                    ]
                  },
                  { id: 'describe-patch-highlighted', type: "stateChange",
                    display: {function: 'describe-patch', state: false},
                    modifications: [
                      { menu: 'describe-patch',
                        description: 'This patch is {{selected-patch-type}}. Do you want to redescribe it?',
                        buttons: topMenuPatchTypeButtons,
                      },
                    ]
                  },
                  { id: 'patch-described', type: "stateChange",
                    display: {function: 'describe-patch', state: false}, 
                    modifications: [
                      { menu: 'describe-patch',
                        default: true,
                      },
                    ]
                  },
                  { id: 'new-patch-described', type: "stateChange",
                    display: {function: 'patches', state: false}, //called after creating a patch so that the button is reset and we can draw more patches
                    modifications: []
                  },
          { id: 'delete-patch', type: "menu", treeDepth: 4, 
            colour: palette.skyBlue,
            description: 'Tap the patch you want to delete.',
            buttons: [],
          },
                { id: 'delete-patch-highlighted', type: "stateChange",
                  display: {function: 'delete-patch', state: false},
                  modifications: [
                    { menu: 'delete-patch',
                      description: 'Are you sure you want to delete this patch?',
                      buttons: [ { text: 'Yes, delete this patch', menu: 'confirm-delete-patch' } ],
                    },
                  ]
                },
                { id: 'last-patch-deleted', type: "stateChange",
                  display: {function: 'patches', state: false}, //so that the button is reset and we can draw more patches
                  modifications: [
                    { menu: 'patches',
                      description: 'Add your first patch.',
                      buttons: [ { text: "Add patch", menu: 'add-patch' } ]
                    },
                  ]
                },
          { id: 'tidy-patches', type: "menu", treeDepth: 4,
            colour: palette.mistyRose,
            description: 'Draw some patches before you can tidy them.',
            buttons: [],
          },
                      { id: 'tidy-patches-available', type: "stateChange",
                        modifications: [
                          { menu: 'tidy-patches',
                            description: '&apos;Fill&apos; fills all remaining empty areas with new patches. <br>&apos;Grow&apos; grows a patch a bit (more than once if you like). It&apos;s handy if patches next to each other don&apos;t touch.{{tidy_cover_warning}}',
                            buttons: [
                              { text: "Fill", menu: 'tidy-fill-map' },
                              { text: "Grow", menu: 'tidy-grow-patch' },
                            ]
                          },
                        ]
                      },
            { id: 'tidy-fill-map', type: "function", treeDepth: 5,
              colour: palette.seaGreen,
            },
                      { id: 'fill-clicked', type: "stateChange",
                        display: {function: 'tidy-fill-map', state: true},
                      },
            { id: 'tidy-grow-patch', type: "menu", treeDepth: 5,
              colour: palette.skyerBlue,
              description: 'Tap the patch you want to grow a little bit.',
              buttons: [],
            },
          { id: 'help-patch', type: "menu", treeDepth: 4,
            colour: palette.greenYellow,
            description: 'Read how to describe your garden patches or watch a video tutorial.',
            buttons: [
              { text: "Instructions", menu: 'help-patch-instructions' },
              { text: "Video Tutorial", menu: 'help-patch-tutorial' },
            ],
          },
            { id: 'help-patch-instructions', type: "menu", treeDepth: 5,
                colour: palette.champagne,
                description: '<ul class="text-left list-disc pl-1 ml-4"><li>Every area in your garden, including buildings and artificial surfaces, needs to be described as a patch.</li><li>After you have drawn a patch, you need to describe its type.</li><li>If a patch in your garden doesn&apos;t exactly match any of the available patch types, choose the one that seems closest.</li><li>If an area seems to fit more than one patch type, like lawn under mature trees, choose the type that seems most important (in this case probably trees).</li><li>You can&apos;t change an existing patch by putting a new patch on top. The overlapping part of the new patch will disappear, leaving the old one exactly as it was.</li><li>This makes it easy to draw new patches up against old ones. Overlap a bit when you draw and they will be right up against each other.</li><li>If you get something wrong, you can change either the shape or the type of a patch - use the Change menu.</li><li>If you find it hard to position patches, try zooming in more (+/- icons, mouse-wheel, or pinch on touch-screens).</li></ul>',
                buttons: [],
            },
            { id: 'help-patch-tutorial', type: "menu", treeDepth: 5,
              colour: palette.babyBlue,
              buttons: [],
            },
                    { id: 'tutorial-clicked', type: "stateChange",
                      display: {function: 'help-patch-tutorial', state: true},
                    },                
          { id: 'animal-sightings', type: "menu", treeDepth: 3,
            colour: palette.mintGreen,
            description: 'To tell us about animals you have seen, you must first draw the boundary.',
            buttons: [],
          },
          { id: 'features', type: "menu", treeDepth: 3,
            colour: palette.salmon,
            description: 'To tell us about features in your garden, you must first draw the boundary.',
            buttons: [],
          },    
            { id: 'other-features', type: "function", treeDepth: 3,
              colour: palette.apricot,
            },  
                    { id: 'other-features-clicked', type: "stateChange",
                      display: {function: 'other-features', state: true},
                    },                
      { id: 'life-saved', type: "menu", treeDepth: 2,
        colour: palette.lightOrange,
        description: "You need to describe your garden - at least one patch - before we can estimate the life it saves.",
        buttons: []
      },
                    { id: 'life-saved-unavailable', type: "stateChange",
                      modifications: [
                        { menu: 'life-saved',
                          default: true,
                        },
                      ]
                    },
                    { id: 'life-saved-available', type: "stateChange",
                      modifications: [
                        { menu: 'life-saved',
                          description: "Choose species.{{life_cover_warning}}",
                          buttons: [
                            { text: 'Sparrows', menu: 'sparrow-life-saved' },
                            { text: 'Humans', menu: 'human-life-saved' },
                            { text: 'About scores', menu: 'about-scores' }
                          ]
                        }
                      ]
                    },
        { id: 'sparrow-life-saved', type: "menu", treeDepth: 3,
          colour: palette.khaki,
          description: '<div class="flex items-center justify-center">' + animatedSpinner + '<i>Calculating sparrow scores…</i></div>',
          buttons: []
        },
                  { id: 'sparrow-suitability-model-data-available', type: "stateChange",
                    modifications: [{ 
                        menu: 'sparrow-life-saved',
                        description: 'Your garden&apos;s overall score is <span class="text-purple-800">{{sparrow-suitability.overall-score}}%</span>.<br>Each spot on the map gets a score for how well it might support house sparrows. Zoom in for more detail and select icons for more information.',
                        buttons: [ { text: "How sparrow scores are calculated", menu: 'sparrow-score-details' } ]
                    },]
                  },
                  { id: 'sparrow-suitability-model-calculating', type: "stateChange",
                    modifications: [{ 
                        menu: 'sparrow-life-saved',
                        default: true
                    },]
                  },
                  { id: 'sparrow-suitability-model-failed', type: "stateChange",
                    modifications: [{ 
                        menu: 'sparrow-life-saved',
                        description: 'The sparrow model failed to run. Our engineers have been made aware of this and are looking into it.',
                        buttons: []
                    },]
                  },
                  { id: 'sparrow-suitability-impact-model-data-available', type: "stateChange",
                    modifications: [{ 
                        menu: 'sparrow-life-saved',
                        description: 'Your current planned changes would {{sparrow-suitability-impact.change-direction}} your overall sparrow score by <span class="text-purple-800">{{sparrow-suitability-impact.overall-score}}%</span>.<br>Zoom and select map icons for more info.<br>For your current real scores, leave planning mode.',
                        buttons: [ { text: "How sparrow scores are calculated", menu: 'sparrow-score-details' } ]
                    },]
                  },
                  { id: 'sparrow-suitability-impact-model-calculating', type: "stateChange",
                    modifications: [{ 
                        menu: 'sparrow-life-saved',
                        default: true
                    },]
                  },
                  { id: 'sparrow-suitability-impact-model-failed', type: "stateChange",
                    modifications: [{ 
                        menu: 'sparrow-life-saved',
                        description: 'The sparrow impact model failed to run. Our engineers have been made aware of this and are looking into it.',
                        buttons: []
                    },]
                  },    
          { id: 'sparrow-score-details', type: "menu", treeDepth: 4,
            colour: palette.lightRed,
            description: '<div class="text-left">The sparrow scores come from a calculation based on two sources: (1) <a class="underline text-blue-600" href="https://doi.org/10.1098/rspb.2018.2911">scientific observations</a> of house sparrows in areas near Glasgow by Jason Matthiopoulos and colleagues from Glasgow university; and (2) information reported by users of this app about where sparrows are often seen. So, when you describe your own garden and report your own sparrow observations, you are directly helping us to better understand sparrows, in a way that improves the app. <br><br>Scores of 50% represent average sparrow habitat. Higher scores indicate better-than-average conditions, while lower scores suggest less suitable areas.<br><br>The system has learnt over time to be better at predicting where sparrows are. For example, in the original Glasgow observations, it wasn&apos;t entirely clear if grass was good for sparrows, and it looked like maybe it was not, but thanks to information from app users, it&apos;s now clear that sparrows can benefit from grass.<br><br>You might have high scores but anyway not see many sparrows, because sparrows also depend on other things, like what&apos;s nearby outside your garden. Comparing percentage scores gives us a useful guide to suitability for sparrows of different areas, but bear in mind that these scores are estimates that work on average but not in every case.<br><br>The current knowledge inside the calculation system can be summarised as follows.<ul class="list-disc pl-1 ml-4"><li>Excellent habitats: Trees and bushes (with bushes including cultivated beds).</li><li>Good habitats: hedges and grass.</li><li>Poor habitat: artificial surfaces.</li><li>Unclear habitat: roofs (users do not report many sparrows on roofs but we suspect they might not spot them there).</li><li>Even if a spot does not have a hedge or a roof, being near to hedges and roofs is useful.</li></ul><br>For calculating distance to roofs, the system uses both buildings you have added and other buildings it knows about from a digital map of UK buildings.<br><br>For more information about how to help house sparrows, see the <a class="underline text-blue-600" href="https://www.housesparrowscience.com/help-your-sparrows/">Glasgow House Sparrow Project</a>.</div>',
            buttons: []
          },
        { id: 'human-life-saved', type: "menu", treeDepth: 3,
          colour: palette.lightYellow,
          description: '<div class="flex items-center justify-center">' + animatedSpinner + '<i>Calculating human life scores…</i></div>',
          buttons: []
        },
                  { id: 'human-life-saved-model-data-available', type: "stateChange",
                    modifications: [{ 
                        menu: 'human-life-saved',
                        description: 'Your garden saves roughly <span class="text-purple-800">{{human-life-saved.overall-score}}</span> of human life per year. Zoom and select map icons for more info.<br>For comparison, these both save roughly 4 days of human life: switching a London to Milan return trip from flight to train; switching 50 beef burgers to veggie.',
                        buttons: [ { text: "How human life scores are calculated", menu: 'human-score-details' } ]
                    },]
                  },
                  { id: 'human-life-saved-model-calculating', type: "stateChange",
                    modifications: [{ 
                        menu: 'human-life-saved',
                        default: true
                    },]
                  },
                  { id: 'human-life-saved-model-failed', type: "stateChange",
                    modifications: [{ 
                        menu: 'human-life-saved',
                        description: 'The human model failed to run. Our engineers have been made aware of this and are looking into it.',
                        buttons: []
                    },]
                  },
                  { id: 'human-life-saved-impact-model-data-available', type: "stateChange",
                    modifications: [{ 
                        menu: 'human-life-saved',
                        description: 'Your current planned changes would {{human-life-saved-impact.change-direction}} the overall life saved by roughly <span class="text-purple-800">{{human-life-saved-impact.overall-score}}</span> per year.<br>Zoom and select map icons for more info.<br>For your current real scores, leave planning mode.',
                        buttons: [ { text: "How human life scores are calculated", menu: 'human-score-details' } ]
                    },]
                  },
                  { id: 'human-life-saved-impact-model-calculating', type: "stateChange",
                    modifications: [{ 
                        menu: 'human-life-saved',
                        default: true
                    },]
                  },
                  { id: 'human-life-saved-impact-model-failed', type: "stateChange",
                    modifications: [{ 
                        menu: 'human-life-saved',
                        description: 'The human impact model failed to run. Our engineers have been made aware of this and are looking into it.',
                        buttons: []
                    },]
                  },   
          { id: 'human-score-details', type: "menu", treeDepth: 4,
            colour: palette.cyan,
            description: '<div class="text-left">The rough amount of human life your garden saves by safely storing carbon pollution is based on two sets of scientific studies.<br><br>Corey Flude and colleagues from the University of Guelph <a class="underline text-blue-600" href="https://www.mdpi.com/2071-1050/14/19/12423">in 2022 reviewed<\a> how much carbon is stored per year by different garden plants. Our specialist examined their findings (see their Table 9) and we have directly adopted most of their figures. They found very similar average values for trees and shrubs, and their results were more reliable for trees due to there being more data, so for hedges and bushes we use the same figure as for trees.<br><br>The second set of studies was <a class="underline text-blue-600" href="https://news.westernu.ca/2023/08/climate-change-human-deaths/">reviewed in 2023<\a> by Joshua Pearce and Richard Parncutt from universities in Canada and Austria. They estimate, with a very wide margin of error, that releasing 1000 tons of carbon leads to one human death this century, through causes such as heat waves, famine due to crop failure, forest fires, floods, and hospital power outages. The <a class="underline text-blue-600" href="https://www.nature.com/articles/s41467-021-24487-w">most important study<\a> (by Daniel Bressler of Columbia University) shows how extreme heat directly kills predictable numbers.<br><br>We combine the plant carbon-storage figures with the 1000 ton rule and the pre-pandemic <a class="underline text-blue-600" href="https://data.who.int/indicators/i/90E2E48">measurement<\a> of a human life lasting on average 73 years, to find that growing grass saves on average 4 minutes of human life per square metre per year, and trees, bushes, and hedges 7 minutes. Figures can vary quite a lot, and the scores we provide will not apply in all settings.<br><br>As the <a class="underline text-blue-600" href="https://doi.org/10.1016/j.spc.2021.07.017">burgers<\a> and <a class="underline text-blue-600" href="https://www.ecopassenger.org/">Milan<\a> trip comparisons indicate (above), unless you have a very large garden, you can have much more personal impact in other ways. Further, as <a class="underline text-blue-600" href="https://doi.org/10.1002/bse.2785">another study<\a> shows, thinking about offsetting personal carbon isn’t a helpful way to move towards the important changes society needs to make. But, if you do carry out the kind of mini-rewilding project that would improve your garden&apos;s carbon life score, it would likely have further benefits, such as helping other local wildlife (sparrows and more). Further, many small actions together can make a difference.</div>',
            buttons: []
          },

        { id: 'about-scores', type: "menu", treeDepth: 3,
          colour: palette.thistle,
          description: "The scores are estimates, but the numbers are useful because the higher they are, the better the garden can support life, even if we can't be sure by exactly how much. Go to Sparrows or Humans for information about how scores are calculated.",
          buttons: []
        },
      { id: 'plan-garden', type: "menu", treeDepth: 2,
        colour: palette.paleRose,
        description: 'When you have drawn some patches, you can plan changes to your garden to see how it would affect the life scores.',
        buttons: [],
      },
                { id: 'plan-garden-no-cover', type: "stateChange",
                  modifications: [{ 
                    menu: 'plan-garden',
                    default: true
                  },]
                },
                { id: 'plan-garden-some-cover', type: "stateChange",
                  modifications: [{ 
                      menu: 'plan-garden',
                      description: 'You can plan changes to your garden to see how it would affect the life scores.{{plan_cover_warning}}',
                      buttons: [{ text: 'Start planning', menu: 'start-planning' },]
                  },]
                },
                { id: 'plan-garden-active', type: "stateChange",
                  modifications: [{ 
                    menu: 'plan-garden',
                    description: 'You are now planning changes to your garden, so you can see how they would affect the life scores.<br>Use the normal tools to change the garden. The changes will only affect your plan, not the description of how your garden really is. To change the description of how your garden really is, stop planning.',
                    buttons: [ 
                      { text: 'Stop planning', menu: 'stop-planning' },
                      { text: 'Reset plan', menu: 'reset-plan' },
                    ]
                  },]
                },
                { id: 'plan-garden-not-planning', type: "stateChange",
                  modifications: [{ 
                      menu: 'plan-garden',
                      description: 'You can re-enter planning mode so that you can experiment with planning changes without changing the description of how your garden really is. Then, when you look at your life-saved scores, you can see how your plan would change them.',
                      buttons: [
                        { text: 'Return to planning', menu: 'start-planning' },
                        { text: 'Reset plan', menu: 'reset-plan' },
                      ]
                  },]
                },
                { id: 'plan-garden-not-planning-existing-edited', type: "stateChange",
                  modifications: [{ 
                      menu: 'plan-garden',
                      description: 'You can plan changes to your garden to see how it would affect the life scores.<br><br>Since you were last planning changes, you also updated the description of your real garden. You may wish to reset your plan, so it becomes identical to your real garden. This will overwrite previous plans you made.',
                      buttons: [
                        { text: 'Return to planning', menu: 'start-planning' },
                        { text: 'Reset plan', menu: 'reset-plan' },
                      ]
                  },]
                },
                /* quirky stateChange just to open the plan-garden menu */
                { id: 'plan-garden-open', type: "stateChange",
                  display: {function: 'plan-garden', state: false}, 
                },
        { id: 'reset-plan', type: "menu",  treeDepth: 3,
          colour: palette.honeydew,
          description: 'Are you sure you want to reset your plan? It will become the same as your real garden, meaning you will lose planned changes.',
          buttons: [{ text: 'Yes, reset the plan', menu: 'confirm-reset-plan' },],
        },
  ];

  // add the boundary and patchcorner menus to the topMenuAreas
  topMenuData.push(
    ...cornerShapeMenu('boundary', 'direct', 4), 
    ...cornerShapeMenu('boundary', 'cross', 4), 
    ...cornerShapeMenu('boundary', 'walk', 4),
    ...cornerShapeMenu('patch', 'direct', 5),
    ...cornerShapeMenu('patch', 'cross', 5), 
    ...cornerShapeMenu('patch', 'walk', 5),
  );

  // add the menus for each gpap layer
  gpapLayers.forEach(layer => {
    topMenuData.push(...gpapMenu(layer.id, layer.treeDepth, layer.panelColour));
  });

  // Assign colours to each top menu panel from the palette. This saves having to do it manually, which is particularly
  // difficult for programatically generated sections like the cornerShapeMenu and gpapMenu
  /*
  const paletteKeys = Object.keys(palette);
  topMenuData.forEach((menuArea, index) => {
    if (menuArea.type === 'menu') {
        const nextColorKey = paletteKeys[(index + 1) % paletteKeys.length];
        menuArea.colour = palette[nextColorKey];
    }
  });
  */

    // these are defined here in order not to have to trawl through GardenMap to find them
  export const dynamicStrings = {
    'editing-existing-when-plan-started-warning': '<span class="text-red-800">Warning! You have started to plan changes to your garden, implying you had already finished describing your garden as it currently is. If you change your real garden description, the comparison with the planned changes might not make sense.</span><br>',
    'tidy_cover_warning': '<br><span class="text-red-800">Tidying may work better once patches cover more of your garden (patches now cover only {{mapCoveragePercent}}% of it).</span>',
    'plan_cover_warning': '<br><br>You have only described {{mapCoveragePercent}}% of your garden&apos;s area. Before planning changes, it&apos;s advised to complete your garden&apos;s description (you can use the tidy function).',
    'life_cover_warning': '<br>You will only get life scores for the {{mapCoveragePercent}}% of your garden that you have described with patches.',
  };

  // get the colours for tailwind
  export const topMenuColours = topMenuData.reduce((colours, menuArea) => {

    if(menuArea.colour) {
      colours[menuArea.id] = menuArea.colour;
    }
    return colours;
  }, {});

  export const topMenuAreas = topMenuData.filter(menuArea => menuArea.type === 'menu');
  export const topMenuStateChanges = topMenuData.filter(menuArea => menuArea.type === 'stateChange');
  
