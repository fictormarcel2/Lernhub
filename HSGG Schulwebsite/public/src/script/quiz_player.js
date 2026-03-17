document.addEventListener('DOMContentLoaded', () => {
    const quizContent = document.getElementById('quiz-content');
    const resultContainer = document.getElementById('result-container');
    const scoreText = document.getElementById('score-text');
    const quizFooter = document.getElementById('quiz-footer');
    const finishBtn = document.getElementById('finish-quiz-btn');
    const currentScoreEl = document.getElementById('current-score');

    let questions = [];
    let questionsAnswered = 0;
    let score = 0;
    let timerInterval = null;
    let timeRemaining = 0;

    // Timer functions (unverändert)
    function startTimer() {
        if (!window.zeitLimit) return;
        timeRemaining = window.zeitLimit * 60;
        updateTimerDisplay();
        timerInterval = setInterval(() => {
            timeRemaining--;
            updateTimerDisplay();
            if (timeRemaining <= 0) {
                clearInterval(timerInterval);
                document.getElementById('timeout-modal').style.display = 'flex';
            }
        }, 1000);
    }

    function updateTimerDisplay() {
        const timerText = document.getElementById('timer-text');
        if (!timerText) return;
        const minutes = Math.floor(timeRemaining / 60);
        const seconds = timeRemaining % 60;
        timerText.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
        if (timeRemaining <= 60) timerText.parentElement.classList.add('timer-critical');
        else if (timeRemaining <= 180) timerText.parentElement.classList.add('timer-warning');
    }

    function stopTimer() {
        if (timerInterval) {
            clearInterval(timerInterval);
            timerInterval = null;
        }
    }

    function loadQuestions() {
        if (!window.quizData || window.quizData.length === 0) {
            quizContent.innerHTML = '<p>Für dieses Thema sind derzeit keine interaktiven Übungen verfügbar.</p>';
            return;
        }

        questions = window.quizData.map((q, index) => ({
            ...q,
            id: index,
            answered: false,
            earnedPoints: 0
        }));

        let questionHTML = '';
        questions.forEach((q, index) => {
            questionHTML += buildQuestionHTML(q, index);
        });

        quizContent.innerHTML = questionHTML;
        if (quizFooter) quizFooter.style.display = 'block';

        addCheckListeners();
        startTimer();
    }

    function buildQuestionHTML(q, index) {
        const questionText = q.question.replace(/\[___\]/g, `<span class="fill-in-the-blank">[Fülle die Lücke]</span>`);
        let inputHTML = '';
        let solutionHTML = '';

        // PREVIEW LOGIC
        if (window.isPreview && q.answers) {
            const possibleAnswers = q.answers.split('#').map(a => a.trim()).join(' / ');
            solutionHTML = `<div class="teacher-solution">💡 Lösung: <strong>${possibleAnswers}</strong></div>`;
        }

        if (q.type === 'multiple_choice' && q.options) {
            const options = q.options.split('#').map(opt => opt.trim());
            inputHTML = `<div class="mc-options">`;
            // ÄNDERUNG: type="checkbox" statt radio, name behält [] damit man sie gruppieren kann
            options.forEach((opt) => {
                inputHTML += `
                    <label class="mc-option">
                        <input type="checkbox" name="question-${index}" value="${opt}">
                        <span class="mc-label">${opt}</span>
                    </label>
                `;
            });
            inputHTML += `</div>`;
        } else if (q.type === 'true_false') {
            inputHTML = `
                <div class="tf-options">
                    <label class="tf-option">
                        <input type="radio" name="question-${index}" value="wahr">
                        <span class="tf-label tf-true">✓ Wahr</span>
                    </label>
                    <label class="tf-option">
                        <input type="radio" name="question-${index}" value="falsch">
                        <span class="tf-label tf-false">✗ Falsch</span>
                    </label>
                </div>
            `;
        } else {
            inputHTML = `<input type="text" id="question-${index}" class="quiz-input" placeholder="Deine Antwort...">`;
        }

        return `
            <div class="quiz-question-item" data-question-index="${index}" data-type="${q.type}" data-points="${q.points}">
                <div class="question-header">
                    <label class="quiz-question-text">${questionText}</label>
                    <span class="points-badge">${q.points} Pkt.</span>
                </div>
                ${inputHTML}
                ${solutionHTML}
                <button class="check-btn quiz-btn-small">Prüfen</button>
                <div class="feedback-container"></div>
            </div>
        `;
    }

    function addCheckListeners() {
        document.querySelectorAll('.check-btn').forEach(button => {
            button.addEventListener('click', checkAnswer);
        });
        if (finishBtn) {
            finishBtn.addEventListener('click', () => showFinalResults());
        }
    }

    function checkAnswer(event) {
        const checkButton = event.target;
        const questionItem = checkButton.closest('.quiz-question-item');
        const feedbackContainer = questionItem.querySelector('.feedback-container');
        const index = parseInt(questionItem.dataset.questionIndex, 10);
        const question = questions[index];
        const questionType = questionItem.dataset.type || 'text';
        const points = parseInt(questionItem.dataset.points) || 1;

        if (question.answered) return;

        let isCorrect = false;
        const correctAnswers = question.answers.split('#').map(ans => ans.trim());

        if (questionType === 'multiple_choice') {
            // ÄNDERUNG: Multiple Choice Auswertung für Checkboxen
            const selectedInputs = questionItem.querySelectorAll(`input[name="question-${index}"]:checked`);
            const userAnswers = Array.from(selectedInputs).map(input => input.value.trim());

            // 1. Haben wir die gleiche Anzahl an Antworten?
            // 2. Ist jede gewählte Antwort in den korrekten Antworten enthalten?
            // (Wir gehen davon aus, dass korrekte Antworten keine Duplikate haben)
            if (userAnswers.length === correctAnswers.length) {
                const allMatch = userAnswers.every(val => correctAnswers.includes(val));
                if (allMatch) isCorrect = true;
            }

        } else if (questionType === 'true_false') {
            const selected = questionItem.querySelector(`input[name="question-${index}"]:checked`);
            const userAnswer = selected ? selected.value.trim() : '';
            // Bei True/False reicht ein Match
            if (correctAnswers.some(ans => ans.toLowerCase() === userAnswer.toLowerCase())) {
                isCorrect = true;
            }
        } else {
            // Text Input
            const inputField = questionItem.querySelector('.quiz-input');
            const userAnswer = inputField.value.trim();
            for (let ans of correctAnswers) {
                if (ans.toLowerCase() === userAnswer.toLowerCase()) {
                    isCorrect = true;
                    break;
                }
                // Zahlen-Toleranz Logik
                let normUser = userAnswer.toLowerCase().replace(',', '.');
                let normAns = ans.toLowerCase().replace(',', '.');
                if (!isNaN(normUser) && !isNaN(normAns)) {
                    if (parseFloat(normUser) === parseFloat(normAns)) {
                        isCorrect = true;
                        break;
                    }
                }
            }
        }

        if (isCorrect) {
            score += points;
            question.earnedPoints = points;
            questionItem.classList.add('correct');
            feedbackContainer.innerHTML = `<span class="feedback-correct">✓ Richtig! +${points} Punkte</span>`;
        } else {
            questionItem.classList.add('incorrect');
            let displayAnswers = correctAnswers.join(' oder ');
            // Bei MC ist "oder" vielleicht verwirrend, besser "und" wenn es mehrere sind
            if(questionType === 'multiple_choice' && correctAnswers.length > 1) {
                displayAnswers = correctAnswers.join(' + ');
            }
            feedbackContainer.innerHTML = `<span class="feedback-incorrect">✗ Falsch. Lösung: ${displayAnswers}</span>`;
        }

        if (currentScoreEl) currentScoreEl.textContent = score;

        // Inputs deaktivieren
        const textInput = questionItem.querySelector('.quiz-input');
        if (textInput) textInput.disabled = true;

        const inputs = questionItem.querySelectorAll('input');
        inputs.forEach(inp => inp.disabled = true);

        question.answered = true;
        questionsAnswered++;
        checkButton.disabled = true;
        checkButton.style.display = 'none';

        if (questionsAnswered === questions.length) {
            showFinalResults();
        }
    }

    // window.showFinalResults und saveResultToDB bleiben unverändert...
    window.showFinalResults = showFinalResults;

    function showFinalResults() {
        stopTimer();
        const totalQuestions = questions.length;
        const totalPoints = window.totalPoints || questions.reduce((sum, q) => sum + q.points, 0);
        const percentage = totalPoints > 0 ? score / totalPoints : 0;

        let feedbackMsg = '';
        if (percentage === 1) feedbackMsg = 'Perfekt! 🌟';
        else if (percentage >= 0.7) feedbackMsg = 'Gut gemacht! 👍';
        else if (percentage >= 0.5) feedbackMsg = 'Nicht schlecht! 👌';
        else feedbackMsg = 'Übung macht den Meister! 💪';

        const correctCount = questions.filter(q => q.earnedPoints > 0).length;

        scoreText.innerHTML = `
            Du hast <strong>${score}</strong> von <strong>${totalPoints}</strong> Punkten erreicht.<br>
            <span style="font-size: 0.9em; color: #666;">(${correctCount}/${totalQuestions} Fragen richtig)</span><br>
            ${feedbackMsg}
        `;

        resultContainer.style.display = 'block';
        if (quizFooter) quizFooter.style.display = 'none';
        resultContainer.scrollIntoView({ behavior: 'smooth' });

        if (percentage >= 0.5) {
            saveResultToDB();
        }
    }

    function saveResultToDB() {
        fetch('quiz_player.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ thema_id: window.themaId })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.new_achievements && data.new_achievements.length > 0) {
                        showAchievementModal(data.new_achievements);
                    }
                }
            })
            .catch(error => console.error("Netzwerkfehler:", error));
    }

    function showAchievementModal(achievements) {
        const modal = document.getElementById('achievement-modal');
        const list = document.getElementById('achievement-list');
        if (!modal || !list) return;
        list.innerHTML = '';
        achievements.forEach(title => {
            const li = document.createElement('li');
            li.innerText = "✨ " + title;
            list.appendChild(li);
        });
        modal.style.display = 'flex';
    }

    if (quizContent) loadQuestions();
});