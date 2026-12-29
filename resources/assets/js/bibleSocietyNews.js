/**
 * Fills the news boxes of the Bible Society (one for wide, one for narrow screens) with one request.
 * If there are no news, the link to their home page stays.
 */
export function loadBibleSocietyNews() {
    const boxes = document.querySelectorAll('.bible-society-news');
    if (boxes.length === 0) return;

    fetch(boxes[0].dataset.url)
        .then((response) => (response.status === 200 ? response.text() : ''))
        .then((html) => {
            if (html === '') return;
            boxes.forEach((box) => {
                box.innerHTML = html;
            });
        })
        .catch((error) => console.error('Error loading the Bible Society news:', error));
}
