<script>

    /* MetadataManager.svelte
     * 2024-12-03
     *
     * This component is used to display a modal with a series of questions to 
     * collect metadata for a specified layer, features within the layer. This core functionality is reused
     * by both the FeatureMetadataManager and LayerMetadataManager components.
     */

    import { createEventDispatcher, onMount } from 'svelte';
    import { topMenuState, topMenuAnimatedButtons, topMenuDynamicData } from '$lib/helpers/MenuGlobals';

    const dispatch = createEventDispatcher();

    // export let layer; dont need to pass in layer
    export let questions = [];
    let currentQuestionIndex = 0;
    let selectedOption = null;
    export let userAnswers = []; // these is just the array of answers for the layer we are interested in
    export let previousAnswers = [];

    // Get the value of a recently answered question
    // in order to determine if the next question should be displayed
    function getAnswer(questionId) {
        const answer = userAnswers.find(answer => answer.id === questionId);
        return answer ? answer.selected_option.id : null;
    }

    // Load the previous answer and reactively highlight the relevant button 
    function loadPreviousAnswer() {
        const currentQuestion = questions[currentQuestionIndex];
        if(currentQuestion.supressPreviousAnswer) {
            return;
        }
        const previousAnswer = previousAnswers.find(answer => answer.id === currentQuestion.id);
        selectedOption = previousAnswer ? previousAnswer.selected_option : null;
    }

    async function selectAnswer(option) {
        const currentQuestion = questions[currentQuestionIndex];
        selectedOption = option; //save the entire option so that we can quickly adjust the top menu from these answers
        saveAnswer(currentQuestion, selectedOption);

        topMenuState.set(selectedOption.menuStateChange); // update the menu item as set in the layerMetadata definition

        // Move to the next question or close the modal if it's the last question
        while (currentQuestionIndex < questions.length - 1) {
            currentQuestionIndex++;
            const { dependentOn, dependentValue } = questions[currentQuestionIndex];
            if (!dependentOn || getAnswer(dependentOn) === dependentValue) {
                if(previousAnswers.length > 0) {
                    loadPreviousAnswer();
                }
                return;
            }
        }
        dispatch('metadataWizardComplete');
    }

    async function saveAnswer(question, option) {

        if(question.type !== 'ignore') {
            const existingAnswer = userAnswers.find(answer => answer.id === question.id);
            if (existingAnswer) {
                existingAnswer.selected_option = option;
            } else {
                userAnswers.push({ id: question.id, question: question.question, selected_option: option });
            }
        }
    }

    $: if (previousAnswers.length > 0) { // when previous answers are loaded in the parent component, we can indicate this
        loadPreviousAnswer();
    }

</script>

<div class="fixed inset-0 flex items-center justify-center bg-gray-800 bg-opacity-50 z-50">
    <div class="bg-white p-4 rounded-sm shadow-lg w-11/12 max-w-lg">
        {#if questions.length > 0}
            <div>
                <div class="font-medium text-sm font-semibold mb-2 text-center">{@html questions[currentQuestionIndex].question}</div>
                <div class="flex flex-wrap justify-center mb-2">
                    {#each questions[currentQuestionIndex].options as option}
                        <button
                            class="m-1 px-3 py-1 rounded-sm border border-gray-600 font-medium text-sm text-gray-700 {selectedOption && selectedOption.id === option.id ? 'bg-[#DFFFD6]' : 'bg-white'} hover:bg-[#B6FFF6]"
                            on:click={() => selectAnswer(option)}>
                            {option.label}
                        </button>
                    {/each}
                </div>
            </div>
        {/if}
    </div>
</div>
