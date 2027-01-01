import assert from 'node:assert/strict';
import test from 'node:test';
import { initKaldi1626Spelling } from '../../resources/assets/js/kaldi1626Spelling.js';

function createElement() {
    const classes = new Set();
    return {
        classes,
        attributes: {},
        classList: { toggle: (name, on) => (on ? classes.add(name) : classes.delete(name)) },
        setAttribute(name, value) { this.attributes[name] = value; },
        addEventListener(type, listener) { this.click = listener; },
    };
}

test('the page opens with the spelling of 1626 and the button changes it', () => {
    const container = createElement();
    const button = createElement();
    initKaldi1626Spelling({ querySelector: selector => (selector === '.kaldi1626' ? container : button) });

    assert.equal(container.classes.has('showsNormalized'), false);
    assert.equal(button.attributes['aria-pressed'], 'false');
    button.click();
    assert.equal(container.classes.has('showsNormalized'), true);
    assert.equal(button.attributes['aria-pressed'], 'true');
    button.click();
    assert.equal(container.classes.has('showsNormalized'), false);
});
