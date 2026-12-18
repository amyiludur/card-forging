import { drawCards, exhaustOutcome, locate, moveCard, playedZone, purchaseDestination, refillUses, shuffle, toggleExhaust, tuckCard, upgradeCard, upgradeFor } from '../../goldfish';
import { fastPlayOmen } from '../../fastPlay';
import { hasDormant, isDormant } from '../../dormant';
import { defendOnPlay, takeDamage } from '../../defend';

/**
 * Every move a seat can make, as plain functions over the seat they are given.
 * A click, a right-click menu and a drag all end up here, so the three can
 * never disagree about what "play" or "buy" does — and each goes through the
 * table's `act()`, prefixed with the character's name, so undo and the log see
 * every one of them.
 *
 * `seat`, `name` and `handSize` are refs (or computeds): the dock lays out
 * whichever seat is active, and the functions read it at the moment they run.
 */

/** Every free move a card can make, with the words the log and the menu use. */
export const MOVES = [
    ['hand', 'top', 'to hand'],
    ['play', 'top', 'into play'],
    ['discard', 'top', 'to discard'],
    ['deck', 'top', 'on top of deck'],
    ['deck', 'bottom', 'under deck'],
    ['shop', 'top', 'on top of shop deck'],
    ['shop', 'bottom', 'under shop deck'],
    ['removed', 'top', 'out of the game'],
];

export const moveLabel = (to, end = 'top') => MOVES.find(([z, e]) => z === to && e === end)?.[2] ?? to;

// Both decks have a top and a bottom, so a card can move within its own.
export const moveOptions = (zone) => MOVES.filter(([to]) => to !== zone || to === 'deck' || to === 'shop');

export function useSeatActions({ seat, name, handSize, table }) {
    const cards = () => table.cardsById ?? {};
    const cardOf = (instance) => cards()[instance?.id] ?? {};

    const act = (label, fn) => table.act(`${name.value}: ${label}`, fn);

    const canAfford = (cost) => (seat.value?.gold ?? 0) >= Number(cost ?? 0);

    const move = (instance, to, end = 'top') =>
        act(`${cardOf(instance).name} ${moveLabel(to, end)}`, () => moveCard(seat.value, instance.uid, to, end));

    /** How much playing this card defends for, or null — only an Action's {defend:X} (defend.js). */
    const defendOf = (instance) => defendOnPlay(cardOf(instance));

    /**
     * The Defence a played card adds, as the words for the log and the change
     * to make inside the move's act(). The seat is looked up when the move runs,
     * by its place at the table, because undo swaps the session's objects out.
     * No `defendIndex` is the player who played it.
     */
    const defending = (instance, defendIndex = null) => {
        const amount = defendOf(instance) ?? 0;
        if (amount <= 0) return { words: '', apply: () => {} };

        const who = defendIndex === null ? 'themselves' : table.seatAt?.(defendIndex) === seat.value ? 'themselves' : table.nameAt?.(defendIndex);
        const target = () => (defendIndex === null ? seat.value : table.seatAt?.(defendIndex));

        return {
            words: `, defended ${who} for ${amount}`,
            apply: () => {
                const to = target();
                if (to) to.defence = (to.defence ?? 0) + amount;
            },
        };
    };

    /**
     * Pays its gold, adds its omen, and lands where every played card lands. A
     * Defend card also adds its Defence, to `defendIndex`'s seat when given and
     * to this one otherwise — one act(), so one undo takes the lot back. False
     * when it cannot be paid for.
     */
    const play = (instance, defendIndex = null) => {
        const card = cardOf(instance);
        const cost = Number(card.gold_cost ?? 0);
        const omen = Number(card.omen_icons ?? 0);
        if (!canAfford(cost)) return false;
        const defence = defending(instance, defendIndex);

        act(`played ${card.name}${cost ? ` for ${cost} gold` : ''}${omen ? `, +${omen} omen` : ''}${defence.words}`, () => {
            seat.value.gold -= cost;
            if (omen) table.addOmen(omen);
            defence.apply();
            refillUses(moveCard(seat.value, instance.uid, playedZone(card), 'top'), cards());
        });

        return true;
    };

    /**
     * Damage to this player: off their Defence first, then their health, because
     * defence stops all damage (the designer, 2026-11-26).
     */
    const damage = (amount = 1) => {
        const defence = seat.value?.defence ?? 0;
        const absorbed = Math.min(defence, amount);
        const words = !absorbed ? '' : absorbed === amount ? ', absorbed by defence' : `, ${absorbed} absorbed by defence`;

        act(`took ${amount} damage${words}`, () => takeDamage(seat.value, amount));
    };

    /** Defence by hand, for a card the table does not read. Never below 0. */
    const setDefence = (delta) =>
        act(`defence ${delta > 0 ? '+' : ''}${delta}`, () => {
            seat.value.defence = Math.max(0, (seat.value.defence ?? 0) + delta);
        });

    const destination = () => purchaseDestination(table.config?.shopPurchaseDestination);
    const destinationLabel = () => moveLabel(destination().zone, destination().end);

    const buy = (instance) => {
        const card = cardOf(instance);
        const cost = Number(card.shop_cost ?? 0);
        if (!canAfford(cost)) return false;

        const { zone, end } = destination();
        act(`bought ${card.name} for ${cost} gold, ${destinationLabel()}`, () => {
            seat.value.gold -= cost;
            moveCard(seat.value, instance.uid, zone, end);
        });

        return true;
    };

    /** The omen this card's Fast Play costs, or null when it has none. */
    const fastPlayOf = (instance) => fastPlayOmen(cardOf(instance).text);

    /**
     * Buy it and play it at once: pays its shop cost, then X omen in place of
     * its gold cost and its own omen, and lands where every played card lands.
     * False when it has no Fast Play or the shop cost cannot be paid.
     */
    const fastPlay = (instance) => {
        const card = cardOf(instance);
        const omen = fastPlayOf(instance);
        const cost = Number(card.shop_cost ?? 0);
        if (omen === null || !canAfford(cost)) return false;

        const defence = defending(instance);

        act(`bought ${card.name} for ${cost} gold and fast-played it${omen ? `, +${omen} omen` : ''}${defence.words}`, () => {
            seat.value.gold -= cost;
            if (omen) table.addOmen(omen);
            defence.apply();
            refillUses(moveCard(seat.value, instance.uid, playedZone(card), 'top'), cards());
        });

        return true;
    };

    const draw = (count, from = 'top') => {
        const reshuffle = !!table.config?.playerDeckOutReshuffle;
        const omen = Number(table.config?.playerDeckOutOmen ?? 0);
        const who = name.value;

        act(from === 'bottom' ? 'drew from the bottom' : `drew ${count}`, () => {
            drawCards(seat.value, count, {
                reshuffle,
                from,
                onDeckOut: () => {
                    if (omen) table.addOmen(omen);
                    table.note(`${who}'s deck ran out: discard shuffled back in${omen ? `, +${omen} omen` : ''}.`);
                },
            });
        });
    };

    const drawUp = () => draw(Math.max(0, handSize.value - seat.value.zones.hand.length));

    const upgradeOf = (instance) => (seat.value ? upgradeFor(seat.value, instance.uid, cards()) : null);

    const upgrade = (instance) => {
        const to = upgradeOf(instance);
        if (!to) return;
        act(`upgraded ${cardOf(instance).name} to ${cardOf(to).name}`, () => upgradeCard(seat.value, instance.uid, cards()));
    };

    /** Exhaust or ready; a Hireling spends a use, and its last one discards it (goldfish.js). */
    const toggleExhausted = (instance) => {
        const card = cardOf(instance);
        const left = (instance.counter ?? 0) - 1;
        const words = {
            ready: `readied ${card.name}`,
            exhaust: `exhausted ${card.name}`,
            spend: `exhausted ${card.name}, ${left} use${left === 1 ? '' : 's'} left`,
            last: `exhausted ${card.name} for its last use, and discarded it`,
        }[exhaustOutcome(instance, card)];

        act(words, () => toggleExhaust(seat.value, instance.uid, cards()));
    };

    /**
     * A board card dealt to this player — a townsfolk. It lies in its own row,
     * never in the zones, so these are the only moves that reach it. Found by
     * uid each time, because undo swaps the session's objects out.
     */
    const entityCardOf = (instance) => table.boardCardsById?.[instance?.id] ?? {};
    const findEntity = (uid) => seat.value.entities.findIndex((c) => c.uid === uid);

    const toggleEntityExhausted = (instance) =>
        act(`${instance.exhausted ? 'readied' : 'exhausted'} ${entityCardOf(instance).name}`, () => {
            const card = seat.value.entities[findEntity(instance.uid)];
            if (card) card.exhausted = !card.exhausted;
        });

    const entityCounter = (instance, delta) =>
        act(`${entityCardOf(instance).name} counter ${delta > 0 ? '+' : ''}${delta}`, () => {
            const card = seat.value.entities[findEntity(instance.uid)];
            if (card) card.counter = Math.max(0, (card.counter ?? 0) + delta);
        });

    /** Back onto the face-down pile of dealt cards nobody holds. */
    const entityToAside = (instance) =>
        act(`set ${entityCardOf(instance).name} aside`, () => {
            const index = findEntity(instance.uid);
            if (index !== -1) table.setAside(seat.value.entities.splice(index, 1)[0]);
        });

    /** Onto the entity board, as a board card like any other, keeping its counters. */
    const entityToBoard = (instance) =>
        act(`put ${entityCardOf(instance).name} on the entity board`, () => {
            const index = findEntity(instance.uid);
            if (index === -1) return;
            const [card] = seat.value.entities.splice(index, 1);
            table.placeBoard(card.id).counter = card.counter ?? 0;
        });

    /** Whether this card, lying in play, is still Dormant. */
    const dormantOf = (instance) => isDormant(cardOf(instance), instance);

    /** Whether this card can be Dormant at all — its text says {dormant}. */
    const canSleep = (instance) => hasDormant(cardOf(instance).text);

    /**
     * Wake a Dormant card, or send it back to sleep. A free move: Carve's cost is
     * the card's text, so nothing is paid here.
     */
    const toggleDormant = (instance) =>
        act(`${dormantOf(instance) ? 'woke' : 'made dormant'} ${cardOf(instance).name}`, () => {
            const found = locate(seat.value, instance.uid);
            if (!found) return;
            if (found.card.awake) delete found.card.awake;
            else found.card.awake = true;
        });

    const bump = (instance, delta) =>
        act(`${cardOf(instance).name} counter ${delta > 0 ? '+' : ''}${delta}`, () => {
            const found = locate(seat.value, instance.uid);
            if (found) found.card.counter = Math.max(0, (found.card.counter ?? 0) + delta);
        });

    const shuffleDeck = () => act('shuffled the deck', () => (seat.value.zones.deck = shuffle(seat.value.zones.deck)));
    const shuffleShop = () => act('shuffled the shop deck', () => (seat.value.zones.shop = shuffle(seat.value.zones.shop)));
    const readyAll = () =>
        act('readied everything', () => {
            seat.value.zones.play.forEach((c) => (c.exhausted = false));
            seat.value.entities.forEach((c) => (c.exhausted = false));
        });

    /**
     * Put a card under one in play — the Revolver's Bullets. A free move like
     * the others: how many a card may hold is its own text, so nothing is
     * counted against it here.
     */
    const tuck = (instance, host) =>
        act(`tucked ${cardOf(instance).name} under ${cardOf(host).name}`, () => tuckCard(seat.value, instance.uid, host.uid));

    /** Every card in play this one could go under: not itself, not where it already is. */
    const tuckHosts = (instance) =>
        (seat.value?.zones.play ?? []).filter((host) => host.uid !== instance.uid && host.uid !== instance.under);

    const tuckItems = (instance) =>
        tuckHosts(instance).map((host) => ({ label: `Tuck under ${cardOf(host).name}`, action: () => tuck(instance, host) }));

    /** The free moves out of a zone, as menu items: the piles, then under a card in play. */
    const moveItems = (instance, zone) => [
        ...moveOptions(zone).map(([to, end, label]) => ({ label: `Move ${label}`, action: () => move(instance, to, end) })),
        ...tuckItems(instance),
    ];

    return {
        cardOf,
        act,
        canAfford,
        move,
        play,
        buy,
        fastPlayOf,
        fastPlay,
        defendOf,
        damage,
        setDefence,
        destination,
        destinationLabel,
        draw,
        drawUp,
        upgradeOf,
        upgrade,
        toggleExhausted,
        entityCardOf,
        toggleEntityExhausted,
        entityCounter,
        entityToAside,
        entityToBoard,
        dormantOf,
        canSleep,
        toggleDormant,
        bump,
        shuffleDeck,
        shuffleShop,
        readyAll,
        tuck,
        tuckHosts,
        moveItems,
    };
}
