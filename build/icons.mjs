// Generates app/Support/Icons.php from the installed Font Awesome package, so
// the paths in PHP are real Font Awesome data rather than hand-copied, and
// re-running this after an upgrade picks the new ones up. `npm run icons`.
//
// The print sheet is rendered from file:// by headless Chromium, so icons have
// to be inline SVG: a webfont or a stylesheet link would not load there.
import { writeFileSync } from 'node:fs';
import * as solid from '@fortawesome/free-solid-svg-icons';

// name used in the app => Font Awesome solid icon
const MAP = {
    // The game's own symbols, written as {omen} and friends in card text.
    omen: 'faEye',
    gold: 'faCoins',
    damage: 'faBurst',
    dread: 'faSkull',
    health: 'faHeart',
    // The Defence dial on the playtest table, which {defend:X} cards fill and
    // damage empties before health. A keyword may pick it as its icon too.
    defence: 'faShield',
    // v3.2: the sixth symbol, and the only one that stands for a count rather
    // than a thing. It is what an equation's perPlayer draws as, so a card can
    // say "1 + 1 per player" without the words. Entity Summons are faUsers, a
    // crowd on the entity's side; this is the people round the table.
    perPlayer: 'faUserGroup',

    // The arrow on every entity card's right edge, pointing at the next card.
    // The long one, so it reads as an arrow rather than a play button.
    arrow: 'faArrowRightLong',

    // Entity card types.
    attack: 'faHandFist',
    hazard: 'faTriangleExclamation',
    summon: 'faUsers',
    curse: 'faHandSparkles',
    story: 'faScroll',

    // Player card types.
    action: 'faBolt',
    item: 'faBox',
    response: 'faShieldHalved',
    // v3.1: a Hireling stays in play. Entity Summons are faUsers, a crowd, so
    // the hired hand is one person.
    hireling: 'faUserTie',

    // The two numbers only a Hireling carries: how long its term runs, and
    // the damage throwing it under the bus prevents.
    uses: 'faHourglassHalf',
    sacrifice: 'faShieldHeart',

    // Where a player card starts, and what an upgrade is.
    'zone-deck': 'faLayerGroup',
    'zone-shop': 'faCartShopping',
    'zone-play': 'faStar',
    'zone-upgrade': 'faHammer',
    // The other end of that pair: a card with an upgrade waiting at the
    // Smithy carries this in its head, so it is obvious at a glance. The
    // designer asked for an anvil, which is Font Awesome Pro only; the Free
    // hammer stands in until there is one, and swapping it is this line.
    upgradable: 'faHammer',

    // Navigation and actions.
    overview: 'faHouse',
    cards: 'faClone',
    scenario: 'faGhost',
    module: 'faPuzzlePiece',
    character: 'faUser',
    // A domain is the shared half of a deck; the neutral one has no colour.
    domain: 'faPalette',
    neutral: 'faCircleHalfStroke',
    rulebook: 'faBook',
    config: 'faSliders',
    print: 'faPrint',
    edit: 'faPen',
    duplicate: 'faCopy',
    'delete': 'faTrash',
    add: 'faPlus',
    warning: 'faTriangleExclamation',
    hand: 'faHand',
    beat: 'faBookOpen',
    board: 'faChessRook',
    town: 'faShop',
    // The setup card: the checklist that lays the other four piles out.
    setup: 'faListCheck',
    // The solo playtest table: draw and reveal the entity deck.
    play: 'faPlay',
    shuffle: 'faShuffle',

    // The design folder page: the two commands and the commit that follows.
    folder: 'faFolderOpen',
    'design-import': 'faFileImport',
    'design-export': 'faFileExport',
    commit: 'faCodeCommit',
    push: 'faCloudArrowUp',

    // The pocket page: the rules and every card, read on a phone.
    pocket: 'faMobileScreen',

    // The sidebar: finding one of many characters, and folding a list away.
    // chevron-up is not used by the sidebar; it is here for the keyword icon list.
    search: 'faMagnifyingGlass',
    'chevron-up': 'faChevronUp',
    'chevron-down': 'faChevronDown',
    'chevron-right': 'faChevronRight',

    // For the icon library: a keyword or a card type can pick it.
    fire: 'faFire',
    'arrow-rotate-left': 'faArrowRotateLeft',
    // The plain one; the Hireling's term above is the half-run hourglass.
    hourglass: 'faHourglass',
    xmark: 'faXmark',
};

const missing = Object.entries(MAP).filter(([, fa]) => !solid[fa]);
if (missing.length) {
    console.error('Not in Font Awesome free solid:', missing.map(([, fa]) => fa).join(', '));
    process.exit(1);
}

const rows = Object.entries(MAP).map(([name, fa]) => {
    const [width, height, , , path] = solid[fa].icon;
    // A couple of icons ship their path as an array of two sub-paths.
    const d = Array.isArray(path) ? path.join(' ') : path;

    return `        '${name}' => ['fa' => '${solid[fa].iconName}', 'w' => ${width}, 'h' => ${height}, 'd' => '${d}'],`;
});

const version = JSON.parse(
    (await import('node:fs')).readFileSync(
        new URL('../node_modules/@fortawesome/free-solid-svg-icons/package.json', import.meta.url),
        'utf8'
    )
).version;

writeFileSync(
    new URL('../app/Support/Icons.php', import.meta.url),
    `<?php

namespace App\\Support;

/**
 * The app's icons, as inline SVG.
 *
 * GENERATED by build/icons.mjs from Font Awesome Free ${version}. Edit the map
 * in that script and run \`npm run icons\`, don't edit this file.
 *
 * Inline SVG rather than a webfont because the print sheet is rendered from
 * file:// by headless Chromium, where a font or stylesheet link would not load.
 * The same markup goes to the browser through Inertia's shared props, so the
 * editor and the printed card show the same icon by construction.
 *
 * Font Awesome Free icons are CC BY 4.0: https://fontawesome.com/license/free
 */
class Icons
{
    /** name => Font Awesome icon name, viewBox size and path data. */
    public const PATHS = [
${rows.join('\n')}
    ];

    /** True when an icon of this name exists. */
    public static function has(string $name): bool
    {
        return isset(self::PATHS[$name]);
    }

    /**
     * One icon as an inline <svg>. It inherits the surrounding colour and sizes
     * itself off the surrounding font, so it sits in text like a character.
     */
    public static function svg(string $name, string $class = 'icon'): string
    {
        $icon = self::PATHS[$name] ?? null;

        if ($icon === null) {
            return '';
        }

        return sprintf(
            '<svg class="%s" viewBox="0 0 %d %d" xmlns="http://www.w3.org/2000/svg" fill="currentColor" aria-hidden="true" focusable="false"><path d="%s"/></svg>',
            e($class),
            $icon['w'],
            $icon['h'],
            $icon['d'],
        );
    }

    /** Everything the browser needs to draw the same icons. */
    public static function forBrowser(): array
    {
        return self::PATHS;
    }
}
`
);

console.log(`app/Support/Icons.php — ${rows.length} icons from Font Awesome Free ${version}`);
