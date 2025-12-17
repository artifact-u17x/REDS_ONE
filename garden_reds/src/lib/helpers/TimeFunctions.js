function formatNumberWithFractions(num) {
    // Handle negative numbers
    const isNegative = num < 0;
    num = Math.abs(num);
    
    // Split into whole and decimal parts
    const wholePart = Math.floor(num);
    const decimalPart = num - wholePart;
    // Round decimal to nearest quarter
    let fraction = '';
    if (decimalPart >= 0.875) {
        return isNegative ? `-${wholePart + 1}` : `${wholePart + 1}`;
    } else if (decimalPart >= 0.625) {
        fraction = '¾';
    } else if (decimalPart >= 0.375) {
        fraction = '½';
    } else if (decimalPart >= 0.125) {
        fraction = '¼';
    } else {
        return isNegative ? `-${wholePart}` : `${wholePart}`;
    }
    
    // Construct final string
    const wholePartStr = wholePart === 0 ? '' : `${wholePart}`;
    return isNegative ? `-${wholePartStr}${fraction}` : `${wholePartStr}${fraction}`;
}

export const getTimeStringFromMinutes = (totalMinutes) => {

    let timeString = '';
    if (totalMinutes < 60) {
        const minutes = formatNumberWithFractions(totalMinutes);
        timeString = `${minutes} minute${minutes === '1' ? '' : 's'}`;
    } else if (totalMinutes < 1440) { // 24 hours * 60 minutes
        const hours = formatNumberWithFractions(totalMinutes / 60);
        timeString = `${hours} hour${hours === '1' ? '' : 's'}`;
    } else if (totalMinutes < 10080) { // 7 days * 24 hours * 60 minutes
        const days = formatNumberWithFractions(totalMinutes / 1440);
        timeString = `${days} day${days === '1' ? '' : 's'}`;
    } else if (totalMinutes < 43200) { // 30 days * 24 hours * 60 minutes
        const weeks = formatNumberWithFractions(totalMinutes / 10080);
        timeString = `${weeks} week${weeks === '1' ? '' : 's'}`;
    } else if (totalMinutes < 525600) { // 365 days * 24 hours * 60 minutes
        const months = formatNumberWithFractions(totalMinutes / 43200);
        timeString = `${months} month${months === '1' ? '' : 's'}`;
    } else {
        const years = formatNumberWithFractions(totalMinutes / 525600);
        timeString = `${years} year${years === '1' ? '' : 's'}`;
    }

    return timeString;
}