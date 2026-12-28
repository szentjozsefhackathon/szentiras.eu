const CHOICES = 4;

function shuffle(items) {
    const shuffled = [...items];
    for (let i = shuffled.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
    }
    return shuffled;
}

function createElement(tag, className, text = '') {
    const element = document.createElement(tag);
    element.className = className;
    element.textContent = text;
    return element;
}

/** Asks every sign once; the wrong answers come from the same kind of signs. */
function startQuiz(container, signs) {
    const questions = shuffle(signs);
    let position = 0;
    let correctAnswers = 0;

    function showResult() {
        const restart = createElement('button', 'btn btn-sm btn-outline-primary', 'Újra');
        restart.type = 'button';
        restart.addEventListener('click', () => startQuiz(container, signs));
        const result = createElement('p', 'mb-2', `Eredmény: ${questions.length} jelből ${correctAnswers} elsőre sikerült.`);
        container.replaceChildren(result, restart);
        restart.focus();
    }

    function showQuestion() {
        const question = questions[position];
        const others = shuffle(signs.filter((sign) => sign.kind === question.kind && sign.answer !== question.answer));
        const label = createElement('p', 'small text-body-secondary mb-1', `${position + 1} / ${questions.length} – ${question.kind === 'vowel' ? 'Melyik magánhangzó?' : 'Melyik betű?'}`);
        const sign = createElement('div', 'hebrewText hebrewReadingQuestion', question.sign);
        sign.lang = 'he';
        const choices = createElement('div', 'd-flex flex-wrap gap-2');
        const feedback = createElement('p', 'small mt-2 mb-0');
        feedback.setAttribute('role', 'status');
        let isFirstTry = true;

        shuffle([question, ...others.slice(0, CHOICES - 1)]).forEach((choice) => {
            const button = createElement('button', 'btn btn-sm btn-outline-secondary', choice.answer);
            button.type = 'button';
            button.addEventListener('click', () => {
                if (choice !== question) {
                    isFirstTry = false;
                    button.disabled = true;
                    feedback.textContent = 'Nem ez az, próbáld újra.';
                    return;
                }
                correctAnswers += isFirstTry ? 1 : 0;
                choices.querySelectorAll('button').forEach((other) => { other.disabled = true; });
                button.classList.replace('btn-outline-secondary', 'btn-success');
                feedback.textContent = 'Helyes. ';
                const next = createElement('button', 'btn btn-sm btn-primary', 'Tovább');
                next.type = 'button';
                next.addEventListener('click', () => {
                    position++;
                    position < questions.length ? showQuestion() : showResult();
                });
                feedback.append(next);
                next.focus();
            });
            choices.append(button);
        });

        container.replaceChildren(label, sign, choices, feedback);
    }

    showQuestion();
}

const learnedSigns = [];
document.querySelectorAll('.hebrewReadingQuiz').forEach((container) => {
    container.closest('section').querySelectorAll('.hebrewReadingSign[data-sign]').forEach(({ dataset }) => {
        learnedSigns.push({ kind: dataset.kind, sign: dataset.sign, answer: dataset.answer });
    });
    const signs = [...learnedSigns];
    container.hidden = false;
    container.querySelector('button').addEventListener('click', () => startQuiz(container, signs));
});
