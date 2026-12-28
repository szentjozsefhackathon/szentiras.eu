import { pickVoice } from '../readAloud.js';

const SPEECH_RATE = 0.75;
/**
 * Readings that the voice needs in another spelling: some Hungarian voices take "ton" for an English word
 * and spell out "to", and the chi of Christ is hardly aspirated.
 */
const SPEECH_SPELLING = { to: 'tó', ton: 'tonn', khrisztosz: 'krisztosz' };
const QUIZ_CHOICES = 4;

const lesson = document.getElementById('greekReading');
const progressKey = `greekReadingStep-${lesson.dataset.lesson}`;
const words = [...lesson.querySelectorAll('.greekReadingWord')];
const steps = [...lesson.querySelectorAll('.greekReadingStep')];
const status = document.getElementById('greekReadingStatus');
const nextButton = document.getElementById('greekReadingNext');
const restartButton = document.getElementById('greekReadingRestart');
const listenButton = document.getElementById('greekReadingListen');
const synthesis = window.speechSynthesis;

let currentStep = 0;
let hunt = null;
let questioning = null;

const splitForms = (value) => (value ? value.split(' ') : []);

/**
 * The spelling for the voice: the alpha sounds like a short "á", except in "au". The "th" makes some voices
 * read the word as English, so the theta loses its aspiration, which only a recording can give back.
 */
const toSpeech = (reading) => reading.replace(
    /\p{L}+/gu,
    (word) => SPEECH_SPELLING[word] ?? word.replace(/a(?!u)/g, 'á').replace(/th/g, 't'),
);

/* Speech: the browser reads the Hungarian spelling of the Greek words with a Hungarian voice. */

let speechRun = 0;

function clearSpeaking() {
    words.forEach((word) => word.classList.remove('is-speaking'));
    listenButton.querySelector('span').textContent = 'Meghallgatom';
}

function stopSpeaking() {
    speechRun++;
    synthesis?.cancel();
    clearSpeaking();
}

/** Reads the parts one after the other; a part is {text, onStart, onBoundary}. */
function speak(parts, onEnd = () => {}) {
    stopSpeaking();
    const run = speechRun;

    const speakPart = (index) => {
        if (run !== speechRun) {
            return;
        }
        if (index >= parts.length) {
            onEnd();
            return;
        }
        const part = parts[index];
        const utterance = new SpeechSynthesisUtterance(part.text);
        utterance.lang = 'hu-HU';
        utterance.voice = pickVoice(synthesis.getVoices());
        utterance.rate = SPEECH_RATE;
        utterance.onstart = () => run === speechRun && part.onStart?.();
        utterance.onboundary = (event) => run === speechRun && part.onBoundary?.(event.charIndex);
        utterance.onend = () => speakPart(index + 1);
        utterance.onerror = () => run === speechRun && stopSpeaking();
        synthesis.speak(utterance);
    };

    speakPart(0);
}

/** One breath of the passage. Voices that do not report the words light up the whole breath. */
function breathToPart(breath) {
    const breathWords = [...breath.querySelectorAll('.greekReadingWord')];
    let length = 0;
    const starts = breathWords.map((word) => {
        const start = length;
        length += toSpeech(word.dataset.reading).length + 1;
        return start;
    });
    const highlight = (highlighted) => words.forEach((word) => word.classList.toggle('is-speaking', highlighted.includes(word)));

    return {
        text: breathWords.map((word) => toSpeech(word.dataset.reading)).join(' '),
        onStart: () => highlight(breathWords),
        onBoundary: (charIndex) => highlight([breathWords[starts.findLastIndex((start) => start <= charIndex)]]),
    };
}

function initSpeech() {
    if (!synthesis || typeof SpeechSynthesisUtterance !== 'function') {
        document.getElementById('greekReadingNoVoice').hidden = false;
        return;
    }

    const updateVoiceWarning = () => {
        const voices = synthesis.getVoices();
        document.getElementById('greekReadingNoVoice').hidden = voices.length === 0 || pickVoice(voices) !== null;
    };
    synthesis.addEventListener?.('voiceschanged', updateVoiceWarning);
    updateVoiceWarning();

    listenButton.hidden = false;
    listenButton.addEventListener('click', () => {
        if (synthesis.speaking) {
            stopSpeaking();
            return;
        }
        speak([...lesson.querySelectorAll('.greekReadingBreath')].map(breathToPart), clearSpeaking);
        listenButton.querySelector('span').textContent = 'Megállítom';
    });
    lesson.querySelectorAll('[data-speech]').forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => speak([{ text: toSpeech(button.dataset.speech) }]));
    });
    window.addEventListener('pagehide', stopSpeaking);
}

/* The word hunt */

function setHunting(isHunting) {
    lesson.classList.toggle('is-hunting', isHunting);
    words.forEach((word) => {
        if (isHunting) {
            word.setAttribute('role', 'button');
            word.tabIndex = 0;
        } else {
            word.removeAttribute('role');
            word.removeAttribute('tabindex');
        }
    });
}

function finishHunt(message) {
    const { step, targets, feedback } = hunt;
    targets.forEach((word) => word.classList.add('is-found'));
    feedback.textContent = message;
    step.querySelector('.greekReadingGiveUp').hidden = true;
    step.querySelector('.greekReadingReveal').hidden = false;
    hunt = null;
    setHunting(false);
    learnWordsOf(step);
    nextButton.hidden = false;
}

function startHunt(step) {
    const forms = splitForms(step.dataset.hunt);
    hunt = {
        step,
        targets: words.filter((word) => forms.includes(word.dataset.form)),
        feedback: step.querySelector('.greekReadingFeedback'),
    };
    hunt.feedback.textContent = 'Kattints a szavakra fent, a szövegben!';
    step.querySelector('.greekReadingHunt').hidden = false;
    step.querySelector('.greekReadingGiveUp').hidden = false;
    step.querySelector('.greekReadingReveal').hidden = true;
    nextButton.hidden = true;
    setHunting(true);
}

function pickWord(word) {
    if (questioning) {
        answerWith(word);
        return;
    }
    if (!hunt) {
        return;
    }
    if (!hunt.targets.includes(word)) {
        hunt.feedback.textContent = 'Ez egy másik szó. Nézd meg jól a betűk alakját!';
        return;
    }
    word.classList.add('is-found');
    const left = hunt.targets.filter((target) => !target.classList.contains('is-found')).length;
    if (left === 0) {
        finishHunt('Megvan mind!');
        return;
    }
    hunt.feedback.textContent = `Ez az! Még ${left} van hátra.`;
}

/* Questions about the text, answered by picking a Greek word */

function showCurrentQuestion() {
    const { step, questions, position } = questioning;
    const isFinished = position === questions.length;
    /* Only the last answer stays above the current question, so that the passage remains in reach on a phone. */
    questions.forEach((question, index) => {
        question.hidden = !isFinished && (index > position || index < position - 1);
        question.querySelector('.greekReadingAnswer').hidden = index >= position;
    });
    if (!isFinished) {
        return;
    }
    step.querySelector('.greekReadingGiveUp').hidden = true;
    questioning = null;
    setHunting(false);
    nextButton.hidden = false;
}

function revealAnswer(message) {
    const { questions, position, feedback } = questioning;
    const forms = splitForms(questions[position].dataset.accept);
    words.forEach((word) => word.classList.toggle('is-found', forms.includes(word.dataset.form)));
    questions[position].querySelector('details').open = true;
    questioning.position++;
    feedback.textContent = questioning.position < questions.length ? `${message} Itt a következő kérdés.` : message;
    showCurrentQuestion();
}

function answerWith(word) {
    const { questions, position, feedback } = questioning;
    if (splitForms(questions[position].dataset.accept).includes(word.dataset.form)) {
        revealAnswer('Igen!');
    } else {
        feedback.textContent = `Ez nem az: ${word.dataset.reading} – ${word.dataset.meaning}.`;
    }
}

function startQuestions(step) {
    questioning = {
        step,
        questions: [...step.querySelectorAll('.greekReadingQuestion')],
        position: 0,
        feedback: step.querySelector('.greekReadingFeedback'),
    };
    questioning.feedback.textContent = '';
    step.querySelector('.greekReadingHunt').hidden = false;
    step.querySelector('.greekReadingGiveUp').hidden = false;
    nextButton.hidden = true;
    setHunting(true);
    showCurrentQuestion();
}

/* The steps */

function learnWordsOf(step) {
    const forms = splitForms(step.dataset.learned);
    words.filter((word) => forms.includes(word.dataset.form)).forEach((word) => word.classList.add('is-learned'));
}

function saveProgress() {
    try {
        localStorage.setItem(progressKey, String(currentStep));
    } catch {
        /* Without storage the lesson simply starts from the beginning next time. */
    }
}

function loadProgress() {
    try {
        const saved = Number.parseInt(localStorage.getItem(progressKey) ?? '0', 10);
        return Number.isInteger(saved) ? Math.min(Math.max(saved, 0), steps.length - 1) : 0;
    } catch {
        return 0;
    }
}

function showStep(index, { shouldScroll = true } = {}) {
    currentStep = index;
    hunt = null;
    questioning = null;
    setHunting(false);
    status.textContent = '';
    words.forEach((word) => word.classList.remove('is-found', 'is-learned'));
    steps.slice(0, index).forEach(learnWordsOf);
    steps.forEach((step, position) => { step.hidden = position !== index; });

    const step = steps[index];
    step.querySelectorAll('details').forEach((details) => { details.open = false; });
    nextButton.hidden = false;
    if (step.dataset.hunt) {
        startHunt(step);
    } else if ('hasQuestions' in step.dataset) {
        startQuestions(step);
    } else {
        learnWordsOf(step);
    }
    if (index === steps.length - 1) {
        nextButton.hidden = true;
    }
    restartButton.hidden = index === 0;
    saveProgress();
    if (shouldScroll) {
        const heading = step.querySelector('h2');
        heading.tabIndex = -1;
        heading.focus({ preventScroll: true });
        lesson.querySelector('.greekReadingPassage').scrollIntoView({ block: 'start' });
    }
}

/* The word and letter quizzes */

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

function startQuiz(container, items) {
    const { noun, question: prompt } = container.dataset;
    const questions = shuffle(items);
    let position = 0;
    let correctAnswers = 0;

    const showResult = () => {
        const restart = createElement('button', 'btn btn-sm btn-outline-primary', 'Újra');
        restart.type = 'button';
        restart.addEventListener('click', () => startQuiz(container, items));
        container.replaceChildren(createElement('p', 'mb-2', `${questions.length} ${noun} ${correctAnswers} elsőre sikerült.`), restart);
        restart.focus();
    };

    const showQuestion = () => {
        const question = questions[position];
        const others = shuffle(items.filter((item) => item !== question)).slice(0, QUIZ_CHOICES - 1);
        const sign = createElement('p', 'greekReadingText mb-2', question.sign);
        sign.lang = 'grc';
        const choices = createElement('div', 'd-flex flex-wrap gap-2');
        const feedback = createElement('p', 'mt-2 mb-0');
        feedback.setAttribute('role', 'status');
        let isFirstTry = true;

        shuffle([question, ...others]).forEach((choice) => {
            const button = createElement('button', 'btn btn-outline-secondary', choice.answer);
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
                const next = createElement('button', 'btn btn-sm btn-primary', 'Következő');
                next.type = 'button';
                next.addEventListener('click', () => {
                    position++;
                    position < questions.length ? showQuestion() : showResult();
                });
                feedback.replaceChildren('Helyes. ', next);
                next.focus();
            });
            choices.append(button);
        });

        container.replaceChildren(createElement('p', 'small text-body-secondary mb-1', `${position + 1} / ${questions.length} – ${prompt}`), sign, choices, feedback);
    };

    showQuestion();
}

/** Several forms can share a meaning; only the first is asked, so that every answer is distinct. */
function initQuizzes() {
    lesson.querySelectorAll('.greekReadingQuiz').forEach((container) => {
        const byAnswer = new Map();
        container.querySelectorAll('.greekReadingQuizItem').forEach(({ dataset }) => {
            if (!byAnswer.has(dataset.answer)) {
                byAnswer.set(dataset.answer, { sign: dataset.sign, answer: dataset.answer });
            }
        });
        container.hidden = false;
        container.querySelector('button').addEventListener('click', () => startQuiz(container, [...byAnswer.values()]));
    });
}

words.forEach((word) => {
    word.addEventListener('click', () => {
        if (hunt || questioning) {
            pickWord(word);
        } else if (word.classList.contains('is-learned')) {
            status.textContent = `${word.dataset.reading} – ${word.dataset.meaning}`;
        }
    });
    word.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            pickWord(word);
        }
    });
});
lesson.querySelectorAll('.greekReadingGiveUp').forEach((button) => {
    button.addEventListener('click', () => (questioning ? revealAnswer('Ez az.') : finishHunt('Ezek azok.')));
});
nextButton.addEventListener('click', () => {
    stopSpeaking();
    showStep(currentStep + 1);
});
restartButton.addEventListener('click', () => {
    stopSpeaking();
    showStep(0);
});

lesson.classList.add('is-guided');
document.getElementById('greekReadingControls').hidden = false;
initSpeech();
initQuizzes();
showStep(loadProgress(), { shouldScroll: false });
