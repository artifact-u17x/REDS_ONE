<script>
    import { onMount, onDestroy } from 'svelte';

    let panelStyle = {
        left: '8px',
        bottom: '8px',
    };

    let startX = 0;
    let startY = 0;

    let isDragging = false;

    // Restore position from localStorage
    onMount(() => {
        //const savedPosition = localStorage.getItem('panelPosition');
        //if (savedPosition) {
        //    panelStyle = JSON.parse(savedPosition);
        //}
    });

    function onMouseDown(event) {
        isDragging = true;
        startX = event.clientX; //- parseInt(panelStyle.left);
        startY = event.clientY; //- parseInt(panelStyle.bottom);
        document.querySelector('.draggable-panel').classList.add('dragging');
        document.body.style.cursor = 'grabbing'; // Closed hand cursor
console.log(event);
    }

    function onMouseMove(event) {
        if (!isDragging) return;

        const parentRect = document.querySelector('.draggable-panel').parentElement.getBoundingClientRect();
        const panelRect = document.querySelector('.draggable-panel').getBoundingClientRect();

        let newLeft = event.clientX - startX;
        let newBottom = -(event.clientY - startY);
        console.log(event.clientX, startX);
        // Boundary checks
        if (newLeft < 0) newLeft = 0;
        if (newLeft + panelRect.width > parentRect.width) newLeft = parentRect.width - panelRect.width;
        if (newBottom < 0) newBottom = 0;
        if (newBottom + panelRect.height > parentRect.height) newBottom = parentRect.height - panelRect.height;

        panelStyle.left = newLeft + 'px';
        panelStyle.bottom = newBottom + 'px'; // Adjust for bottom alignment


    }

    function onMouseUp() {
        if (isDragging) {
            isDragging = false;
            localStorage.setItem('panelPosition', JSON.stringify(panelStyle));
            document.querySelector('.draggable-panel').classList.remove('dragging');
            document.body.style.cursor = ''; // Reset cursor
        }
    }

    // Add event listeners for mousemove and mouseup on the document
    onMount(() => {
        document.addEventListener('mousemove', onMouseMove);
        document.addEventListener('mouseup', onMouseUp);
    });

    // Remove event listeners when the component is destroyed
    onDestroy(() => {
        document.removeEventListener('mousemove', onMouseMove);
        document.removeEventListener('mouseup', onMouseUp);
    });
</script>

<div class="draggable-panel absolute bottom-[8px] left-[8px] right-[8px] sm:w-[400px] p-2 bg-white text-gray-700 z-30 rounded-[2px] text-sm"
    style="left: {panelStyle.left}; bottom: {panelStyle.bottom};"
    on:mousedown={onMouseDown}
    role="dialog"
>
    <div class="drag-handle absolute top-0 left-1/2 transform -translate-x-1/2">
        <svg class="drag-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
            <path d="M4 9h16v2H4zm0 4h16v2H4z"/>
        </svg>
    </div>
    <h2 class="font-medium">Task</h2>
    <p>This is a paragraph of text describing the task.</p>
</div>

<style>
    .draggable-panel {
        background: white;
        cursor: grab;
    }

    .dragging {
        cursor: grabbing;
    }

    .drag-handle {
        cursor: grab;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 4px;
        background-color: #f0f0f0;
        border-bottom: 1px solid #ccc;
    }

    .drag-icon {
        width: 24px;
        height: 24px;
        fill: #888;
    }

    .tick-container {
        display: inline-block;
        margin-left: 10px;
        opacity: 0;
        animation: fadeIn 1s forwards;
    }

    .tick {
        fill: green;
        width: 24px;
        height: 24px;
    }

    @keyframes fadeIn {
        to {
            opacity: 1;
        }
    }
</style>