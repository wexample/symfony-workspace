import { test } from 'node:test';
import assert from 'node:assert/strict';
import { zoneSortNearest } from '../../assets/js/Helper/ZoneHelper.ts';

const box = (left: number, top: number, width: number, height: number) => ({
  left, top, right: left + width, bottom: top + height,
});

const nearest = (from: object, zones: Record<string, object | null>) =>
  zoneSortNearest(Object.keys(zones), from as never, (name) => zones[name] as never);

test('the zone beside comes before the one further', () => {
  assert.deepEqual(
    nearest(box(0, 0, 100, 100), { far: box(212, 0, 100, 100), beside: box(106, 0, 100, 100) }),
    ['beside', 'far']
  );
});

test('of two touching it, the one whose centre is nearest', () => {
  assert.deepEqual(
    nearest(box(0, 400, 1000, 200), { wide: box(0, 0, 200, 394), over: box(400, 200, 200, 194) }),
    ['over', 'wide']
  );
});

test('what has no box comes last, as it came', () => {
  assert.deepEqual(
    nearest(box(0, 0, 10, 10), { a: null, b: null, c: box(900, 900, 10, 10) }),
    ['c', 'a', 'b']
  );
});
