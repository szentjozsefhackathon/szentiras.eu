import initPdfModal from '../pdfDialog.js';
import { VerseCardDialog } from '../verseCardDialog.js';
import { initGreekWordPanel } from '../greekWordPanel.js';
import { initVersePopovers } from '../versePopover.js';
import { initVerseAnalysisToggles } from '../verseAnalysis.js';
import { initReadAloud } from '../readAloud.js';
import { initMarginNotes } from '../marginNotes.js';
import { showPlaceMap } from '../placeMap.js';

/** Shows on a switch whether the part of the page it controls is visible. */
function setPressed(button, isPressed) {
    $(button).toggleClass('active', isPressed).attr('aria-pressed', String(isPressed));
}

const initToggler = function () {
    var delay = 400;
    var toggles = [
        {
            storageKey: 'hideHeadings',
            selector: '.heading',
            toggleButton: '#toggleHeadings'
        },
        {
            storageKey: 'hideNumbers',
            selector: '.verse-number, .numv, .numchapter',
            toggleButton: '#toggleNumv'
        },
        {
            storageKey: 'hideXrefs',
            selector: '.xref',
            toggleButton: '#toggleXrefs'
        },
        {
            storageKey: 'hidePlaces',
            selector: '.place-icon',
            hiddenByDefault: true,
            toggleButton: '#togglePlaces'
        }
    ];

    toggles.forEach(function (toggle) {
        var state = localStorage.getItem(toggle.storageKey);
        if (state === 'true' || (state === null && toggle.hiddenByDefault)) {
            $(toggle.selector).addClass('hidden');
            setPressed(toggle.toggleButton, false);
        } else {
            $(toggle.selector).removeClass('hidden');
            setPressed(toggle.toggleButton, true);
        }

        $(toggle.toggleButton).click(function (e) {
            e.preventDefault();
            if ($(toggle.toggleButton).hasClass('active')) {
                $(toggle.selector).fadeOut(delay);
                $(toggle.selector).addClass('hidden');
                setPressed(toggle.toggleButton, false);
                localStorage.setItem(toggle.storageKey, 'true');
            } else {
                $(toggle.selector).removeClass('hidden');
                $(toggle.selector).fadeIn(delay);
                setPressed(toggle.toggleButton, true);
                localStorage.setItem(toggle.storageKey, 'false');
            }
        });
    });
}

function xrefPopovers() {

    async function getXrefPopoverContent(element, loadingPopover, popover) {
        if (!element.dataset.loaded) {
            loadingPopover.show();
            fetch(`/xref/${element.getAttribute("data-link")}`)
                .then(response => response.json())
                .then(data => {
                    loadingPopover.hide();
                    popover.setContent({ '.popover-body': data });
                    popover.show();
                    element.dataset.loaded = true;
                    element.addEventListener("shown.bs.popover", () => {
                        popover.tip.querySelector('.btn-close').addEventListener("click", () => {
                            popover.hide();
                        });
                    });
                })
                .catch((e) => {
                    loadingPopover.hide();
                    console.log("Error loading content", e);
                    popover.setContent({ '.popover-body': ":( Hiba a betöltés során" });
                    setTimeout(() => { popover.hide() }, 1000);
                    element.dataset.loaded = true;
                });
        } else {
            popover.show();
            element.addEventListener("shown.bs.popover", () => {
                popover.tip.querySelector('.btn-close').addEventListener("click", () => {
                    popover.hide();
                });
            });

        }
    }

    const triggers = document.querySelectorAll("a.xref");
    [...triggers].map(trigger => {
        const loadingPopover = new bootstrap.Popover(trigger,
            {
                trigger: 'click',
                placement: "auto",
                content: "Betöltés....",
            }
        );
        const popover = new bootstrap.Popover(trigger,
            {
                trigger: 'manual',
                html: true,
                placement: "auto",
                content: "Betöltés....",
                sanitize: false
            }
        );
        trigger.addEventListener("click", () => {
            getXrefPopoverContent(trigger, loadingPopover, popover);
        });
    });
}

function initQrModal() {
    const qrModal = document.getElementById('qrModal');
    if (qrModal) {
        qrModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const recipient = button.getAttribute('data-bs-view');
            fetch(`${recipient}`)
                .then(response => response.text())
                .then(data => {
                    const qrModalContent = qrModal.querySelector('.modal-content');
                    qrModalContent.innerHTML = `${data}`;
                })
                .catch((e) => {
                    console.log("Error loading content", e);
                });
        });
    }
}

function footnotePopovers() {
    const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
    [...popoverTriggerList].map(popoverTriggerEl => new bootstrap.Popover(popoverTriggerEl));
}

function scrollToVerse() {
    const scrollTo = $('#data').data('scroll-to');
    if (scrollTo) {
        const element = document.getElementById('v_' + scrollTo);
        if (element) {
            element.scrollIntoView({ behavior: 'smooth' });
        }
    }
}

function initPlaceModal() {
    const placeModal = document.getElementById('placeModal');
    if (placeModal) {
        placeModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const placeIds = button.getAttribute('data-place-ids');
            const placeModalBody = document.getElementById('placeModalBody');

            if (placeIds) {
                fetch(`/place/${placeIds}`)
                    .then(response => response.json())
                    .then(data => {
                        placeModalBody.innerHTML = data;
                        // Wait for modal to be fully shown before initializing map
                        setTimeout(() => {
                            showPlaceMap(document.getElementById('placeMapContainer'), document.getElementById('placeMapData'));
                        }, 100);
                    })
                    .catch((e) => {
                        console.log("Error loading place content", e);
                        placeModalBody.innerHTML = '<p class="text-danger">Hiba a hely adatainak betöltésekor</p>';
                    });
            }
        });
    }
}
function initVerseCardModal() {
    const verseCardModal = document.getElementById('verseCardModal');
    let opener = null;
    if (verseCardModal) {
        verseCardModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            opener = button;
            const recipient = button.getAttribute('data-bs-view');
            fetch(`${recipient}`)
                .then(response => response.text())
                .then(data => {
                    const verseCardModalContent = verseCardModal.querySelector('.modal-content');
                    verseCardModalContent.innerHTML = `${data}`;
                    // Reinitialize VerseCardDialog after content is loaded
                    new VerseCardDialog();
                })
                .catch((e) => {
                    console.log("Error loading verse card dialog", e);
                });
        });
        verseCardModal.addEventListener('hide.bs.modal', () => {
            const active = document.activeElement;
            if (active && verseCardModal.contains(active)) {
                active.blur(); // simplest + very effective
            }
        });
        verseCardModal.addEventListener('hidden.bs.modal', () => {
            (opener || document.getElementById('openVerseCardButton'))?.focus();
        });

    }
}

initMarginNotes();
initToggler();
initVersePopovers();
footnotePopovers();
xrefPopovers();
initQrModal();
initPdfModal();
initPlaceModal();
initVerseCardModal();

initGreekWordPanel();
initVerseAnalysisToggles();
initReadAloud();

scrollToVerse();
