const STORAGE_KEY = 'kaldi1626Normalized';

function normalizedIsChosen() {
    try {
        return localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

function rememberChoice(normalized) {
    try {
        localStorage.setItem(STORAGE_KEY, normalized ? '1' : '0');
    } catch {
        // The choice then lasts until the page is left.
    }
}

/**
 * Lets the reader change between the spelling of 1626, which the page opens with, and today's.
 */
export function initKaldi1626Spelling(root = document) {
    const container = root.querySelector('.kaldi1626');
    const button = root.querySelector('.kaldi1626SpellingToggle');
    let normalized = normalizedIsChosen();

    function render() {
        container?.classList.toggle('showsNormalized', normalized);
        button?.classList.toggle('active', normalized);
        button?.setAttribute('aria-pressed', String(normalized));
    }

    button?.addEventListener('click', () => {
        normalized = !normalized;
        rememberChoice(normalized);
        render();
    });
    render();
}
