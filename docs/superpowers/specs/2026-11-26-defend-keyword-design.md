# Defend — a defence pool on the playtest table

*Short design, approved 2026-11-26.*

## Why

Playtesting found defending against damage clunky: today it is a Response held back
and played while an Attack resolves ("Prevent up to 3 damage from an Attack"). The
designer wants a Slay the Spire-style pool instead: Action cards add defence to a
player during the player phase, defence soaks damage when the storyline resolves,
and whatever is left goes at End of round.

## The designer's decisions

- Defence is a **keyword**, `{defend:X}`, on **Action** cards — not a new card type.
- Defence is **added to a player**, so it can cover the first player.
- It is cleared at **End of round** (the game's "turn").
- It stops **all** damage, not only Attack damage.
- A click defends the player who played the card (accepted with the design).

## Approaches

1. **Keyword read by its token on the table** (picked) — the Fast Play / Dormant
   pattern: `defend.js` finds `{defend}` / `{defend:X}`; no release needed for the
   keyword itself, which is a row in the library.
2. A fifth player card type, `defence` — five edits, and wrong for the game: in
   Slay the Spire Block is an effect, not a type. The designer chose the keyword.
3. A free counter the player keeps by hand (the existing named counters) — no
   automation, which is the clunkiness being fixed.

## What gets built

- `resources/js/defend.js`: `defendAmount(text)` → X, 1 for a bare `{defend}`,
  null when the card has none.
- Seat state: `defence` (0 at deal; an old save without it reads as 0).
- `useSeatActions`: `play(instance, defendSeat?)` adds X defence to the playing
  seat, or to the seat given; `fastPlay` defends the playing seat too. The log
  line names who was defended.
- `SeatDock.vue`: a **Defence** dial (shield icon) beside Health, with its own
  −/+; Health's − takes from Defence first and logs "absorbed by defence". A hand
  card with Defend gets *Play, defend <name>* on its right-click menu for each
  other seat.
- End of round (`runStep` in `Play.vue`): every seat's `defence` back to 0.
- `build/icons.mjs`: a `shield` icon, then `npm run icons`.
- CLAUDE.md: a "Defend is the third keyword the table reads" note.

## Not the tool's

- The keyword row (name, description, reminder) — the designer's words; added
  as a placeholder only with the designer's wording.
- The rulebook text for defence — suggested, the designer edits.
- The existing "Prevent N damage" cards stay as written.
- Print sheets, pocket page and card editors are unchanged.
