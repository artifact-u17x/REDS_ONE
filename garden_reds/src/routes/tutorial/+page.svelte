<script>

    // 2025-04-02 Redundant. 
    // Tutorial has moved to a component

    import { onMount } from "svelte";

    import BottomMenu from '$lib/components/BottomMenu.svelte'
    import { addProgressMarker } from '$lib/helpers/ProgressMarkerManager';


    let vimeoPlayer;

    onMount(() => {
        // Load Vimeo Player API
        const script = document.createElement("script");
        script.src = "https://player.vimeo.com/api/player.js";
        script.onload = initVimeoPlayer;
        document.body.appendChild(script);
    });

    function initVimeoPlayer() {
        const iframe = document.getElementById("vimeo-player");
        if (!iframe) return;

        vimeoPlayer = new window.Vimeo.Player(iframe);

        // Listen for video completion
        vimeoPlayer.on("ended", () => {
            (async () => {
                await addProgressMarker('watched-tutorial');
            })();
        });
    }

    
</script>

<div class="flex flex-col touch-none" style="height:100vh;height:100dvh;">
    <main class="p-2 overflow-auto flex flex-grow flex-col touch-pan-y">
        <iframe
            id="vimeo-player"
            src="https://player.vimeo.com/video/1057504270?badge=0&autopause=0&player_id=0&app_id=58479"
            width="100%"
            height="100%"
            frameborder="0"
            allow="autoplay; fullscreen"
            allowfullscreen
            >
        </iframe>
    </main>
    <BottomMenu page='tutorial' />
</div>
