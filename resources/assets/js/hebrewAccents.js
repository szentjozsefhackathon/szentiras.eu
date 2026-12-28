const STORAGE_KEY = 'hebrewAccents';

function accentsAreShown() {
    try {
        return localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

function rememberAccents(shown) {
    try {
        localStorage.setItem(STORAGE_KEY, shown ? '1' : '0');
    } catch {
        // The choice then lasts until the page is left.
    }
}

/**
 * Prints the Hebrew words of `root` with or without their cantillation marks. The server sends them
 * without the marks, the full form is in `data-accented`.
 */
export function applyHebrewAccents(root = document, shown = accentsAreShown()) {
    root.querySelectorAll('[data-accented]').forEach(element => {
        element.dataset.plain ??= element.textContent;
        element.textContent = shown ? element.dataset.accented : element.dataset.plain;
    });
}

export function initHebrewAccents() {
    const button = document.querySelector('.hebrewAccentsToggle');
    let shown = accentsAreShown();

    function render() {
        applyHebrewAccents(document, shown);
        button?.setAttribute('aria-pressed', String(shown));
        button?.classList.toggle('active', shown);
    }

    button?.addEventListener('click', () => {
        shown = !shown;
        rememberAccents(shown);
        render();
    });
    render();
}
