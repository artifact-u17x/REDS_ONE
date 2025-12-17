<script>

    /* 2024-12-04 OBSOLETE */
    
    import { createEventDispatcher, onMount } from 'svelte';
    import { sparrowSightingsQuestions } from '$lib/helpers/SurveyData';
    import { gardenDb, getSetting, setSetting } from '$lib/helpers/GardenDatabase';
    import { topMenuState, } from '$lib/helpers/MenuGlobals';
    import { storeGardenData, logEvent } from '$lib/helpers/RemoteStore';

    const dispatch = createEventDispatcher();

    let currentQuestionIndex = 0;
    let userAnswers = [];
    let selectedOption = null;
    
    async function nextQuestion() {
        if (selectedOption !== null) {
            if (currentQuestionIndex < sparrowSightingsQuestions.length - 1) {
                currentQuestionIndex++;
                loadAnswer();
            }
            else {
                await storeGardenData();
                topMenuState.set('survey-complete');
                dispatch('surveyComplete');
            }
        }
    }

    function previousQuestion() {
        if (currentQuestionIndex > 0) {
            currentQuestionIndex--;
            loadAnswer();
        }
    }

    function selectAnswer(option) {
        selectedOption = option;
        saveAnswer();
    }

    function loadAnswer() {
        const currentAnswer = userAnswers.find(answer => answer.id === sparrowSightingsQuestions[currentQuestionIndex].id);
        /*selectedOption = currentAnswer ? currentAnswer.selected_option : null;*/

        selectedOption = null;
        if (currentAnswer) {
            selectedOption = currentAnswer.selected_option;
        } else {
            // if there are no options, do not disable the "next" button 
            if (sparrowSightingsQuestions[currentQuestionIndex].options.length === 0) { 
                selectedOption = true;
            } 
        }
    }

    async function saveAnswer() {
        const currentQuestion = sparrowSightingsQuestions[currentQuestionIndex];
        const answerAlreadySaved = userAnswers.findIndex(answer => answer.id === currentQuestion.id);
        if (answerAlreadySaved !== -1) {
            userAnswers[answerAlreadySaved].selected_option = selectedOption;
        } else {
            userAnswers.push({ id: currentQuestion.id, question: currentQuestion.question, selected_option: selectedOption });
        }
        await setSetting('sparrow-sightings', userAnswers);
    }

    onMount(async () => {
        // Load previously saved answers
        const savedAnswers = await getSetting('sparrow-sightings');
        if (savedAnswers) {
            userAnswers = savedAnswers;
            const currentAnswer = userAnswers.find(answer => answer.id === sparrowSightingsQuestions[currentQuestionIndex].id);
            if (currentAnswer) {
                selectedOption = currentAnswer.selected_option;
            }
        }
    });

</script>

<div class="fixed inset-0 flex items-center justify-center bg-gray-800 bg-opacity-50 z-50">
    <div class="bg-white p-4 rounded-sm shadow-lg w-11/12 max-w-lg">
        {#if sparrowSightingsQuestions.length > 0}
            <div>
                <div class="font-medium text-sm font-semibold mb-2 text-center">{@html sparrowSightingsQuestions[currentQuestionIndex].question}</div>
                <div class="flex flex-wrap justify-center mb-2">
                    {#each sparrowSightingsQuestions[currentQuestionIndex].options as option}
                        <button
                            class="m-1 px-3 py-1 rounded-sm border border-gray-600 font-medium text-sm text-gray-700 {selectedOption === option ? 'bg-[#FFB6C1]' : 'bg-white'}"
                            on:click={() => selectAnswer(option)}>
                            {option}
                        </button>
                    {/each}
                </div>
            </div>
            <div class="flex justify-between">
                {#if currentQuestionIndex > 0}
                    <button
                        class="px-3 py-1 bg-gray-300 rounded-sm border border-gray-600 font-medium text-sm hover:bg-gray-400 focus:outline-none"
                        on:click={previousQuestion}>
                        Previous
                    </button>
                {:else}
                    <div>&nbsp;</div>
                {/if}

                <button
                    class="px-3 py-1 bg-blue-500 text-white rounded-sm border border-gray-600 font-medium text-sm hover:bg-blue-600 focus:outline-none"
                    on:click={nextQuestion}
                    disabled={selectedOption === null}>
                    {#if currentQuestionIndex < sparrowSightingsQuestions.length - 1}
                        Next
                    {:else}
                        Complete
                    {/if}
                </button>
            </div>
        {/if}
    </div>
</div>

