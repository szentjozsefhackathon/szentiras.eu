import assert from 'node:assert/strict';
import test from 'node:test';
import {
    LARGE_PRINT_ATTRIBUTE,
    LARGE_PRINT_PREFERENCES,
    isLargePrint,
    viewStorageKey,
    withViewDefaults,
} from '../../resources/assets/js/largePrint.js';
import { normalizeReadingPreferences } from '../../resources/assets/js/readingPreferences.js';

const normal = { hasAttribute: () => false };
const large = { hasAttribute: name => name === LARGE_PRINT_ATTRIBUTE };

test('the view is read from the root element', () => {
    assert.equal(isLargePrint(normal), false);
    assert.equal(isLargePrint(large), true);
});

test('the two views store their settings apart', () => {
    assert.equal(viewStorageKey(normal, 'fontScale'), 'fontScale');
    assert.equal(viewStorageKey(large, 'fontScale'), 'fontScaleLargePrint');
});

test('the preset applies in large print only', () => {
    assert.deepEqual(withViewDefaults(normal, {}), {});
    assert.deepEqual(withViewDefaults(large, {}), LARGE_PRINT_PREFERENCES);
});

test('the choices of the reader come before the preset', () => {
    assert.equal(withViewDefaults(large, { contrast: 'normal' }).contrast, 'normal');
});

test('the preset holds only values the reading preferences know', () => {
    assert.deepEqual(normalizeReadingPreferences(LARGE_PRINT_PREFERENCES), LARGE_PRINT_PREFERENCES);
});
