import assert from 'node:assert/strict';
import test from 'node:test';
import { lensLayout } from '../../resources/assets/js/kaldi1626Magnifier.js';

const image = { left: 100, top: 50, width: 400, height: 600 };
const lens = { width: 300, height: 200 };
const viewport = { width: 1000, height: 800 };

test('the point under the mouse is enlarged in the middle of the lens', () => {
    const layout = lensLayout({ x: 300, y: 350, image, lens, viewport, zoom: 2 });

    assert.deepEqual([layout.left, layout.top], [150, 250]);
    assert.deepEqual([layout.backgroundX, layout.backgroundY], [150 - 400, 100 - 600]);
    assert.deepEqual([layout.backgroundWidth, layout.backgroundHeight], [800, 1200]);
});

test('the lens stands above the finger, and below it when there is no room', () => {
    const above = lensLayout({ x: 300, y: 400, image, lens, viewport, aboveFinger: true });
    const below = lensLayout({ x: 300, y: 100, image, lens, viewport, aboveFinger: true });

    assert.ok(above.top + lens.height < 400);
    assert.ok(below.top > 100);
});

test('the lens stays in the window', () => {
    const phone = { width: 360, height: 640 };
    const corner = lensLayout({ x: 355, y: 635, image, lens, viewport: phone });

    assert.ok(corner.left + lens.width <= phone.width);
    assert.ok(corner.top + lens.height <= phone.height);
    assert.ok(lensLayout({ x: 2, y: 300, image, lens, viewport: phone }).left >= 0);
});
