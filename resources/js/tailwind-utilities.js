class TailwindUtilities {

    static getTextColorClass(classList) {
        for (var i = 0; i < classList.length; i++) {
            if (classList[i].startsWith('text-')) {
                return classList[i];
            }
        }
        return null;
    }
}

window.TailwindUtilities = TailwindUtilities;
