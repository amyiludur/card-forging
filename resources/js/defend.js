// Defend, the third keyword the playtest table reads off a card's text.
//
// Like Fast Play and Dormant it is the same for every card that has it, so the
// table does it: playing an Action that says {defend:X} adds X to a player's
// Defence, and damage comes off Defence before Health. A bare {defend} is 1.
// On any other card the keyword only prints, and the dial does the rest.
// Defence stops all damage, not only an Attack's, and every player's goes back
// to 0 at the end of the round — all three the designer's calls (2026-11-26).
//
// It is read by its token, so renaming the keyword's token in the library
// leaves the table not seeing it — the card still prints, it just plays like
// any other card.

// The `(?::…)?\}` means {defender} is not a Defend.
const DEFEND = /\{defend(?::(\d+))?\}/;

/** A bare {defend} defends for this much. */
export const DEFEND_DEFAULT = 1;

/** How much a card's Defend adds, or null when it has none. The first one on a card is read. */
export const defendAmount = (text) => {
    const match = DEFEND.exec(String(text ?? ''));

    return match ? Number(match[1] ?? DEFEND_DEFAULT) : null;
};

/**
 * The Defence playing this card adds, or null. Only an Action's: an Item or a
 * Rune that says {defend:X} does it later, in play ("at the start of each
 * round"), so the table leaves that to the dial — the designer's call
 * (2026-11-26). The keyword still prints on any card.
 */
export const defendOnPlay = (card) => (card?.type === 'action' ? defendAmount(card.text) : null);

/**
 * Damage to one seat: off its Defence first, then its health, neither below 0.
 * Changes the seat in place. `taken` is the health actually lost.
 */
export const takeDamage = (seat, amount) => {
    const defence = Math.max(0, Number(seat.defence ?? 0));
    const absorbed = Math.min(defence, amount);
    const taken = Math.min(Math.max(0, Number(seat.current ?? 0)), amount - absorbed);

    seat.defence = defence - absorbed;
    seat.current -= taken;

    return { absorbed, taken };
};

/** The end of the round: every seat's Defence back to 0. */
export const clearDefence = (party) => {
    for (const seat of party) seat.defence = 0;
};
