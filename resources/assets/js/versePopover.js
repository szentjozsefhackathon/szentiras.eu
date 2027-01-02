import { wordExplanationUrl } from './greekWordPanel.js';
import { applyHebrewAccents } from './hebrewAccents.js';

const HINT_KEY = 'versePopoverOpened';

/**
 * Inserts or removes the first meaning of every Greek word of a verse right after the word.
 */
function toggleVerseWordTranslation({ usx, chapter, verse }) {
    const words = [...document.querySelectorAll(
        `.parsedVerses .greekWord.clickable-greek[data-usx="${usx}"][data-chapter="${chapter}"][data-verse="${verse}"]`,
    )];
    const shown = words.map((word) => word.nextElementSibling).filter((next) => next?.classList.contains('word-translation'));
    if (shown.length > 0) {
        shown.forEach((translation) => translation.remove());
        return;
    }
    if (words.length === 0) {
        return;
    }

    fetch(`/ai-greek-verse/${usx}/${chapter}/${verse}`)
        .then((response) => response.json())
        .then((meanings) => {
            words.forEach((word) => {
                const meaning = meanings[word.dataset.i];
                if (meaning && !word.nextElementSibling?.classList.contains('word-translation')) {
                    const span = document.createElement('span');
                    span.className = 'word-translation';
                    span.textContent = meaning;
                    word.insertAdjacentElement('afterend', span);
                }
            });
        })
        .catch((error) => console.log('Error loading word translations', error));
}

function initTooltips(container, selector) {
    container.querySelectorAll(selector).forEach((element) => new bootstrap.Tooltip(element));
}

/** Brings the verse in the original language to the top of the box, so that the explanation below it is in sight. */
function scrollToSection(section) {
    const container = section.closest('.scrollable-content');
    container.scrollTop += section.getBoundingClientRect().top - container.getBoundingClientRect().top;
}

function explainWord(word) {
    const section = word.closest('.greekSection');
    const explanation = section.querySelector('.explanation');
    section.querySelectorAll('.greekWord').forEach((other) => other.classList.toggle('mark', other === word));
    explanation.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    fetch(wordExplanationUrl(word))
        .then((response) => response.json())
        .then((html) => {
            explanation.innerHTML = html;
            applyHebrewAccents(explanation);
            scrollToSection(section);
            section.querySelectorAll('a.find-all').forEach((link) => link.addEventListener('click', () => $('#interstitial').show()));
        })
        .catch(() => {
            explanation.innerHTML = '';
        });
}

/** The note of the verse, which is in the page itself, so it can be read even if the rest does not load. */
function noteHtml(number) {
    const note = number.querySelector('template');

    return note ? `<section class="verse-note"><h6>Jegyzet</h6>${note.innerHTML}</section>` : '';
}

async function loadContent(number) {
    const note = noteHtml(number);
    try {
        const response = await fetch(`/ai-tool/${number.dataset.link}`);
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        return note + (await response.json());
    } catch (error) {
        console.log('Error loading content', error);

        return note;
    }
}

/** Wires up the loaded content: Bootstrap builds it anew each time the popover opens. */
function initContent(popover) {
    const { tip } = popover;
    tip.querySelector('.btn-close')?.addEventListener('click', () => popover.hide());
    const wordTranslationButton = tip.querySelector('.toggle-word-translation');
    wordTranslationButton?.addEventListener('click', () => {
        popover.hide();
        toggleVerseWordTranslation(wordTranslationButton.dataset);
    });
    tip.querySelectorAll('.btn-check[name^="similarFilter"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            tip.querySelectorAll('.similars-container').forEach((container) => {
                container.style.display = container.dataset.filter === radio.value ? 'block' : 'none';
            });
        });
    });
    initTooltips(tip, ".quality[data-bs-toggle='tooltip']");
    applyHebrewAccents(tip);
    tip.querySelectorAll('.greekWord').forEach((word) => word.addEventListener('click', () => explainWord(word)));
}

/** The hint above the text is left out of the next pages: removing it at once would move the text. */
function rememberOpening() {
    try {
        localStorage.setItem(HINT_KEY, 'true');
    } catch {
        // Without storage the hint comes back on the next page.
    }
}

/**
 * Makes the verse numbers open the same verse in other translations and in the original language,
 * with the similar verses. Only one is open at a time.
 */
export function initVersePopovers() {
    let open = null;
    const close = () => {
        open?.hide();
        open = null;
    };

    const show = async (number) => {
        close();
        let popover = bootstrap.Popover.getInstance(number);
        if (!popover) {
            if (number.classList.contains('loading')) {
                return;
            }
            number.classList.add('loading');
            const content = await loadContent(number);
            number.classList.remove('loading');
            if (content === '') {
                return;
            }
            const { title } = number;
            popover = new bootstrap.Popover(number, {
                trigger: 'manual',
                html: true,
                placement: 'bottom',
                customClass: 'ai-tool-popover',
                content,
                sanitize: false,
            });
            // Bootstrap would make the tooltip of the number the heading of the box.
            number.removeAttribute('data-bs-original-title');
            number.title = title;
            number.addEventListener('shown.bs.popover', () => initContent(popover));
            close();
        }
        popover.show();
        open = popover;
        rememberOpening();
    };

    document.querySelectorAll('.verse-number[data-link]').forEach((number) => {
        number.classList.add('is-clickable');
        number.tabIndex = 0;
        number.setAttribute('role', 'button');
        const title = `${number.classList.contains('has-note') ? 'Jegyzet, más' : 'Más'} fordítások, hasonló versek`;
        number.setAttribute('aria-label', `${number.dataset.verse}. vers: ${title.toLowerCase()}`);
        number.title = title;
        const toggle = () => (open && open === bootstrap.Popover.getInstance(number) ? close() : show(number));
        number.addEventListener('click', toggle);
        number.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggle();
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (open && event.target.isConnected && !event.target.closest('.popover, .verse-number')) {
            close();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
}
