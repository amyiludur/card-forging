# Defend Keyword Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A player card whose text says `{defend:X}` adds X defence to a player on the playtest table; damage takes defence first; End of round clears it.

**Architecture:** The Fast Play / Dormant pattern: a small pure module (`resources/js/defend.js`) reads the token and holds the arithmetic, `useSeatActions` makes the moves through `act()`, `SeatDock.vue` shows a Defence dial and the menu items, and `runStep` in `Play.vue` clears the pool at End of round. No server, database or design-file change.

**Tech Stack:** Vue 3 (Composition API), plain ES modules, Node 22's built-in `node --test` for the pure module (the repo has no JS test runner yet; this adds none as a dependency).

**Spec:** `docs/superpowers/specs/2026-11-26-defend-keyword-design.md`

## Global Constraints

- The keyword is read **by its token**: `{defend}` or `{defend:X}`, X a whole number; bare `{defend}` is **1**.
- Defence stops **all** damage (the designer's call, 2026-11-26).
- Defence is cleared to **0** at the **End of round** step, for every seat.
- A click / drag-to-play defends **the seat that played the card**; other seats are on the right-click menu as *Play, defend <name>*.
- Every move goes through `act()` (undo + log). Seats are found by index at the moment the move runs, never held across undo.
- An old saved session has no `defence` on its seats: read it as `seat.defence ?? 0`, never crash.
- No card text, keyword row, rulebook or design file is written by this plan — those are the designer's.
- Do **not** commit: the tree already carries uncommitted `{beatDeck}` work in `Play.vue`, `CLAUDE.md` and others, and committing is the user's call. Leave changes in the working tree.
- Run PHP tests with `--filter` only (the full suite touches real git).

## Review Focus

1. **Damage bigger than the defence** — 2 defence, 3 damage: defence 0, health −1, and the log says 2 were absorbed. (Task 1 test.)
2. **Damage at 0 health or with no `defence` key** (old save) — health stays 0, no NaN on the dial. (Task 1 test.)
3. **A card that says Defend twice, or `{defend:0}`** — the first token wins; 0 adds nothing and logs nothing about defence. (Task 1 test.)
4. **Undo after a defended play** — one undo takes back the gold, the omen, the card's move *and* the defence, because it is one `act()`. (Task 2 browser check.)
5. **Playing a Defend card the seat cannot afford** — nothing happens, no defence added (same `false` return as `play`). (Task 2 browser check.)

---

### Task 1: `defend.js` — read the token, absorb damage, clear the pool

**Files:**
- Create: `resources/js/defend.js`
- Create: `tests/js/defend.test.mjs`
- Modify: `package.json` (scripts: `"test:js": "node --test tests/js/"`)

**Interfaces:**
- Produces:
  - `DEFEND_DEFAULT = 1`
  - `defendAmount(text: string|null): number|null` — X from the first `{defend}` / `{defend:X}`, `DEFEND_DEFAULT` when bare, `null` when absent. Regex `/\{defend(?::(\d+))?\}/`.
  - `takeDamage(seat: {current:number, defence?:number}, amount: number): {absorbed:number, taken:number}` — mutates `seat`: defence first, then `current`, neither below 0; `taken` is health actually lost.
  - `clearDefence(party: Array<{defence?:number}>): void` — every seat's `defence = 0`.

- [ ] **Step 1: Write the failing tests** in `tests/js/defend.test.mjs` (`node:test` + `node:assert/strict`, importing `../../resources/js/defend.js`):
  - `defendAmount('{defend:3}') === 3`, `defendAmount('Gain {defend}.') === 1`, `defendAmount('Deal 2 {damage}') === null`, `defendAmount(null) === null`, `defendAmount('{defend:2} then {defend:5}') === 2`, `defendAmount('{defend:0}') === 0`, `defendAmount('{defender}') === null`.
  - `takeDamage({current: 10, defence: 2}, 3)` → returns `{absorbed: 2, taken: 1}`, seat `{current: 9, defence: 0}`.
  - `takeDamage({current: 10, defence: 5}, 1)` → `{absorbed: 1, taken: 0}`, seat `{current: 10, defence: 4}`.
  - `takeDamage({current: 1}, 3)` (no `defence` key) → `{absorbed: 0, taken: 1}`, seat `current: 0`, `defence: 0`.
  - `takeDamage({current: 0, defence: 0}, 1)` → `{absorbed: 0, taken: 0}`.
  - `clearDefence([{defence: 3}, {}])` → both `defence === 0`.

- [ ] **Step 2: Run to see it fail**

Run: `node --test tests/js/`
Expected: FAIL — cannot find module `resources/js/defend.js`.

- [ ] **Step 3: Implement `resources/js/defend.js`** with the three exports above. Open with a header comment in the style of `fastPlay.js`: the third keyword the table reads by its token; defence stops all damage and clears at End of round (designer's calls, 2026-11-26); renaming the token in the library leaves the table not seeing it.

- [ ] **Step 4: Run to see it pass**

Run: `npm run test:js`
Expected: all tests pass.

---

### Task 2: the table — play to defend, a Defence dial, damage through it, End of round clears it

**Files:**
- Modify: `resources/js/Components/Play/useSeatActions.js` (`play`, `fastPlay`, new `defendOf`, `damage`, `setDefence`; return them)
- Modify: `resources/js/Pages/Scenarios/Play.vue` (`dealt()` seat gets `defence: 0`; `table` gets `seatAt` / `nameAt`; `runStep` End of round calls `clearDefence(session.party)`)
- Modify: `resources/js/Components/Play/SeatDock.vue` (dial, Damage button, hand-menu items, tab strip)
- Modify: `build/icons.mjs` (`defence: 'faShield'`), then regenerate `app/Support/Icons.php`

**Interfaces:**
- Consumes: `defendAmount`, `takeDamage`, `clearDefence` from Task 1.
- Produces (on the object `useSeatActions` returns):
  - `defendOf(instance): number|null` — `defendAmount(cardOf(instance).text)`.
  - `play(instance, defendIndex?: number): boolean` — unchanged behaviour, plus: when `defendOf(instance)` is a positive X, inside the same `act()` add X to `table.seatAt(defendIndex)` if given, else to `seat.value`; log suffix `, defended <name> for X` (`table.nameAt(defendIndex)`, or `themselves` for the playing seat).
  - `fastPlay(instance)` — adds the same defence to the playing seat inside its `act()`.
  - `damage(amount = 1)` — `act()` around `takeDamage(seat.value, amount)`; log `took 1 damage` / `took 1 damage, absorbed by defence` / `took 2 damage, 1 absorbed by defence`.
  - `setDefence(delta: number)` — `act('defence ±n')`, clamped at 0, no upper bound.
- `table` (Play.vue) gains `seatAt: (index) => session.party[index] ?? null` and `nameAt: (index) => …` using the same name function Play.vue already passes to SeatDock as `nameOf`.

- [ ] **Step 1: Add the icon and regenerate**

Add `defence: 'faShield'` to `MAP` in `build/icons.mjs` beside `health`, with a one-line comment (the Defence dial on the table; a keyword may also pick it). Run `npm run icons`.
Expected: `app/Support/Icons.php` has a `defence` entry; `php artisan test --filter=IconTest` passes.

- [ ] **Step 2: Seat state and End of round in `Play.vue`**

`dealt()` adds `defence: 0` beside `pouch: 0`. Import `clearDefence` from `../../defend` and call it in the `step.key === 'end'` branch beside `seat.townUsed = []`, with a comment: defence lasts the round it was gained in (designer, 2026-11-26). Add `seatAt` and `nameAt` to `table`.

- [ ] **Step 3: The moves in `useSeatActions.js`**

As in the Interfaces block. `play` must still return `false` with no `act()` when the card cannot be paid for. Defence is added inside the existing `act()` closure, the target found by index at run time, so one undo takes back the whole play.

- [ ] **Step 4: The dock in `SeatDock.vue`**

- Health's − button calls `a.damage(1)` instead of `adjust('current', -1, …)`; + is unchanged.
- A **Defence** dial right after Health: `<Icon name="defence" /> Defence`, −/+ calling `a.setDefence(∓1)`, value `seat.defence ?? 0`, − disabled at 0, title "Takes damage before health. Back to 0 at the end of the round."
- `handMenu`: when `a.defendOf(instance) > 0`, after the Play item, one item per **other** seat in `party`: label `Play, defend ${nameOf(member)}`, same `disabled` and hint as Play, action `a.play(instance, index)`. The Play item's hint gains `, defend X` for such a card.
- Tab strip (`v-for="(member, index) in party"`): beside the health figure, `<Icon name="defence" /> {{ member.defence }}` only when `member.defence > 0`, so a covered first player shows it from any seat.

- [ ] **Step 5: Build and check in the browser**

Run: `npm run build` (expected: no errors). No card carries `{defend}` yet (`grep -r "{defend" design/` to confirm), and card text is the designer's — so **ask the user** which card to put `{defend:2}` on for the check (or whether they will), rather than editing one. With `composer dev` running, open a scenario's `/play`, seat two saved decks, and check and report each:
- Click the Defend card: gold and omen paid, own Defence +2, log says `defended themselves for 2`.
- Right-click → *Play, defend <other>*: the other seat's Defence +2, its tab shows the shield.
- Health − with 2 defence: Defence 1, health unchanged, log says absorbed.
- One undo after a defended play restores gold, omen, the card's place and the defence together.
- A Defend card the seat cannot afford: nothing moves, no defence.
- Run the round to End of round: every Defence is 0.
- Delete `defence` from a seat in the saved session in localStorage and reload: the dial reads 0 and Health − still works.

---

### Task 3: write it down

**Files:**
- Modify: `CLAUDE.md` — "Things that will bite", after the Dormant bullet; and `resources/js/defend.js` in the "Where things live" table.

- [ ] **Step 1: Add the CLAUDE.md bullet**

**"Defend is the third keyword the table reads, by its token."** `resources/js/defend.js` finds `{defend}` / `{defend:X}` (bare is 1); playing such a card adds X to a player's Defence — click/drag defends the player who played it, the right-click menu has *Play, defend <name>* for the others, Fast Play defends the buyer. Health's − takes from Defence first, because defence stops **all** damage, and End of round clears every Defence to 0 — the designer's calls (2026-11-26). `seat.defence` is new session state, read as `?? 0` for old saves. The keyword row, the rulebook text, and whether the old "Prevent N damage" cards become Defend cards are the designer's; renaming the token leaves the table not seeing it. Link the spec. Note `npm run test:js` runs `tests/js/` with `node --test`.

- [ ] **Step 2: Final verification**

Run: `npm run test:js`, `php artisan test --filter=IconTest`, `php artisan test --filter=PlaytestTableTest`
Expected: all pass. Report the output.
