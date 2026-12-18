// The Defend keyword on the playtest table: `npm run test:js`.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { clearDefence, defendAmount, defendOnPlay, takeDamage } from '../../resources/js/defend.js';

test('playing an Action defends for its X', () => {
    assert.equal(defendOnPlay({ type: 'action', text: '{defend:2}' }), 2);
});

test('playing any other card adds no defence, even when it says Defend', () => {
    // A Rune's {defend:1} is something it does later, in play — the dial is for that.
    assert.equal(defendOnPlay({ type: 'item', text: 'While carved, at the start of each round, {defend:1}.' }), null);
    assert.equal(defendOnPlay({ type: 'hireling', text: '{defend:2}' }), null);
    assert.equal(defendOnPlay({ type: 'response', text: '{defend:2}' }), null);
});

test('an Action with no Defend adds none', () => {
    assert.equal(defendOnPlay({ type: 'action', text: 'Deal 2 {damage}' }), null);
    assert.equal(defendOnPlay({}), null);
});

test('a card says how much it defends for', () => {
    assert.equal(defendAmount('{defend:3}'), 3);
    assert.equal(defendAmount('{defend:0}'), 0);
});

test('a bare {defend} defends for 1', () => {
    assert.equal(defendAmount('Gain {defend}.'), 1);
});

test('a card with no Defend has none', () => {
    assert.equal(defendAmount('Deal 2 {damage}'), null);
    assert.equal(defendAmount(null), null);
    assert.equal(defendAmount('{defender}'), null);
});

test('the first Defend on a card is the one read', () => {
    assert.equal(defendAmount('{defend:2} then {defend:5}'), 2);
});

test('damage bigger than the defence goes through to health', () => {
    const seat = { current: 10, defence: 2 };
    assert.deepEqual(takeDamage(seat, 3), { absorbed: 2, taken: 1 });
    assert.deepEqual(seat, { current: 9, defence: 0 });
});

test('damage smaller than the defence leaves health alone', () => {
    const seat = { current: 10, defence: 5 };
    assert.deepEqual(takeDamage(seat, 1), { absorbed: 1, taken: 0 });
    assert.deepEqual(seat, { current: 10, defence: 4 });
});

test('a seat saved before defence existed takes damage straight to health, never below 0', () => {
    const seat = { current: 1 };
    assert.deepEqual(takeDamage(seat, 3), { absorbed: 0, taken: 1 });
    assert.equal(seat.current, 0);
    assert.equal(seat.defence, 0);
});

test('a seat at 0 health takes nothing more', () => {
    const seat = { current: 0, defence: 0 };
    assert.deepEqual(takeDamage(seat, 1), { absorbed: 0, taken: 0 });
    assert.equal(seat.current, 0);
});

test('the end of the round clears every seat', () => {
    const party = [{ defence: 3 }, {}];
    clearDefence(party);
    assert.equal(party[0].defence, 0);
    assert.equal(party[1].defence, 0);
});
