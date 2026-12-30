/**
 * Pictures and quotations beside the text. Where there is room, as many of them stand level with
 * their phrases as fit, the most important ones first; the pictures left over stand below the
 * text. On narrow screens a pile of pictures and the underlined phrases open them as cards, which
 * can be paged through in the order of the text.
 */
const GAP = 36;
const RISE = 70;
const FALL = 135;
const PILE_SIZE = 3;

/**
 * Finds the place of the notes of one side, or returns null if they do not all fit near their phrases.
 *
 * @param {Array<{level: number, height: number, priority: number}>} notes
 * @return {Map<object, number>|null} The top of every note.
 */
export function arrange(notes) {
    const ordered = [...notes].sort((a, b) => a.level - b.level || a.priority - b.priority);
    const tops = new Map();
    let free = 0;
    for (const note of ordered) {
        const top = Math.max(note.level - RISE, free);
        if (top > note.level + FALL) {
            return null;
        }
        tops.set(note, top);
        free = top + note.height + GAP;
    }
    let limit = Infinity;
    for (const note of ordered.reverse()) {
        const top = Math.max(tops.get(note), Math.min(note.level, limit - note.height));
        tops.set(note, top);
        limit = top - GAP;
    }

    return tops;
}

/**
 * Takes the notes in the order of their importance, leaving out those that no longer fit.
 */
export function choose(notes) {
    const taken = [];
    for (const note of [...notes].sort((a, b) => a.priority - b.priority || a.level - b.level)) {
        if (arrange([...taken, note]) !== null) {
            taken.push(note);
        }
    }

    return arrange(taken);
}

function initPassage(passage, openCards) {
    const text = passage.querySelector('.passage-text');
    const verses = text.querySelector('.parsedVerses');
    const list = text.querySelector('.margin-notes');
    const notes = [...list.querySelectorAll('.margin-note')].map(element => {
        const link = verses.querySelector(`.margin-note-link[href="#${element.id}"]`);

        return {
            element,
            link,
            anchor: link ?? document.getElementById(element.dataset.anchor),
            priority: Number(element.dataset.priority),
            side: element.dataset.side,
            isShown: false,
        };
    }).sort((a, b) => a.anchor.compareDocumentPosition(b.anchor) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1);
    const hasMargins = () => getComputedStyle(list).getPropertyValue('--has-margins').trim() === '1';

    const levelOf = anchor => (anchor.getClientRects()[0] ?? anchor.nextElementSibling.getClientRects()[0] ?? anchor.parentElement.getBoundingClientRect()).top
        - text.getBoundingClientRect().top;

    function place() {
        notes.forEach(note => {
            note.isShown = true;
            note.element.classList.remove('is-placed', 'is-below', 'is-left-out');
            note.element.style.top = '';
        });
        if (hasMargins()) {
            notes.forEach(note => note.element.classList.add('is-placed'));
            notes.forEach(note => {
                note.level = levelOf(note.anchor);
                note.height = note.element.offsetHeight;
            });
            let bottom = 0;
            for (const side of ['left', 'right']) {
                const onSide = notes.filter(note => note.side === side);
                const tops = choose(onSide);
                for (const note of onSide) {
                    if (tops.has(note)) {
                        note.element.style.top = `${tops.get(note)}px`;
                        bottom = Math.max(bottom, tops.get(note) + note.height);
                        continue;
                    }
                    note.isShown = note.element.querySelector('.margin-note-preview img') !== null;
                    note.element.classList.remove('is-placed');
                    note.element.classList.add(note.isShown ? 'is-below' : 'is-left-out');
                }
            }
            list.style.marginTop = `${Math.max(0, bottom - verses.offsetTop - verses.offsetHeight)}px`;
        }
        notes.forEach(({ link, isShown }) => {
            link?.classList.toggle('is-left-out', !isShown);
            link?.toggleAttribute('tabindex', !isShown);
            if (!isShown) {
                link?.setAttribute('tabindex', '-1');
            }
        });
    }

    for (const note of notes) {
        const targets = [note.element.querySelector('.margin-note-preview'), note.link].filter(Boolean);
        const highlight = isActive => [note.element, note.link].forEach(element => element?.classList.toggle('is-active', isActive));
        for (const target of targets) {
            target.addEventListener('mouseenter', () => highlight(true));
            target.addEventListener('mouseleave', () => highlight(false));
            target.addEventListener('focus', () => highlight(true));
            target.addEventListener('blur', () => highlight(false));
            target.addEventListener('click', event => {
                event.preventDefault();
                openCards(notes, note);
            });
        }
    }

    const observer = new ResizeObserver(place);
    observer.observe(passage);
    observer.observe(verses);
    document.fonts?.ready.then(place);
    place();

    return { text, notes, hasMargins };
}

function initDialog(dialog) {
    const cards = dialog.querySelector('.margin-note-cards');
    const step = () => cards.children[1] ? cards.children[1].offsetLeft - cards.children[0].offsetLeft : cards.offsetWidth;
    const goTo = (index, behavior) => cards.scrollTo({ left: index * step(), behavior });
    const move = change => {
        const count = cards.children.length;
        const isAtEnd = cards.scrollLeft + cards.offsetWidth >= cards.scrollWidth - 2;
        const current = isAtEnd ? count - 1 : Math.round(cards.scrollLeft / step());
        const isReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        goTo((current + change + count) % count, isReduced ? 'instant' : 'smooth');
    };

    dialog.querySelector('.margin-note-close').addEventListener('click', () => dialog.close());
    dialog.querySelector('.margin-note-previous').addEventListener('click', () => move(-1));
    dialog.querySelector('.margin-note-next').addEventListener('click', () => move(1));
    dialog.addEventListener('click', event => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
    dialog.addEventListener('keydown', event => {
        const change = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
        if (change) {
            event.preventDefault();
            move(change);
        }
    });

    return (notes, note) => {
        const shown = notes.filter(({ isShown }) => isShown);
        cards.replaceChildren(...shown.map(({ element }) => element.querySelector('.margin-note-card').cloneNode(true)));
        dialog.showModal();
        goTo(Math.max(0, shown.indexOf(note)), 'instant');
    };
}

/** The pile is there only while a text that has notes is on the screen, and opens the notes of that text. */
function initPile(pile, passages, openCards) {
    let current = null;
    const inView = new Set();
    const update = () => {
        const passage = passages.find(({ text }) => inView.has(text)) ?? null;
        if (passage !== null && passage !== current) {
            const images = passage.notes.map(({ element }) => element.querySelector('.margin-note-preview img')).filter(Boolean);
            pile.replaceChildren(...images.slice(0, PILE_SIZE).map(image => {
                const copy = image.cloneNode();
                copy.alt = '';
                copy.removeAttribute('loading');

                return copy;
            }));
            if (images.length === 0) {
                pile.innerHTML = '<i class="bi-quote" aria-hidden="true"></i>';
            }
        }
        current = passage;
        pile.hidden = passage === null || passage.hasMargins();
    };
    const observer = new IntersectionObserver(entries => {
        entries.forEach(({ target, isIntersecting }) => inView[isIntersecting ? 'add' : 'delete'](target));
        update();
    });
    passages.forEach(({ text }) => observer.observe(text));
    window.addEventListener('resize', update);
    pile.addEventListener('click', () => openCards(current.notes, current.notes[0]));
}

export function initMarginNotes() {
    const dialog = document.querySelector('.margin-note-dialog');
    if (dialog === null) {
        return;
    }
    const openCards = initDialog(dialog);
    const passages = [...document.querySelectorAll('.passage-with-notes')].map(passage => initPassage(passage, openCards));
    initPile(document.querySelector('.margin-note-pile'), passages, openCards);
}
