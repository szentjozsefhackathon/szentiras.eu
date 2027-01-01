const ZOOM = 2.5;
const HOLD_MILLISECONDS = 250;
const HOLD_TOLERANCE = 10;
const MARGIN = 8;
const FINGER_GAP = 36;

const clamp = (value, lowest, highest) => Math.max(lowest, Math.min(value, highest));

/**
 * Where the lens stands in the window and which part of the enlarged image it shows.
 * The point under the mouse or finger is always in the middle of the lens.
 */
export function lensLayout({ x, y, image, lens, viewport, aboveFinger = false, zoom = ZOOM }) {
    const pointX = clamp(x, image.left, image.left + image.width) - image.left;
    const pointY = clamp(y, image.top, image.top + image.height) - image.top;
    const top = aboveFinger ? y - FINGER_GAP - lens.height : y - lens.height / 2;
    const noRoomAbove = aboveFinger && top < MARGIN;

    return {
        left: clamp(x - lens.width / 2, MARGIN, viewport.width - lens.width - MARGIN),
        top: clamp(noRoomAbove ? y + FINGER_GAP : top, MARGIN, viewport.height - lens.height - MARGIN),
        backgroundWidth: image.width * zoom,
        backgroundHeight: image.height * zoom,
        backgroundX: lens.width / 2 - pointX * zoom,
        backgroundY: lens.height / 2 - pointY * zoom,
    };
}

/**
 * Enlarges the photograph of the printed page under the mouse, or under a finger that is held on it.
 * A quick swipe still scrolls the page, and a tap still opens the image.
 */
export function initKaldi1626Magnifier() {
    const links = document.querySelectorAll('.kaldi1626PageImage a[data-magnified]');
    if (links.length === 0) {
        return;
    }

    const lens = document.createElement('div');
    lens.className = 'kaldi1626Lens';
    lens.hidden = true;
    lens.setAttribute('aria-hidden', 'true');
    document.body.append(lens);

    const hide = () => { lens.hidden = true; };

    function show(image, x, y, aboveFinger) {
        if (!image.complete || image.naturalWidth === 0) {
            return;
        }
        lens.hidden = false;
        const layout = lensLayout({
            x,
            y,
            aboveFinger,
            image: image.getBoundingClientRect(),
            lens: { width: lens.offsetWidth, height: lens.offsetHeight },
            viewport: { width: document.documentElement.clientWidth, height: window.innerHeight },
        });
        const source = `url("${image.currentSrc}")`;
        if (lens.style.backgroundImage !== source) {
            lens.style.backgroundImage = source;
        }
        lens.style.left = `${layout.left}px`;
        lens.style.top = `${layout.top}px`;
        lens.style.backgroundSize = `${layout.backgroundWidth}px ${layout.backgroundHeight}px`;
        lens.style.backgroundPosition = `${layout.backgroundX}px ${layout.backgroundY}px`;
    }

    links.forEach(link => {
        const image = link.querySelector('img');
        let holdTimer = null;
        let start = null;
        let held = false;

        link.addEventListener('pointermove', event => {
            if (event.pointerType !== 'touch') {
                show(image, event.clientX, event.clientY, false);
            }
        });
        link.addEventListener('pointerleave', event => {
            if (event.pointerType !== 'touch') {
                hide();
            }
        });

        const endHold = () => {
            clearTimeout(holdTimer);
            held = false;
            hide();
        };

        link.addEventListener('touchstart', event => {
            endHold();
            if (event.touches.length !== 1) {
                return;
            }
            start = { x: event.touches[0].clientX, y: event.touches[0].clientY };
            holdTimer = setTimeout(() => {
                held = true;
                show(image, start.x, start.y, true);
            }, HOLD_MILLISECONDS);
        }, { passive: true });
        link.addEventListener('touchmove', event => {
            const { clientX, clientY } = event.touches[0];
            if (held) {
                event.preventDefault();
                show(image, clientX, clientY, true);
            } else if (Math.hypot(clientX - start.x, clientY - start.y) > HOLD_TOLERANCE) {
                clearTimeout(holdTimer);
            }
        }, { passive: false });
        link.addEventListener('touchend', event => {
            if (held) {
                event.preventDefault();
            }
            endHold();
        });
        link.addEventListener('touchcancel', endHold);
        link.addEventListener('contextmenu', event => {
            if (held) {
                event.preventDefault();
            }
        });
    });

    window.addEventListener('scroll', hide, { passive: true });
}
