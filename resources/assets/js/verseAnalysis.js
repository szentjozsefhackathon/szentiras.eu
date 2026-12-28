export function setVerseAnalysisVisibility(button, target, shouldExpand, documentRoot = document) {
    const verseText = documentRoot.getElementById(button.dataset.replaces);

    target.classList.toggle('d-none', !shouldExpand);

    if (verseText) {
        verseText.classList.toggle('d-none', shouldExpand);

        if (shouldExpand) {
            verseText.setAttribute('aria-hidden', 'true');
        } else {
            verseText.removeAttribute('aria-hidden');
        }
    }

    button.setAttribute('aria-expanded', shouldExpand ? 'true' : 'false');
    button.title = shouldExpand ? 'Elemzés elrejtése' : 'Vers elemzése';
}

/**
 * Loads the analysis of a verse when its button is first pressed, then switches between the text and the analysis.
 */
export function initVerseAnalysisToggles(onLoaded = () => {}) {
    document.addEventListener('click', event => {
        const button = event.target.closest('.verse-analysis-toggle');

        if (!button) {
            return;
        }

        event.preventDefault();

        const target = document.getElementById(button.getAttribute('aria-controls'));

        if (!target || button.getAttribute('aria-busy') === 'true') {
            return;
        }

        if (target.dataset.loaded === 'true') {
            const shouldExpand = target.classList.contains('d-none');
            setVerseAnalysisVisibility(button, target, shouldExpand);

            return;
        }

        const originalContent = button.innerHTML;
        button.setAttribute('aria-busy', 'true');
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>';

        fetch(button.dataset.url, {
            cache: 'no-cache',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Verse analysis request failed with status ${response.status}`);
                }

                return response.text();
            })
            .then(html => {
                target.innerHTML = html;
                target.dataset.loaded = 'true';
                onLoaded(target);
                setVerseAnalysisVisibility(button, target, true);
            })
            .catch(error => {
                console.log('Error loading verse analysis', error);
                target.innerHTML = '<span class="text-danger ms-1" role="alert">Az elemzés betöltése nem sikerült. Kérjük, próbálja újra.</span>';
                target.classList.remove('d-none');
                button.setAttribute('aria-expanded', 'true');
            })
            .finally(() => {
                button.removeAttribute('aria-busy');
                button.disabled = false;
                button.innerHTML = originalContent;
            });
    });
}
