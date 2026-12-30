import assert from 'node:assert/strict';
import test from 'node:test';
import { arrange, choose } from '../../resources/assets/js/marginNotes.js';

const note = (level, priority = 1, height = 150) => ({ level, priority, height });

test('a note alone stands level with its phrase', () => {
    const only = note(400);

    assert.equal(arrange([only]).get(only), 400);
});

test('notes of close phrases do not overlap', () => {
    const first = note(400);
    const second = note(420);
    const tops = arrange([second, first]);

    assert.ok(tops.get(first) + first.height < tops.get(second));
});

test('notes that would stand too far from their phrases do not fit', () => {
    assert.equal(arrange([note(400), note(400), note(400)]), null);
});

test('the most important notes are chosen, whatever their order', () => {
    const least = note(400, 3);
    const most = note(410, 1);
    const middle = note(420, 2);
    const tops = choose([least, most, middle]);

    assert.deepEqual([tops.has(most), tops.has(middle), tops.has(least)], [true, true, false]);
});

test('without notes nothing is placed', () => {
    assert.equal(choose([]).size, 0);
});
