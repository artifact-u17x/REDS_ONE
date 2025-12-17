document.addEventListener('DOMContentLoaded', function() {

    const layerMetadataElement = document.getElementById("layerMetadata");
    if (layerMetadataElement) {

        let layerMetadataHtml = 'Garden layer metadata not available';
        let layerMetadata = JSON.parse(JSON.parse(layerMetadataElement.getAttribute('data-layer-metadata')));
        if(layerMetadata && layerMetadata.length > 0) {

            layerMetadataHtml = layerMetadata.map(layer => {
                const answersHtml = layer.answers.map(answer => {
                    return `
                        <p class="font-bold text-sm">${answer.question}</p>
                        <p class="text-gray-700 text-sm">${answer.selected_option.label}</p>
                    `;
                }).join('');
                return `
                    <div class="mb-4 py-1 px-3 border rounded-lg shadow-sm">
                        <h2 class="font-bold text-md text-gray-600 italic capitalize">${layer.layer.replace(/-/g, ' ')}${layer.version !== 'na' ? ` (${layer.version})` : ''}</h2>
                        ${answersHtml}
                    </div>
                `;
            }).join('');
        } 

        layerMetadataElement.innerHTML = '<div style="border-color: #6B7280;" class="mb-4 py-1 px-3 border rounded shadow-sm text-gray-700">' + layerMetadataHtml + '</div>';
    }
});