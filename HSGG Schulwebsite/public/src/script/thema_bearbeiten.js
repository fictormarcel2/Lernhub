document.addEventListener('DOMContentLoaded', () => {
    const quizList = document.getElementById('quiz-question-list');
    const addQuestionBtn = document.getElementById('add-question-btn');
    const deletedIdsInput = document.getElementById('deleted-quiz-ids');

    let questionCounter = window.initialQuestionCount || 0;
    let deletedQuizIds = deletedIdsInput ? deletedIdsInput.value.split(',').filter(id => id !== '') : [];

    function addQuestion() {
        questionCounter++;
        const newGroup = document.createElement('div');
        newGroup.className = 'quiz-question-group';

        newGroup.innerHTML = `
            <label>Frage ${questionCounter}</label>
            <textarea name="quiz_questions[]" placeholder="Fragentext mit [___]"></textarea>
            <label>Richtige Antwort(en)</label>
            <input type="text" name="quiz_answers[]" placeholder="Antworten mit # trennen">
            <input type="hidden" name="quiz_ids[]" value=""> 
            <button type="button" class="remove-question-btn">Frage entfernen</button>
        `;
        quizList.appendChild(newGroup);
    }

    if (addQuestionBtn) {
        addQuestionBtn.addEventListener('click', addQuestion);
    }

    if (quizList) {
        quizList.addEventListener('click', (event) => {
            if (event.target.classList.contains('remove-question-btn')) {
                const group = event.target.closest('.quiz-question-group');
                const quizIdInput = group.querySelector('input[name="quiz_ids[]"]');
                const quizId = quizIdInput ? quizIdInput.value : null;

                if (quizId) {
                    if (!deletedQuizIds.includes(quizId)) {
                        deletedQuizIds.push(quizId);
                        if(deletedIdsInput) {
                            deletedIdsInput.value = deletedQuizIds.join(',');
                        }
                    }
                }
                group.remove();
                updateQuestionLabels();
            }
        });
    }

    function updateQuestionLabels() {
        const questionGroups = quizList.querySelectorAll('.quiz-question-group');
        questionGroups.forEach((group, index) => {
            const label = group.querySelector('label');
            if (label) {
                label.textContent = `Frage ${index + 1}`;
            }
        });
        questionCounter = questionGroups.length;
    }

    updateQuestionLabels();

    if (!window.initialQuestionCount && !document.querySelector('input[name="thema-id"]')) {
        addQuestion();
    }
});