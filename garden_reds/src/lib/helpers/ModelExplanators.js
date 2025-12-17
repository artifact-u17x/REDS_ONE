import { getTimeStringFromMinutes } from '$lib/helpers/TimeFunctions';

const modelTable = [
    { name: 'bushes', type: 'area', natLang: 'bushes' },
    { name: 'trees', type: 'area', natLang: 'trees' },
    { name: 'hedge', type: 'area', natLang: 'hedges' },
    { name: 'building', type: 'area', natLang: 'roofing' },
    { name: 'lawn', type: 'area', natLang: 'grass' },
    { name: 'artificial-surface', type: 'area', natLang: 'artificial surfaces' },
    { name: 'hedge-distance', type: 'distance', natLang: 'hedges' },
    { name: 'building-distance', type: 'distance', natLang: 'roofs' }
];

const lowCoefThreshold = 0.15
const highCoefThreshold = 1.0

export function generateSparrowExplanator(modelInput, modelScore, modelCoefficients) {
    console.log(modelCoefficients)
    console.log(modelInput)
    console.log(modelScore)
    if (modelInput['cultivated-bed'] > 0) {
      modelInput['bushes'] = modelInput['bushes'] + modelInput['cultivated-bed'];
    }
    
    const getQuantifier = (value) => {
        if (value < 0.2) return 'some ';
        if (value < 0.5) return 'some ';
        if (value < 0.8) return 'plenty of ';
        if (value < 1) return 'mainly ';
        if (value === 1) return 'entirely ';
        return '';
    };
  
    // Define scoreQuality
    let scoreQuality;
    if (modelScore < 0.2) scoreQuality = "a very bad";
    else if (modelScore < 0.35) scoreQuality = "a bad";
    else if (modelScore < 0.45) scoreQuality = "a poor";
    else if (modelScore < 0.55) scoreQuality = "an average";
    else if (modelScore < 0.65) scoreQuality = "a decent";
    else if (modelScore < 0.8) scoreQuality = "a good";
    else scoreQuality = "a very good";
  
  
    // Construct parts of the string
    let outputString = `This area has ${scoreQuality} score.`;
    
    // Parse the coefficients
    const coefficientValues = modelCoefficients.split(' ').map(coef => parseFloat(coef));
    // Define the order of coefficients according to the comment
    const coefficientOrder = ['intercept', 'hedge', 'lawn', 'trees', 'building', 'artificial-surface', 'bushes', 'hedge-distance', 'building-distance'];
    
    // Create a map of variable names to their coefficients
    const coefficientMap = {};
    coefficientOrder.forEach((name, index) => {
        coefficientMap[name] = coefficientValues[index];
    });
    
    // Prepare lists for the four categories
    const helpALot = [];
    const helpSomewhat = [];
    const hinderALot = [];
    const hinderSomewhat = [];
    
    // Process each area type variable
    modelTable.forEach(item => {
        if (item.type === 'area' && modelInput[item.name] > 0) {
            const coefficient = coefficientMap[item.name];
            const absCoefficient = Math.abs(coefficient);
            
            // Skip if coefficient is too small
            if (absCoefficient < lowCoefThreshold) return;
            
            const quantifier = getQuantifier(modelInput[item.name]);
            const description = `${quantifier}${item.natLang}`;
            
            if (coefficient >= highCoefThreshold) {
                helpALot.push(description);
            } else if (coefficient >= lowCoefThreshold) {
                helpSomewhat.push(description);
            } else if (coefficient <= -highCoefThreshold) {
                hinderALot.push(description);
            } else if (coefficient <= -lowCoefThreshold) {
                hinderSomewhat.push(description);
            }
        }
    });
    
    // Create explanation strings for each category
    let factorsExplanation = '';
    
    if (helpALot.length > 0) {
        factorsExplanation += ` These things help a lot: ${helpALot.join('; ')}.`;
    }
    
    if (helpSomewhat.length > 0) {
        factorsExplanation += ` These things help somewhat: ${helpSomewhat.join('; ')}.`;
    }
    
    if (hinderALot.length > 0) {
        factorsExplanation += ` These things hinder a lot: ${hinderALot.join('; ')}.`;
    }
    
    if (hinderSomewhat.length > 0) {
        factorsExplanation += ` These things hinder somewhat: ${hinderSomewhat.join('; ')}.`;
    }
    
    outputString += factorsExplanation;
    
    // Add cultivated beds explanation if they exist
    if (modelInput['cultivated-bed'] > 0) {
      outputString += " (Cultivated beds count as bushes for this calculation.)";
    }
    
    // distancePart
    let distancePart = "";
    const hedgeDistance = modelInput['hedge-distance'];
    const buildingDistance = modelInput['building-distance'];
  
    if (!(hedgeDistance >= 10 && hedgeDistance < 20 && buildingDistance >= 10 && buildingDistance < 20)) {
      
      // Define impact variables based on coefficients
      const hedgeDistanceCoef = coefficientMap['hedge-distance'];
      const buildingDistanceCoef = coefficientMap['building-distance'];
      
      // Determine impacts for both roof and hedge
      const nearRoofImpact = buildingDistanceCoef > 0 
          ? (Math.abs(buildingDistanceCoef) > 0.5 ? "very bad" : "bad") 
          : (Math.abs(buildingDistanceCoef) > 0.5 ? "very good" : "good");
          
      const farRoofImpact = buildingDistanceCoef < 0 
          ? (Math.abs(buildingDistanceCoef) > 0.5 ? "very bad" : "bad") 
          : (Math.abs(buildingDistanceCoef) > 0.5 ? "very good" : "good");
          
      const nearHedgeImpact = hedgeDistanceCoef > 0 
          ? (Math.abs(hedgeDistanceCoef) > 0.5 ? "very bad" : "bad") 
          : (Math.abs(hedgeDistanceCoef) > 0.5 ? "very good" : "good");
          
      const farHedgeImpact = hedgeDistanceCoef < 0 
          ? (Math.abs(hedgeDistanceCoef) > 0.5 ? "very bad" : "bad") 
          : (Math.abs(hedgeDistanceCoef) > 0.5 ? "very good" : "good");
      
      let distanceRoof = "";
      let distanceHedge = "";
  
      if (buildingDistance < 5 ) {
        distanceRoof = `very near to a roof, which is ${nearRoofImpact}`;
      } else if (buildingDistance < 10) {
        distanceRoof = `near to a roof, which is ${nearRoofImpact}`;
      } else if (buildingDistance >= 20) {
        distanceRoof = `far from any roof, which is ${farRoofImpact}`;
      }
  
      if (hedgeDistance < 5 ) {
        distanceHedge = `very near to a hedge, which is ${nearHedgeImpact}`;
      } else if (hedgeDistance < 10 ) {
        distanceHedge = `near to a hedge, which is ${nearHedgeImpact}`;
      } else if (hedgeDistance >= 20) {
        distanceHedge = `far from any hedge, which is ${farHedgeImpact}`;
      }
  
      const distanceLink = (distanceRoof && distanceHedge) ? ", and " : "";
  
      distancePart = `The area is ${distanceRoof}${distanceLink}${distanceHedge}`;
      distancePart = distancePart.trim() + ".";
    }
  
    // Add distancePart with proper spacing
    if (distancePart) {
      outputString += " " + distancePart;
    }
  
    // Water
    if (modelInput['water'] > 0) {
        outputString += " Water does not influence the sparrow score because we don't have enough information.";
    }    
    return outputString;
}

export function generateSparrowExplanatorPlannedChanges(modelInput, modelScore, modelCoefficients) {
    console.log(modelCoefficients);
    
    if(modelScore === 0) return "The planned changes do not affect this area.";
    
    // Add any changes in cultivated beds to bushes
    if (modelInput['cultivated-bed'] !== 0) {
      modelInput['bushes'] = modelInput['bushes'] + modelInput['cultivated-bed'];
    }
    
    const getQuantifier = (value) => {
        const absValue = Math.abs(value);
        if (absValue < 0.2) return 'some ';
        if (absValue < 0.5) return 'some ';
        if (absValue < 0.8) return 'plenty of ';
        if (absValue < 1) return 'mainly ';
        if (absValue === 1) return 'entirely ';
        return '';
    };
    
    // Parse the coefficients
    const coefficientValues = modelCoefficients.split(' ').map(coef => parseFloat(coef));
    // Define the order of coefficients according to the comment from previous function
    const coefficientOrder = ['intercept', 'hedge', 'lawn', 'trees', 'building', 'artificial-surface', 'bushes', 'hedge-distance', 'building-distance'];
    
    // Create a map of variable names to their coefficients
    const coefficientMap = {};
    coefficientOrder.forEach((name, index) => {
        coefficientMap[name] = coefficientValues[index];
    });
    
    // Define scoreQuality
    let scoreQuality;
    if (modelScore < -0.25) scoreQuality = "reduce this area's score a lot";
    else if (modelScore < -0.10) scoreQuality = "reduce this area's score";
    else if (modelScore < -0.005) scoreQuality = "reduce this area's score slightly";
    else if (modelScore < 0) scoreQuality = "reduce this area's score almost imperceptibly";
    else if (modelScore < 0.005) scoreQuality = "improve this area's almost imperceptibly";
    else if (modelScore < 0.10) scoreQuality = "improve this area's score slightly";
    else if (modelScore < 0.25) scoreQuality = "improve this area's score";
    else scoreQuality = "improve this area's score a lot";
    
    // Create the four lists
    const veryGoodList = [];
    const goodList = [];
    const badList = [];
    const veryBadList = [];
        
    // Process area items
    modelTable.forEach(item => {
        if (item.type === 'area' && modelInput[item.name] !== 0) {
            const coefficient = coefficientMap[item.name];
            const isAdding = modelInput[item.name] > 0;
            const quantifier = getQuantifier(modelInput[item.name]);
            const actionText = isAdding ? `adding ${quantifier}${item.natLang}` : `removing ${quantifier}${item.natLang}`;
            
            // Assign to appropriate list based on coefficient and change type
            if ((isAdding && coefficient >= highCoefThreshold) || (!isAdding && coefficient <= -highCoefThreshold)) {
                veryGoodList.push(actionText);
            } else if ((isAdding && coefficient >= lowCoefThreshold && coefficient < highCoefThreshold) || 
                      (!isAdding && coefficient <= -lowCoefThreshold && coefficient > -highCoefThreshold)) {
                goodList.push(actionText);
            } else if ((isAdding && coefficient <= -lowCoefThreshold && coefficient > -highCoefThreshold) || 
                      (!isAdding && coefficient >= lowCoefThreshold && coefficient < highCoefThreshold)) {
                badList.push(actionText);
            } else if ((isAdding && coefficient <= -highCoefThreshold) || (!isAdding && coefficient >= highCoefThreshold)) {
                veryBadList.push(actionText);
            }
        }
    });
    
    // Process distance items
    const hedgeDistance = modelInput['hedge-distance'];
    const buildingDistance = modelInput['building-distance'];
    const hedgeDistanceCoef = coefficientMap['hedge-distance'];
    const buildingDistanceCoef = coefficientMap['building-distance'];
    
    // Handle hedge distance changes
    if (hedgeDistance !== 0) {
        const isIncreasing = hedgeDistance > 0;
        const distanceText = isIncreasing ? 'increasing the distance to hedges' : 'decreasing the distance to hedges';
        
        if ((isIncreasing && hedgeDistanceCoef > 0 && Math.abs(hedgeDistanceCoef) > 0.5) ||
            (!isIncreasing && hedgeDistanceCoef < 0 && Math.abs(hedgeDistanceCoef) > 0.5)) {
            veryGoodList.push(distanceText);
        } else if ((isIncreasing && hedgeDistanceCoef > 0 && Math.abs(hedgeDistanceCoef) <= 0.5) ||
                  (!isIncreasing && hedgeDistanceCoef < 0 && Math.abs(hedgeDistanceCoef) <= 0.5)) {
            goodList.push(distanceText);
        } else if ((isIncreasing && hedgeDistanceCoef < 0 && Math.abs(hedgeDistanceCoef) <= 0.5) ||
                  (!isIncreasing && hedgeDistanceCoef > 0 && Math.abs(hedgeDistanceCoef) <= 0.5)) {
            badList.push(distanceText);
        } else if ((isIncreasing && hedgeDistanceCoef < 0 && Math.abs(hedgeDistanceCoef) > 0.5) ||
                  (!isIncreasing && hedgeDistanceCoef > 0 && Math.abs(hedgeDistanceCoef) > 0.5)) {
            veryBadList.push(distanceText);
        }
    }
    
    // Handle building distance changes
    if (buildingDistance !== 0) {
        const isIncreasing = buildingDistance > 0;
        const distanceText = isIncreasing ? 'increasing the distance to roofs' : 'decreasing the distance to roofs';
        
        if ((isIncreasing && buildingDistanceCoef > 0 && Math.abs(buildingDistanceCoef) > 0.5) ||
            (!isIncreasing && buildingDistanceCoef < 0 && Math.abs(buildingDistanceCoef) > 0.5)) {
            veryGoodList.push(distanceText);
        } else if ((isIncreasing && buildingDistanceCoef > 0 && Math.abs(buildingDistanceCoef) <= 0.5) ||
                  (!isIncreasing && buildingDistanceCoef < 0 && Math.abs(buildingDistanceCoef) <= 0.5)) {
            goodList.push(distanceText);
        } else if ((isIncreasing && buildingDistanceCoef < 0 && Math.abs(buildingDistanceCoef) <= 0.5) ||
                  (!isIncreasing && buildingDistanceCoef > 0 && Math.abs(buildingDistanceCoef) <= 0.5)) {
            badList.push(distanceText);
        } else if ((isIncreasing && buildingDistanceCoef < 0 && Math.abs(buildingDistanceCoef) > 0.5) ||
                  (!isIncreasing && buildingDistanceCoef > 0 && Math.abs(buildingDistanceCoef) > 0.5)) {
            veryBadList.push(distanceText);
        }
    }
    
    // Format the lists
    const formatList = (items) => {
        if (items.length === 0) return '';
        if (items.length === 1) return items[0];
        
        const lastItem = items.pop();
        return `${items.join('; ')}; and ${lastItem}`;
    };
    
    // Construct output parts
    let outputString = `The planned changes ${scoreQuality}.`;
    
    // Add the lists to the output string
    if (veryGoodList.length > 0) {
        outputString += ` Very good changes include: ${formatList(veryGoodList)}.`;
    }
    
    if (goodList.length > 0) {
        outputString += ` Good changes include: ${formatList(goodList)}.`;
    }
    
    if (badList.length > 0) {
        outputString += ` Bad changes include: ${formatList(badList)}.`;
    }
    
    if (veryBadList.length > 0) {
        outputString += ` Very bad changes include: ${formatList(veryBadList)}.`;
    }
    
    // Add cultivated beds explanation if they are changed
    if (modelInput['cultivated-bed'] !== 0) {
        outputString += " (Cultivated beds count as bushes here.)";
    }
    
    // Water
    if (modelInput['water'] !== 0) {
        outputString += " Water does not influence the sparrow score because we don't have enough information.";
    }
    
    return outputString;
}

/*export function generateHumanExplanator(modelInput, modelScore) {

    // modelInput is in m2
    let explanation = '<b>Human Life Saved</b><br>'
    explanation += 'Total minutes saved: ' + modelScore.toFixed(2) + '<br>';
    explanation += Object.entries(modelInput)
      .map(([key, value]) => `${key}: ${value.toFixed(2)}`)
      .join('<br>');

    return explanation;
}*/

const modelTableCarbon = [
    { name: 'bushes', natLang: 'bushes' },
    { name: 'trees', natLang: 'trees' },
    { name: 'hedge', natLang: 'hedges' },
    { name: 'building', natLang: 'buildings' },
    { name: 'lawn', natLang: 'grasses' },
    { name: 'artificial-surface', natLang: 'artificial surfaces' },
    { name: 'cultivated-bed', natLang: 'cultivated beds' },
    { name: 'water', natLang: 'water' },
];

const waterDisclaimer = ' Working out the carbon balance for water such as ponds and streams is difficult because inflow brings carbon, and they can store or emit carbon under different circumstances. Because of this uncertainty, here they are considered neutral.';

const cultivatedBedDisclaimer = ' Working out the carbon balance for cultivated beds is difficult because they can store or emit carbon under different circumstances, depending on what is grown, whether mineral fertilisers are used (best avoided), and whether the soil is dug (also best avoided). Because of this uncertainty, here they are considered neutral.';

export function generateHumanExplanator(modelInput, modelScore) {
    // Get entries that have non-zero values and format them with areas
    const relevantEntries = Object.entries(modelInput)
        .filter(([_, value]) => value > 0)
        .map(([key, value]) => ({
            natLang: modelTableCarbon.find(item => item.name === key)?.natLang || key,
            value: Math.round(value)  // Round to whole square meters
        }));
    
    // Format the list with proper grammar and areas
    let natLangList;
    if (relevantEntries.length === 1) {
        natLangList = `${Math.round(relevantEntries[0].value).toLocaleString()} m² of ${relevantEntries[0].natLang}`;
    } else if (relevantEntries.length === 2) {
        natLangList = `${Math.round(relevantEntries[0].value).toLocaleString()} m² of ${relevantEntries[0].natLang} and ${Math.round(relevantEntries[1].value).toLocaleString()} m² of ${relevantEntries[1].natLang}`;
    } else {
        console.log("relevantEntries.length");
        console.log(relevantEntries.length);
        const lastItem = relevantEntries[relevantEntries.length - 1];
        const otherItems = relevantEntries.slice(0, -1)
            .map(item => `${Math.round(item.value).toLocaleString()} m² of ${item.natLang}`);
        natLangList = `${otherItems.join(', ')}, and ${Math.round(lastItem.value).toLocaleString()} m² of ${lastItem.natLang}`;
    }

    // Format the score with thousands separators and round to whole number
    // remove const formattedScore = Math.round(modelScore).toLocaleString();
    const formattedScore = getTimeStringFromMinutes(Math.abs(modelScore));

    // Build the base explanation
    let explanation = '';
    
    // Only include carbon storage message if it's not a single water or cultivated bed entry
    if (!(relevantEntries.length === 1 && 
          (relevantEntries[0].natLang === 'water' || 
           relevantEntries[0].natLang === 'cultivated beds'))) {
        explanation = `The ${natLangList} here are saving roughly ${formattedScore} of human life every year by storing carbon.`;
    }
    
    // Add water message if present
    if (relevantEntries.length === 1 && relevantEntries[0].natLang === 'water') {
        explanation += waterDisclaimer;
    }

    // Add cultivated beds message if present
    if (relevantEntries.length === 1 && relevantEntries[0].natLang === 'cultivated beds') {
        explanation += cultivatedBedDisclaimer;
    }

    // Add zoom message if multiple items
    if (relevantEntries.length > 1) {
        explanation += ' Zoom in for more detail.';
    }

    return explanation;
}


/*export function generateHumanExplanatorPlannedChanges(modelInput, modelScore) {
  
    // modelInput is in m2
    let explanation = '<b>Human Planned Changes</b><br>'
    explanation += 'Total minutes saved: ' + modelScore.toFixed(2) + '<br>';
    explanation += Object.entries(modelInput)
      .sort(([, valueA], [, valueB]) => valueB - valueA) // Sort by value in descending order
      .map(([key, value]) => `${key}: ${value.toFixed(2)}`)
      .join('<br>');

    return explanation;
}*/

export function generateHumanExplanatorPlannedChanges(modelInput, modelScore) {
    // Check specifically for an object with no entries
    if (Object.entries(modelInput).length === 0) {
        return "No changes are planned to this area.";
    }

    const gains = Object.entries(modelInput)
        .filter(([_, value]) => value > 0)
        .map(([key, value]) => ({
            natLang: modelTableCarbon.find(item => item.name === key)?.natLang || 'unknown type',
            value: value
        }));

    const losses = Object.entries(modelInput)
        .filter(([_, value]) => value < 0)
        .map(([key, value]) => ({
            natLang: modelTableCarbon.find(item => item.name === key)?.natLang || 'unknown type',
            value: Math.abs(value)
        }));
    
    // Format lists with proper grammar
    const formatList = (items) => {
        const names = items.map(item => `${Math.round(item.value).toLocaleString()} m² of ${item.natLang}`);
        if (names.length === 1) return names[0];
        if (names.length === 2) return `${names[0]} and ${names[1]}`;
        return `${names.slice(0, -1).join(', ')}, and ${names.slice(-1)}`;
    };

    // Build the explanation
    // remove const formattedScore = Math.round(Math.abs(modelScore)).toLocaleString();
    const formattedScore = getTimeStringFromMinutes(Math.abs(modelScore));
    let explanation = '';
    
    if (modelScore > 0) {
        explanation = `By replacing ${formatList(losses)} with ${formatList(gains)}, ` +
                     `we will save roughly ${formattedScore} of human life every year.`;
    } else if (modelScore < 0) {
        explanation = `By replacing ${formatList(losses)} with ${formatList(gains)}, ` +
                     `we will lose roughly ${formattedScore} of human life every year.`;
    } else {
        explanation = `Replacing ${formatList(losses)} with ${formatList(gains)} ` +
                     `will have no net effect on human life saving potential.`;
    }

    // Add special messages for water and cultivated beds in the gains
    if (gains.some(item => item.natLang === 'water')) {
        explanation += waterDisclaimer;
    }
    
    if (gains.some(item => item.natLang === 'cultivated beds')) {
        explanation += cultivatedBedDisclaimer;
    }

    // Add disclaimer for artificial surfaces or buildings
    if (gains.some(item => item.natLang === 'artificial surfaces' || item.natLang === 'buildings')) {
        explanation += " Our numbers do not consider switch-over costs, only what plants do over time. " +
                      "If you install a carbon intense artificial surface such as tarmac, concrete, or decking, " +
                      "or build a building, the life cost will be very much more than indicated here.";
    }

    // Add zoom message if multiple changes
    if (gains.length + losses.length > 2) {
        explanation += ' Zoom in for more detail.';
    }

    return explanation;
}

/*export function generateHumanExplanatorPlannedChanges(modelInput, modelScore) {
    console.log('=== ModelInput Debug Information ===');
    console.log('Type:', typeof modelInput);
    console.log('Is null?', modelInput === null);
    console.log('Is undefined?', modelInput === undefined);
    console.log('Keys:', Object.keys(modelInput));
    console.log('Values:', Object.values(modelInput));
    console.log('Full object:', modelInput);
    console.log('Entries:', Object.entries(modelInput));
    console.log('Number of entries:', Object.entries(modelInput).length);
    console.log('Non-zero entries:', Object.entries(modelInput).filter(([_, value]) => value !== 0));
    
    // Test our filtering and transformation logic
    const relevantEntries = Object.entries(modelInput)
        .filter(([_, value]) => value > 0)
        .map(([key, value]) => ({
            natLang: modelTableCarbon.find(item => item.name === key)?.natLang || key,
            value: Math.round(value)
        }));
    console.log('Relevant entries after processing:', relevantEntries);
    console.log('=== End Debug Information ===');

    return "Debug version - check console for output";
}*/