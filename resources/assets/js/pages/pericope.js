/**
 * Pericope pages: on wide screens every note stands level with its phrase, on narrow ones the
 * phrase opens its note as a pop-up, as in the large print view of any width. Without this script the notes are listed under the text.
 */
import { LARGE_PRINT_EVENT, isLargePrint } from '../largePrint.js';

const GAP = 24;

/* The same width as in pericope.css; the fixed menu is not part of it. */
const MARGINS_FROM = 1080;

function initPericope(root) {
    let hadMargins = null;
    const hasMargins = () => root.clientWidth >= MARGINS_FROM && !isLargePrint(document.documentElement);
    const columns = root.querySelector('.columns');
    const article = columns.querySelector('article');
    const aside = columns.querySelector('.notes');
    const dialog = document.querySelector('.pericope-dialog');
    const notes = [...aside.querySelectorAll('.note')].map(element => ({
        element,
        link: article.querySelector(`a[href="#${element.id}"]`),
    }));

    root.classList.add('has-popups');
    notes.forEach(({ element, link }) => element.classList.toggle('is-linked', link !== null));

    /**
     * Facts go to the left and quotations to the right, unless the other side is much closer.
     * The text stays in view beside notes that run on below it.
     */
    function place() {
        if (hadMargins !== null && hadMargins !== hasMargins() && dialog.open) {
            dialog.close();
        }
        hadMargins = hasMargins();
        columns.style.minHeight = '';
        article.style.top = `${Math.min(GAP, window.innerHeight - article.offsetHeight - 2 * GAP)}px`;
        aside.classList.toggle('is-placed', hasMargins());
        if (!hasMargins()) {
            notes.forEach(({ element }) => { element.style.top = ''; });
            return;
        }
        const top = article.getBoundingClientRect().top;
        const free = { left: 0, right: 0 };
        for (const { element, link } of notes) {
            const level = link ? link.getClientRects()[0].top - top - 4 : 0;
            const preferred = element.dataset.kind === 'quotation' ? 'right' : 'left';
            const other = preferred === 'left' ? 'right' : 'left';
            const delay = side => Math.max(0, free[side] - level);
            const side = delay(preferred) > delay(other) + 80 ? other : preferred;
            const position = Math.max(free[side], level);
            element.classList.toggle('on-left', side === 'left');
            element.classList.toggle('on-right', side === 'right');
            element.style.top = `${position}px`;
            free[side] = position + element.offsetHeight + GAP;
        }
        columns.style.minHeight = `${Math.max(free.left, free.right)}px`;
    }

    function open(element) {
        const copy = element.cloneNode(true);
        copy.removeAttribute('id');
        copy.removeAttribute('style');
        copy.classList.remove('is-active', 'is-linked', 'on-left', 'on-right');
        copy.querySelectorAll('img').forEach(image => image.removeAttribute('loading'));
        dialog.querySelector('.dialog-content').replaceChildren(copy);
        dialog.showModal();
        dialog.scrollTop = 0;
    }

    for (const { element, link } of notes) {
        const highlight = active => {
            element.classList.toggle('is-active', active);
            link?.classList.toggle('is-active', active);
        };
        for (const target of [element, link].filter(Boolean)) {
            target.addEventListener('mouseenter', () => highlight(true));
            target.addEventListener('mouseleave', () => highlight(false));
        }
        link?.addEventListener('focus', () => highlight(true));
        link?.addEventListener('blur', () => highlight(false));
        link?.addEventListener('click', event => {
            event.preventDefault();
            open(element);
        });
        element.querySelector('img')?.addEventListener('click', () => open(element));
    }

    dialog.querySelector('.dialog-close').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    const observer = new ResizeObserver(place);
    observer.observe(article);
    notes.forEach(({ element }) => observer.observe(element));
    document.addEventListener(LARGE_PRINT_EVENT, place);
    window.addEventListener('resize', place);
    document.fonts?.ready.then(place);
}

const pericope = document.querySelector('.pericope');
if (pericope) {
    initPericope(pericope);
}
