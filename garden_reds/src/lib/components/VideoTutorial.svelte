<script>
    import { createEventDispatcher, onMount } from "svelte";
    import { addProgressMarker } from '$lib/helpers/ProgressMarkerManager';

    let vimeoPlayer;
    let showTutorial = false;
    let flashBackButton = false;
    const dispatch = createEventDispatcher();

    export function show() {
        
        //rewind the video to the beginning
        if (vimeoPlayer) {
            vimeoPlayer.setCurrentTime(0);
            vimeoPlayer.play();
        }

        flashBackButton = false;
        setTimeout(() => {
            flashBackButton = true;
        }, 60000);

        showTutorial = true;

    }

    function initVimeoPlayer() {
        const iframe = document.getElementById("vimeo-player");
        if (!iframe) return;

        vimeoPlayer = new window.Vimeo.Player(iframe);

        // Listen for video completion
        vimeoPlayer.on("ended", () => {
            (async () => {
                await addProgressMarker('watched-tutorial');
                dispatch('tutorialClosed');
            })();
        });
    }

    onMount(() => {
        // Load Vimeo Player API
        const script = document.createElement("script");
        script.src = "https://player.vimeo.com/api/player.js";
        script.onload = initVimeoPlayer;
        document.body.appendChild(script);
    });

    
</script>

<div class:hidden="{!showTutorial}" class="fixed inset-0 flex flex-col touch-none z-50" style="height:100vh;height:100dvh;">
    <main class="overflow-auto flex flex-grow flex-col touch-pan-y bg-black">
        <iframe
            id="vimeo-player"
            src="https://player.vimeo.com/video/1071771372?badge=0&amp;autopause=0&amp;player_id=0&amp;app_id=58479"
            width="100%"
            height="100%"
            frameborder="0"
            allow="autoplay; fullscreen"
            allowfullscreen
            style="margin: 40px 0 120px 0;"
            >
        </iframe>
    </main>
    <div class="w-full bg-gray-200 p-2 h-[3rem] flex-none flex justify-around items-center z-20 touch-pan-y">
        <button class="{flashBackButton ? 'animate-pulse-to-white' : ''} text-gray-700 hover:text-white border border-gray-600 bg-white hover:bg-gray-700 font-medium rounded-sm text-sm px-3 py-1 text-center "
            on:click={() => {
                showTutorial = false;
                vimeoPlayer.pause();
            }}>
            Back
        </button>   
    </div>
</div>
