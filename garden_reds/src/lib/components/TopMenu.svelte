<script>

import { onMount, createEventDispatcher, afterUpdate, onDestroy } from 'svelte';

import { topMenuAreas, topMenuStateChanges } from '$lib/helpers/TopMenuData';
import { topMenuState, topMenuAnimatedButtons, topMenuDynamicData } from '$lib/helpers/MenuGlobals';
import TopMenuArea from '$lib/components/TopMenuArea.svelte'

const dispatch = createEventDispatcher();

let menuAreas = []; // the default menu
let areaPath = []; //the visible areas
let buttonPath = []; //the clicked buttons

let showScrollUp = false;
let scrollDown = false;

const findPaths = (buttonFunction) => {

    // recursive function that accumulates the buttons and areas pressed to get to the current state, in order to display and highlight them
    const currentMenuArea = menuAreas.find(menuArea => menuArea.buttons && menuArea.buttons.some(button => button.menu === buttonFunction));
    if (currentMenuArea && currentMenuArea.id !== 'topmost') {
        areaPath.push(currentMenuArea.id);
        buttonPath.push(currentMenuArea.id);
        findPaths(currentMenuArea.id);
    }
}

const displayMenuArea = (buttonFunction = '', buttonState = false) => {

    // show the menu area associated with the clicked button

    // buttonFunction IS the button menu and better than button text, as it means we have a usable id and it makes programming trivial#
    
    // buttonState is the state at time of click ie true if it is on and will turn the button off in the function below

    areaPath = ['topmost']; //have to have topmost, even if there is no menu
    buttonPath = [];
    
    if(buttonFunction) { // button is passed up from TopMenuButton

        if(!buttonState) {

            // add the current button to the area path
            buttonPath = [buttonFunction]; 
            areaPath.push(buttonFunction); //add the button menu to the area path
        }
        else {
            //turning the button off, removes the button from the path
        }

        findPaths(buttonFunction); //follow the path back through areas and buttons to the topmost
    }

    // force the reactivity by updating the paths
    areaPath = areaPath;
    buttonPath = buttonPath;
}

const topMenuButtonClick = async (event) => {

    const buttonFunction = event.detail.buttonFunction;
    const buttonState = event.detail.buttonState;

    // display the panels according to the rules
    displayMenuArea(buttonFunction, buttonState); // must go before a function that might subsequently change the menu state

    // dispatch the button click event to the main page so that real stuff can be done
    dispatch('buttonClick', {
        buttonFunction: buttonFunction,
        buttonState: buttonState
    });

    scrollDown = true; // in order to get the afterUpdate to scroll to the bottom

}

// get a pre-defined menu state and apply the modifications
const updateMenuState = async (stateChange) => {

    console.log("calling menu state change " + stateChange);

    if(stateChange === 'reset') {
        menuAreas = structuredClone(topMenuAreas); 
        return;
    }

    //get the topMenuStateChanges with id = menuState
    const menuStateChange = topMenuStateChanges.find(menuStateChange => menuStateChange.id === stateChange);
   
    //for modification in the menustate update menuAreas with the new description and buttons
    if(menuStateChange && menuStateChange.modifications) {

        // loop through each modification in the modifications array
        menuStateChange.modifications.forEach(modification => {
            doMenuModification(modification);
        });
    }

    // change visibility after the modification, in case the display is about buttons that do not exist until modification

    if(menuStateChange && menuStateChange.display) {

        // turn on appropriate menu area
        displayMenuArea(menuStateChange.display.function, menuStateChange.display.state);
    }

    scrollDown = true; // in order to get the afterUpdate to scroll to the bottom
}

// pass in a modification object with the id and the new description and buttons
// can be called directly from outside this component
export const doMenuModification = (modification) => {

    // update the menu area specified modification id with the new description and buttons
    let menuArea = menuAreas.find(menuArea => menuArea.id === modification.menu);
    if(menuArea) {
        if(modification.default) {
            let defaultArea = topMenuAreas.find(menuArea => menuArea.id === modification.menu);
            if(defaultArea) {
                menuArea.description = defaultArea.description;
                menuArea.buttons = defaultArea.buttons;
            }
        }
        else {
            if(modification.description) {
                
                const regex = /{{([\w.-]+)}}/g;
                // debugging const matches = modification.description.match(regex);

                const updatedDescription = modification.description.replace(regex, (match, key) => {
                    return topMenuDynamicData[key] ? topMenuDynamicData[key] : ''
                });
                menuArea.description = updatedDescription;
            }
            if(modification.buttons) {
                menuArea.buttons = modification.buttons;
            }
        }
    }

    menuAreas = menuAreas; //force reactivity
}

const checkFlashingButtonVisibility = () => {

    // Show the scroll up text if there is a button flashing out of sight
    // Get the top position of the lowest flashing button that is visible (panel is visible)
    let flashingButtonTop = -1;
    $topMenuAnimatedButtons.forEach(buttonId => {
        if(buttonPath.includes(buttonId)) { // if the button is in the path, we are not flashing it
            return;
        }
        const buttonDiv = document.getElementById(buttonId + '-button');
        // console.log(calculateButtonOffsetTop(buttonDiv));
        if (buttonDiv && buttonDiv.parentElement) {
            const panel = buttonDiv.parentElement.parentElement;
            if(panel) {
                const panelStyle = window.getComputedStyle(panel);
                if(panelStyle.display !== 'none' && // dont worry about any not-yet-displayed panels
                        panel.offsetTop > flashingButtonTop ) {
                    // console.log(panel.offsetTop + '+' + buttonDiv.parentElement.offsetTop + '+' +  buttonDiv.offsetTop);
                    const calculateButtonOffsetTop = (element) => {
                        let offsetTop = 0;
                        while (element) {
                            offsetTop += element.offsetTop;
                            element = element.offsetParent;
                        }
                        return offsetTop;
                    };
                    
                    // flashingButtonTop = panel.offsetTop + buttonDiv.parentElement.offsetTop + buttonDiv.offsetTop; //not taking into account multiple menus
                    flashingButtonTop = calculateButtonOffsetTop(buttonDiv);
                    //console.log(flashingButtonTop); 
                }
            }
        }
    });

    showScrollUp = false;
    const menuContainer = document.getElementById('menu-container');
    const shadowTop = document.querySelector('.shadow-top');
    // console.log(menuContainer.scrollTop + ' + ' + shadowTop.offsetHeight  + '>'  + flashingButtonTop)
    if(flashingButtonTop > -1 
            && menuContainer.scrollTop > flashingButtonTop) {  //Scroll up unless now completely visible (we can press than button when it is half emerged from the gloom of the shadow)
                
        showScrollUp = true;
    }
    
}

const scrollToBottom = () => {

    // scroll into view is not handled well by svelte reactivity, so we have to do it an old way
    const menuContainer = document.getElementById('menu-container');
    if (menuContainer) {
        const menuChildren = menuContainer.children;
        let lastVisibleChild;
        for (let i = menuChildren.length - 1; i >= 0; i--) {
            const child = menuChildren[i];
            if (!child.classList.contains('hidden')) {
                lastVisibleChild = child;
                break;
            }
        }
        if (lastVisibleChild) {
            //scroll into view is too fast. To control the speed we must do it manually
            //lastVisibleChild.scrollIntoView({ behavior: 'smooth', block: 'end' });
            const scrollHeight = menuContainer.scrollHeight;
            const containerHeight = menuContainer.clientHeight;
            const scrollSpeed = 2; // adjust the scroll speed here
            let scrollPosition = menuContainer.scrollTop;
            const scrollInterval = setInterval(() => {
                scrollPosition += scrollSpeed;
                menuContainer.scrollTo(0, scrollPosition);
                if (scrollPosition >= scrollHeight - containerHeight) {
                    clearInterval(scrollInterval);
                }
            }, 10); // adjust the interval time here
        }
        
    }
}

const addScrollHandler = () => {

    // using svelte bind means that the update fires the afterUpdate() function
    // safest to be old school
    const menuContainer = document.getElementById('menu-container');
    const menuContent = document.getElementById('menu-content');
    const shadowWrapper = document.getElementById('shadow-wrapper');
    const shadowTop = document.querySelector('.shadow-top');
    const shadowBottom = document.querySelector('.shadow-bottom');

    let contentScrollHeight = 0;

    const getScrollHeight = () => {
        contentScrollHeight = menuContainer.scrollHeight - shadowWrapper.offsetHeight;
    }

    const drawScrollShadow = () => {

        if(contentScrollHeight > 0) {
            var currentScroll = menuContainer.scrollTop / (contentScrollHeight);  

            shadowTop.style.opacity = currentScroll;
            shadowBottom.style.opacity = 1 - currentScroll;
        }
        else {
            shadowTop.style.opacity = 0;
            shadowBottom.style.opacity = 0;
        }
    }

    menuContainer.addEventListener('scroll', () => {
        drawScrollShadow();
        checkFlashingButtonVisibility();
    });

    const resizeObserver = new ResizeObserver(entries => {

        getScrollHeight();
        drawScrollShadow();
    });

    resizeObserver.observe(menuContent); //need to obeserve the thing that actually changes size, which is not the menuContainer

    getScrollHeight();
    drawScrollShadow();
}

const initialise = async () => {

    menuAreas = structuredClone(topMenuAreas); //clone the default menu, cloning so that we can reset back to it when we need to
    const menuButtons = {buttonFunction: '', buttonState: false};
    displayMenuArea(menuButtons.buttonFunction, menuButtons.buttonState);
}

afterUpdate(() => {

    if(scrollDown) {
        scrollToBottom();   
        scrollDown = false;
    }
});

let unsubscribe = null
let unsubscribeButtons = null;
onMount(() => {
    
    
    initialise();

    unsubscribe = topMenuState.subscribe(menuState => {
        if(menuState) {
            updateMenuState(menuState);
        }
    });

    unsubscribeButtons = topMenuAnimatedButtons.subscribe(() => {
        checkFlashingButtonVisibility();
    });

    addScrollHandler();
});

onDestroy(() => {
    if (unsubscribe) unsubscribe();
    if (unsubscribeButtons) unsubscribeButtons();
});


</script>

<div id="shadow-wrapper" class="relative h-full w-full">
    <div class="scroll-shadow shadow-top">
        {#if showScrollUp}
        <div class="animate-bounce text-center text-white font-bold pt-3 text-2xl" style="text-shadow: 1px 1px 2px black;">^ Scroll menu up ^<br>for next step</div>
        {/if}
    </div>
    <div class="scroll-shadow shadow-bottom"></div>
    <div id="menu-container" class="overflow-auto bg-opacity-70 h-[100%] touch-pan-y">
        <div id="menu-content" class="max-h-[500px]">
            {#each menuAreas.sort((a, b) => a.treeDepth - b.treeDepth) as menuArea (menuArea.id)}
                <TopMenuArea {menuArea} {areaPath} {buttonPath} on:topMenuButtonClick={topMenuButtonClick} />
            {/each}
        </div>
    </div>
</div>   