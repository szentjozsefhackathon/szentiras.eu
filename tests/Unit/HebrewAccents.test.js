import assert from 'node:assert/strict';
import test from 'node:test';
import { applyHebrewAccents } from '../../resources/assets/js/hebrewAccents.js';

test('the cantillation marks can be switched on and off again', () => {
    const word = { textContent: 'בָּרָא', dataset: { accented: 'בָּרָ֣א' } };
    const root = { querySelectorAll: () => [word] };

    applyHebrewAccents(root, true);
    assert.equal(word.textContent, 'בָּרָ֣א');
    applyHebrewAccents(root, false);
    assert.equal(word.textContent, 'בָּרָא');
});

test('the marks stay hidden where nothing is stored', () => {
    const word = { textContent: 'בָּרָא', dataset: { accented: 'בָּרָ֣א' } };

    applyHebrewAccents({ querySelectorAll: () => [word] });
    assert.equal(word.textContent, 'בָּרָא');
});
