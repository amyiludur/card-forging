// A Hireling's uses on the playtest table: `npm run test:js`.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { exhaustOutcome, refillUses, toggleExhaust } from '../../resources/js/goldfish.js';

const cardsById = {
    1: { id: 1, name: 'Veteran', type: 'hireling', uses: 3 },
    2: { id: 2, name: 'Hunting Knife', type: 'item', uses: null },
    3: { id: 3, name: 'Unwritten Hireling', type: 'hireling', uses: null },
};

const seatWith = (...inPlay) => ({
    zones: { hand: [], play: inPlay, deck: [], discard: [], shop: [], aside: [], removed: [], tucked: [] },
});

test('exhausting a Hireling spends one use', () => {
    const seat = seatWith({ uid: 1, id: 1, exhausted: false, counter: 3 });

    assert.equal(toggleExhaust(seat, 1, cardsById), 'spend');
    assert.equal(seat.zones.play[0].counter, 2);
    assert.equal(seat.zones.play[0].exhausted, true);
});

test('readying gives no use back', () => {
    const seat = seatWith({ uid: 1, id: 1, exhausted: true, counter: 2 });

    assert.equal(toggleExhaust(seat, 1, cardsById), 'ready');
    assert.equal(seat.zones.play[0].counter, 2);
    assert.equal(seat.zones.play[0].exhausted, false);
});

test('the last use discards it, upright and with its full uses for next time', () => {
    const seat = seatWith({ uid: 1, id: 1, exhausted: false, counter: 1 });

    assert.equal(toggleExhaust(seat, 1, cardsById), 'last');
    assert.equal(seat.zones.play.length, 0);
    assert.deepEqual(seat.zones.discard[0], { uid: 1, id: 1, exhausted: false, counter: 3 });
});

test('a card that is not a Hireling only exhausts, whatever its counter says', () => {
    const seat = seatWith({ uid: 2, id: 2, exhausted: false, counter: 1 });

    assert.equal(toggleExhaust(seat, 2, cardsById), 'exhaust');
    assert.equal(seat.zones.play[0].counter, 1);
    assert.equal(seat.zones.play.length, 1);
});

test('a Hireling with no uses printed, or a counter at 0 by hand, only exhausts', () => {
    assert.equal(exhaustOutcome({ exhausted: false, counter: 0 }, cardsById[3]), 'exhaust');
    assert.equal(exhaustOutcome({ exhausted: false, counter: 0 }, cardsById[1]), 'exhaust');
});

test('a Hireling coming into play is given its full uses; anything else keeps its counter', () => {
    assert.equal(refillUses({ id: 1, counter: 0 }, cardsById).counter, 3);
    assert.equal(refillUses({ id: 2, counter: 4 }, cardsById).counter, 4);
    assert.equal(refillUses({ id: 3, counter: 2 }, cardsById).counter, 2);
    assert.equal(refillUses(null, cardsById), null);
});
