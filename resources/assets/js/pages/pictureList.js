/* Searches, narrows and turns the list of picture pages without reloading; without it the form and the links work too. */
const form = document.querySelector('.pictureSearch');
const results = document.getElementById('pictureResults');

if (form && results) {
    const input = form.elements.q;
    let timer = null;
    let controller = null;

    const load = async (url) => {
        controller?.abort();
        controller = new AbortController();
        try {
            const response = await fetch(url, { signal: controller.signal });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            results.innerHTML = page.getElementById('pictureResults').innerHTML;
            form.elements.csoport?.remove();
            const group = new URL(url).searchParams.get('csoport');
            if (group) {
                form.append(Object.assign(document.createElement('input'), { type: 'hidden', name: 'csoport', value: group }));
            }
            history.replaceState(null, '', url);
            return true;
        } catch (error) {
            if (error.name !== 'AbortError') {
                location.href = url;
            }
            return false;
        }
    };

    const search = () => {
        clearTimeout(timer);
        const url = new URL(form.action);
        new FormData(form).forEach((value, name) => value.trim() && url.searchParams.set(name, value.trim()));
        return load(url.href);
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, 250);
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        search();
    });
    results.addEventListener('click', async (event) => {
        const link = event.target.closest('.pictureGroups a, a[data-page]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }
        event.preventDefault();
        clearTimeout(timer);
        const url = new URL(link.href);
        const words = input.value.trim();
        if (!link.dataset.page) {
            words ? url.searchParams.set('q', words) : url.searchParams.delete('q');
        }
        if (await load(url.href) && link.dataset.page) {
            form.scrollIntoView();
        }
    });
}
