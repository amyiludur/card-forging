/**
 * The reveal step, as `rules/01-core-rules.md` and `rules/02-turn-structure.md`
 * write it:
 *
 *   1. Reveal cards from the top of the entity deck until their total omen cost
 *      meets or exceeds the omen pool.
 *   2. Empty the omen pool.
 *
 * Two things ride along with that:
 *
 * - **X-cost cards.** The card's cost is whatever omen is still unmatched, so it
 *   always ends the reveal and never overshoots.
 * - **Dread.** Fewer than X cards revealed triggers the scenario's Dread effect,
 *   where X is the Dread dial.
 *
 * What this does **not** do is apply any of it. The effect a Dread check triggers
 * is the designer's placeholder sentence, and what an empty deck does is open
 * question 10, so both are reported and left alone — the same way the deck maths
 * report a deck of 21 rather than trimming it.
 *
 * Open question 12 is why `dreadTriggered` is false when an X-cost card ended the
 * reveal: the decisions file records that as what happens *currently*, not as
 * something settled.
 */

/** An X card's cap, from `omen_x_max`, or null for none. */
export const xMaxOf = (card) => {
    const max = Number(card?.omen_x_max);
    return card?.omen_is_x && Number.isInteger(max) && max > 0 ? max : null;
};

/**
 * What an X card's X comes to, and the words for it. The card still drains
 * every omen left — that is the reveal rule and the cap does not touch it — so
 * when the pool held more than the cap, both numbers are said: what it drained,
 * and the X its effect counts, which is the one the player acts on.
 */
export function describeX(drained, max = null) {
    if (drained === null || drained === undefined) return null;
    if (!max) return { value: drained, capped: false, text: `X = ${drained}` };

    const capped = drained > max;

    return {
        value: Math.min(drained, max),
        capped,
        text: capped ? `X = ${max} (max ${max}; drained ${drained})` : `X = ${drained} (max ${max})`,
    };
}

/**
 * What a Shrouded card counts towards the reveal, whatever it prints. The
 * keyword says so (2026-11-26): it comes out face down, and a printed cost
 * counting towards the pool would tell the table what the card is.
 */
export const SHROUDED_COST = 1;

/** And what a Shrouded X card counts, which is also its X (the designer's call, 2026-11-26). */
export const SHROUDED_X_COST = 2;

/**
 * @param  {Array<{omen_cost: ?number, omen_is_x: boolean, omen_x_max: ?number}>} cards  the draw pile, top first
 * @param  {{pool: number, dreadX: number, shroudFirst?: boolean}} options
 */
export function resolveReveal(cards, { pool, dreadX, shroudFirst = false }) {
    const taken = [];
    let total = 0;
    let endedOnX = false;

    for (const card of cards) {
        // A pool of 0 takes no cards at all, which is exactly what the Dread
        // check below is for.
        if (total >= pool) break;

        // The first card of a shrouded reveal counts as 1, or 2 if it is an X
        // card — and that 2 is its X. Nobody can see what it is, so it never
        // ends the reveal the way a face-up X card does.
        if (shroudFirst && taken.length === 0) {
            const cost = card.omen_is_x ? SHROUDED_X_COST : SHROUDED_COST;
            taken.push({ card, cost, isX: card.omen_is_x, max: xMaxOf(card), shrouded: true });
            total += cost;
            continue;
        }

        if (card.omen_is_x) {
            const cost = Math.max(0, pool - total);
            taken.push({ card, cost, isX: true, max: xMaxOf(card) });
            total += cost;
            endedOnX = true;
            break;
        }

        const cost = Math.max(0, Number(card.omen_cost ?? 0));
        taken.push({ card, cost, isX: false });
        total += cost;
    }

    const ranOut = total < pool;

    return {
        taken,
        total,
        pool,
        endedOnX,
        // The pile emptied before the pool was matched. What happens next is the
        // table's call, not this function's.
        ranOut,
        unmatched: ranOut ? pool - total : 0,
        dreadTriggered: !endedOnX && taken.length < dreadX,
    };
}
