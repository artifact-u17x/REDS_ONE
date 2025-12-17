import { UAParser } from 'ua-parser-js';

export function parseUserAgent() {

    const uaString = navigator.userAgent;

    const parser = new UAParser(uaString);
    const result = parser.getResult();
    const deviceJson = {
        userAgent: uaString,
        browserName: result.browser.name,
        browserVersion: result.browser.version,
        osName: result.os.name,
        osVersion: result.os.version,
        deviceType: result.device.type || 'desktop', // Default to 'desktop' if not specified
        deviceBrand: result.device.vendor,
        deviceModel: result.device.model,
        engineName: result.engine.name,
        engineVersion: result.engine.version,
        isTouchScreen: 'ontouchstart' in window || navigator.maxTouchPoints > 0
    };
    return deviceJson;
}