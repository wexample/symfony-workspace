export type ZoneBox = Pick<DOMRect, 'left' | 'top' | 'right' | 'bottom'>;

// Under that, a gap is a seam: the zones touch.
const SEAM = 24;

/** The room between two zones as the reader sees them: none for two side by side. */
function zoneGap(one: ZoneBox, other: ZoneBox): number {
  return Math.hypot(
    Math.max(0, one.left - other.right, other.left - one.right),
    Math.max(0, one.top - other.bottom, other.top - one.bottom)
  );
}

function zoneCentersDistance(one: ZoneBox, other: ZoneBox): number {
  return Math.hypot(
    (one.left + one.right - other.left - other.right) / 2,
    (one.top + one.bottom - other.top - other.bottom) / 2
  );
}

/**
 * Sorts by what is nearest to a zone: the least room between, then, touching
 * it alike, the nearest centre. What has no box comes last, in its order.
 */
export function zoneSortNearest<Item>(items: Item[], from: ZoneBox, boxOf: (item: Item) => ZoneBox | null): Item[] {
  const placed = items.map((item) => {
    const box = boxOf(item);

    return { item, gap: box ? Math.floor(zoneGap(from, box) / SEAM) : Infinity, distance: box ? zoneCentersDistance(from, box) : Infinity };
  });

  // Compared, never subtracted: two without a box are at the same infinity.
  const order = (one: number, other: number): number => (one === other ? 0 : one < other ? -1 : 1);

  return placed
    .sort((one, other) => order(one.gap, other.gap) || order(one.distance, other.distance))
    .map(({ item }) => item);
}
