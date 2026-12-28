const STEPS = ['corpus', 'book', 'chapter'];

/**
 * Testament, book and chapter chosen one after the other in the same place: the button and its list
 * keep their size and position, so the pointer can stay where it is. The back button is on the right.
 */
class QuickChapterSelector {

    constructor(translation = null) {
        this.translation = translation;
        this.booksPromise = null;
        this.step = STEPS[0];
    }

    init() {
        this.root = document.getElementById('quickChapterSelector');
        if (!this.root) return;

        this.back = this.root.querySelector('.quick-chapter-back');
        this.spinner = this.root.querySelector('.quick-chapter-spinner');
        this.loadBooks().catch(() => { });

        STEPS.forEach(step => this.button(step).addEventListener('show.bs.dropdown', () => this.makeRoom(step)));
        this.menu('corpus').querySelectorAll('.dropdown-item').forEach(item => {
            item.addEventListener('click', () => this.chooseCorpus(item.dataset.value, item.textContent));
        });
        this.back.addEventListener('click', () => this.goTo(STEPS[STEPS.indexOf(this.step) - 1]));
    }

    dropdown(step) {
        return this.root.querySelector(`[data-step="${step}"]`);
    }

    button(step) {
        return this.dropdown(step).querySelector('.dropdown-toggle');
    }

    menu(step) {
        return this.dropdown(step).querySelector('.dropdown-menu');
    }

    /**
     * Starts again after a failed request.
     */
    loadBooks() {
        this.booksPromise ??= fetch(this.translation ? `/internal-api/books/${this.translation}` : '/internal-api/books')
            .then(response => response.ok ? response.json() : Promise.reject(new Error(`HTTP ${response.status}`)))
            .then(response => response.books)
            .catch(error => {
                this.booksPromise = null;
                console.error('Failed to load the books:', error);
                throw error;
            });
        return this.booksPromise;
    }

    async chooseCorpus(corpus, name) {
        this.spinner.classList.remove('hidden');
        try {
            const books = (await this.loadBooks()).filter(book => book.corpus == corpus);
            this.fill('book', `${name}: könyv`, books.map(book => {
                const item = document.createElement('button');
                item.type = 'button';
                item.append(Object.assign(document.createElement('strong'), { textContent: book.abbrev }), ' ',
                    Object.assign(document.createElement('small'), { textContent: book.name }));
                item.addEventListener('click', () => this.chooseBook(book));
                return item;
            }));
            this.goTo('book', true);
        } catch {
            this.goTo('corpus');
        } finally {
            this.spinner.classList.add('hidden');
        }
    }

    chooseBook(book) {
        const prefix = this.translation ? `/${this.translation}` : '';
        this.fill('chapter', `${book.abbrev}: fejezet`, Array.from({ length: book.chapterCount }, (_, index) => {
            const item = document.createElement('a');
            item.href = `${prefix}/${book.abbrev}${index + 1}`;
            item.textContent = index + 1;
            return item;
        }));
        this.goTo('chapter', true);
    }

    fill(step, label, items) {
        items.forEach(item => item.classList.add('dropdown-item'));
        this.button(step).textContent = label;
        this.menu(step).replaceChildren(...items);
    }

    /**
     * Opens the list only after the click that chose the previous item, because that click closes every open list.
     */
    goTo(step, open = false) {
        this.step = step;
        STEPS.forEach(other => this.dropdown(other).classList.toggle('hidden', other !== step));
        this.back.classList.toggle('invisible', step === STEPS[0]);
        setTimeout(() => {
            this.button(step).focus({ preventScroll: true });
            if (open) {
                bootstrap.Dropdown.getOrCreateInstance(this.button(step)).show();
                this.menu(step).scrollTop = 0;
            }
        });
    }

    /**
     * The lists always open downwards. When the longest one would not fit, the page moves once, at the first list.
     */
    makeRoom(step) {
        const listHeight = parseFloat(getComputedStyle(this.menu(step)).maxHeight) || 0;
        const missing = this.button(step).getBoundingClientRect().bottom + listHeight + 12 - window.innerHeight;
        if (missing > 0) {
            window.scrollBy({ top: missing });
        }
    }
}

export default function initQuickChapterSelector(translation = null) {
    const quickChapterSelector = new QuickChapterSelector(translation);
    quickChapterSelector.init();
}
