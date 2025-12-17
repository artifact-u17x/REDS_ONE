<script>

    import { createEventDispatcher, onMount } from 'svelte';
    import { getSkin } from '$lib/helpers/SkinManager';
    import { storeGardenData, logEvent } from '$lib/helpers/RemoteStore';


    const dispatch = createEventDispatcher();

    const pictures = [
        { image: 'picture1.jpg', focalPoint: '0% 100%', text: 'Welcome to Garden Advice. Garden Advice will help you understand and plan how your garden helps nature and so keeps people alive.'} ,
        { image: 'picture2.jpg', focalPoint: '100% 0%', text: 'On a photograph-from-above, you will make a sketch of your garden. Then, we will give your garden two scores.' },
        { image: 'picture3.jpg', focalPoint: '50% 100%', text: 'One score is how much human life is being saved by your garden removing carbon pollution from the air.' },
        { image: 'picture4.jpg', focalPoint: '70% 100%', text: 'The other score is how well your garden suits house sparrows, an important bird species whose numbers have plummeted in the UK.' },
        { image: 'picture5.jpg', focalPoint: '100% 0%', text: 'You can then plan changes to your garden that could make it even better for saving human and animal lives.'},
        { image: 'picture6.jpg', focalPoint: '50% 100%', text: 'Information you provide about your garden is shared with ecologists to help them understand gardens and give better advice to gardeners.' }
    ];

    let pictureIndex = 0;
    let introPicture = pictures[pictureIndex].image;
    let introText = pictures[pictureIndex].text;
    let focalPoint = pictures[pictureIndex].focalPoint;


    function nextPicture() {
        if (pictureIndex < pictures.length - 1) {
            pictureIndex++;
            introPicture = pictures[pictureIndex].image;
            introText = pictures[pictureIndex].text;
            focalPoint = pictures[pictureIndex].focalPoint;
            logEvent('intro_image_viewed', JSON.stringify({ imageIndex: pictureIndex }));
        } else {
            logEvent('intro_completed');
            dispatch('introFinished');
        }
    }

    function previousPicture() {
        if (pictureIndex > 0) {
            pictureIndex--;
            introPicture = pictures[pictureIndex].image;
            introText = pictures[pictureIndex].text;
            focalPoint = pictures[pictureIndex].focalPoint;
            logEvent('intro_image_viewed', JSON.stringify({ imageIndex: pictureIndex }));
        }
    }

    function preloadImages() {
        const imageVersion = '1.0.2'; //an attempt to bust the images out of the local cache - increment this for any image changes
        pictures.forEach(picture => {
            const img = new Image();
            img.src = `/intro-images/${picture.image}?v=${imageVersion}`;
        });
    }

    // Preload images
    onMount(async () => {
        let skin = await getSkin();
        if(skin !== 'science') { // if no-science, remove the last intro page
            pictures.pop();
        }

        preloadImages();

        logEvent('intro_image_viewed', JSON.stringify({ imageIndex: pictureIndex }));
    });

</script>

<div class="bg-cover bg-center flex flex-col items-center justify-center cursor-pointer touch-none" 
    id="introPicture" 
    style="height: 100vh; height: 100dvh; background-image: url('/intro-images/{introPicture}'); background-position: {focalPoint};">
    <div class="text-white text-center text-2xl p-5 bg-black bg-opacity-50 " id="introText">{introText}</div>
    <div class="flex justify-between w-full px-5 mt-4">
    {#if pictureIndex > 0}
        <button class="bg-black bg-opacity-50 text-white text-2xl py-2 px-4 rounded" on:click|stopPropagation={() => previousPicture()}>&lt; Back</button>
    {/if}
    <button class="bg-black bg-opacity-50 text-white text-2xl py-2 px-4 rounded ml-auto" on:click|stopPropagation={() => nextPicture()}>Next &gt;</button>
    </div>
</div>

