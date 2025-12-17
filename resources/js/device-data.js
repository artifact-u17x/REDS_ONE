document.addEventListener('DOMContentLoaded', function() {

    const deviceDataElement = document.getElementById("deviceData");
    if (deviceDataElement) {

        let deviceDataHtml = 'Device data is not available';
        let deviceData = JSON.parse(JSON.parse(deviceDataElement.getAttribute('data-device-data')));
        console.log(deviceData);
        if(deviceData ) {

            deviceDataHtml = Object.keys(deviceData).map(key => {
                const formattedKey = key.replace(/([A-Z])/g, ' $1').replace(/^./, str => str.toUpperCase());
                return `
                    <p class="text-sm"><span class="font-bold">${formattedKey}:</span> ${deviceData[key]}</p>
                `;
            }).join('');
        } 

        deviceDataElement.innerHTML = '<div style="border-color: #6B7280;" class="mb-4 py-1 px-3 border rounded shadow-sm text-gray-700">' + deviceDataHtml + '</div>';
    }
});