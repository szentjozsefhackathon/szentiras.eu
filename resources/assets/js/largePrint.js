/**
 * Large print view: one button enlarges the whole site and sets the text for low vision readers.
 *
 * The view is an attribute on the root element, picked up by largePrint.less. Its text size and
 * reading preferences are stored apart from those of the normal view, so what the reader has set
 * in one view is still there after a visit to the other.
 */

export const LARGE_PRINT_STORAGE_KEY = 'largePrint';

export const LARGE_PRINT_ATTRIBUTE = 'data-large-print';

/** Dispatched on the document after the view has been switched. */
export const LARGE_PRINT_EVENT = 'largeprintchange';

/** Reading preferences of the large print view, until the reader changes them there. */
export const LARGE_PRINT_PREFERENCES = {
    font: 'hyperlegible',
    spacing: 'comfortable',
    align: 'left',
    contrast: 'high',
};

export function isLargePrint(root) {
    return root.hasAttribute(LARGE_PRINT_ATTRIBUTE);
}

/**
 * Name of the store of a setting in the current view.
 */
export function viewStorageKey(root, key) {
    return isLargePrint(root) ? `${key}LargePrint` : key;
}

/**
 * Settings of the current view: in large print the reader's own choices on top of the preset.
 */
export function withViewDefaults(root, preferences) {
    return isLargePrint(root) ? { ...LARGE_PRINT_PREFERENCES, ...preferences } : preferences;
}

/**
 * The first verse on the screen, so that the reader can be kept there while the text is resized.
 */
function findVerseInView() {
    return [...document.querySelectorAll('.parsedVerses .verse-anchor')]
        .map(anchor => anchor.nextElementSibling ?? anchor.parentElement)
        .find(verse => verse.getBoundingClientRect().top >= 0) ?? null;
}

/**
 * Wires up the button of the menu.
 */
export function initLargePrint() {
    const root = document.documentElement;

    document.querySelectorAll('.large-print-toggle').forEach((button) => {
        button.addEventListener('click', () => {
            const verse = window.scrollY > 0 ? findVerseInView() : null;
            const top = verse?.getBoundingClientRect().top;
            const isOn = root.toggleAttribute(LARGE_PRINT_ATTRIBUTE);

            try {
                if (isOn) {
                    localStorage.setItem(LARGE_PRINT_STORAGE_KEY, 'on');
                } else {
                    localStorage.removeItem(LARGE_PRINT_STORAGE_KEY);
                }
            } catch (e) { /* private mode: the view still applies for this page view */ }

            document.dispatchEvent(new CustomEvent(LARGE_PRINT_EVENT));

            if (verse) {
                window.scrollBy({ top: verse.getBoundingClientRect().top - top, behavior: 'instant' });
            }
        });
    });
}
