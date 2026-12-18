<?php

namespace App\Support;

use App\Models\BoardCard;
use App\Models\Character;
use App\Models\EntityCard;
use App\Models\PlayerCard;
use App\Models\Scenario;
use App\Models\StoryBeat;
use App\Models\TaleCard;
use App\Models\TownAction;

/**
 * One shape for a card, used by the editor, the browser preview and the print
 * sheet, so what the designer sees on screen is what comes out of the printer.
 *
 * {dreadRule}, {dreadAmount} and {omenAmount} are resolved per card, off the
 * card's own scenario, so a list that mixes scenarios gives each card the right
 * rule and the right numbers, and a module card — which has no scenario — gets
 * none of them.
 * {this} is resolved the same way, off the card's own name.
 */
class CardPresenter
{
    /** Printed names for the player card types. */
    public const PLAYER_TYPES = [
        'action' => 'Action',
        'item' => 'Item',
        'response' => 'Response',
        'hireling' => 'Hireling',
    ];

    /** A card that does not start in the deck says where it does start. */
    public const START_ZONE_LABELS = [
        'shop' => 'starts in shop',
        'play' => 'starts in play',
        'upgrade' => 'upgrade',
    ];

    public function __construct(private Markup $markup, private bool $autoIcons = false)
    {
    }

    public static function make(bool $autoIcons = false): self
    {
        return new self(Markup::make(), $autoIcons);
    }

    /**
     * The markup as one scenario's cards read it: its Dread rule behind
     * {dreadRule}, and the Dread its dial starts on behind {dreadAmount}.
     *
     * The one place the pair is resolved, so a card can never be given the
     * rule and not the number. A module card has no scenario and passes null,
     * which is what makes both tokens report rather than guess.
     */
    private function dreadOf(?Scenario $scenario): Markup
    {
        return $this->markup->withDread(
            $scenario?->dread_effect,
            // As card text, not as a figure: a printed card cannot know how
            // many people are at the table, so an equation prints as one.
            $scenario?->startingDread()->markup(),
            // The starting omen travels with the pair: the same scenario's
            // number, and a module card has it no more than it has the others.
            $this->omenOf($scenario)?->markup(),
        );
    }

    /**
     * The markup as one scenario's text reads it, for text that is not a card
     * but still belongs to a scenario — a Tale's step. The same pair a card
     * gets, so a step's {dreadRule} can never disagree with the cards'.
     */
    public function scenarioMarkup(?Scenario $scenario): Markup
    {
        return $this->dreadOf($scenario);
    }

    /** The same three tokens, as the browser's markup needs them. */
    public function scenarioTokens(?Scenario $scenario): array
    {
        return $this->dreadProps($scenario);
    }

    /** The same three, as they travel to the browser's preview beside the card. */
    private function dreadProps(?Scenario $scenario): array
    {
        return [
            'dread_rule' => $scenario?->dread_effect,
            'dread_amount' => $scenario?->startingDread()->markup(),
            'omen_amount' => $this->omenOf($scenario)?->markup(),
        ];
    }

    /** The shared `startingOmen`, read once per presenter rather than once per card. */
    private ?PlayerScaled $sharedOmen = null;

    /** A scenario's starting omen — its own, or the shared one — and null for no scenario. */
    private function omenOf(?Scenario $scenario): ?PlayerScaled
    {
        if ($scenario === null) {
            return null;
        }

        return $scenario->startingOmen($this->sharedOmen ??= Scenario::sharedStartingOmen());
    }

    public function entityCard(EntityCard $card): array
    {
        $markup = $this->dreadOf($card->scenario)->withName($card->name);
        // Keywords already reminded on this card: a split card reminds each
        // one once, at the half that uses it first.
        $seen = [];

        return [
            'id' => $card->id,
            'name' => $card->name,
            'flavour' => $card->flavour,
            // The picture, its window and how it fills it, defaults resolved.
            ...CardArt::present($card, true),
            'qty' => $card->qty,
            'layout' => $card->layout,
            'omen_cost' => $card->omen_cost,
            'omen_is_x' => $card->omen_is_x,
            'omen_x_max' => $card->xMax(),
            'omen_label' => $card->omen_label,
            'traits' => $card->traits ?? [],
            // v2: the arrow sits on the right edge and points at the top or
            // bottom half of the card to its right, not at this card's halves.
            'arrow' => $card->pointsAt(),
            // When the copies do not all point the same way: how many point
            // at the bottom, the count each way, and the arrow of each printed
            // copy in order — which is what the print sheet and the table use.
            'bottom_copies' => $card->bottom_copies,
            'arrow_counts' => $card->arrowCounts(),
            'copy_arrows' => $card->copyArrows(),
            'arrow_split_problem' => $card->arrowSplitProblem(),
            'notes' => $card->notes,
            'module_id' => $card->module_id,
            'set_icon' => $card->module?->set_icon,
            'origin' => $card->origin(),
            'is_placeholder' => $card->is_placeholder,
            // The scenario's Dread rule and starting Dread, so the browser's
            // preview writes {dreadRule} and {dreadAmount} out the same way the
            // print sheet already has.
            ...$this->dreadProps($card->scenario),
            'added_by_beat_id' => $card->added_by_beat_id,
            'added_by_beat' => $card->addedByBeat ? [
                'id' => $card->addedByBeat->id,
                'order' => $card->addedByBeat->order,
                'name' => $card->addedByBeat->name,
            ] : null,
            'faces' => $card->faces->map(function ($face) use ($markup, &$seen) {
                return [
                'id' => $face->id,
                'half' => $face->half,
                'card_type_id' => $face->card_type_id,
                'type' => $face->cardType?->slug,
                'type_name' => $face->cardType?->name,
                // A type the designer added has no icon of its own name, so
                // the icon travels rather than being guessed from the slug.
                'type_icon' => $face->cardType?->icon_name,
                // As picked. What the head band and the type line make of it
                // is App\Support\Colour's, in both halves of the card design.
                'type_colour' => $face->cardType?->hex,
                'text' => $face->text,
                'html' => $markup->toHtml((string) $face->text, $this->autoIcons),
                // What the print sheet fits in after the text where there is
                // room: Markup::reminders().
                'reminders' => $markup->reminders((string) $face->text, $seen),
                ];
            })->values()->all(),
        ];
    }

    public function boardCard(BoardCard $card): array
    {
        $markup = $this->dreadOf($card->scenario)->withName($card->name);

        return [
            'id' => $card->id,
            'name' => $card->name,
            'flavour' => $card->flavour,
            // The picture, its window and how it fills it, defaults resolved.
            ...CardArt::present($card, false),
            // How many go out at setup (0 is none), and how many to print:
            // its own number, or null for "what setup puts out".
            'qty' => $card->qty,
            'print_qty' => $card->print_qty,
            'print_copies' => $card->printCopies(),
            'health' => $card->health,
            // Free text, so "12 per player" still prints as typed; an equation
            // naming the player count draws the icon like every scaled number.
            // Mirrors renderScaled() on the board face of CardPreview.vue.
            'health_scaled' => PlayerScaled::mentionsPerPlayer((string) $card->health),
            'health_html' => $this->markup->toHtml(PlayerScaled::make(null, $card->health)->markup()),
            'traits' => $card->traits ?? [],
            'text' => $card->text,
            'html' => $markup->toHtml((string) $card->text, $this->autoIcons),
            'reminders' => $markup->reminders((string) $card->text),
            ...$this->dreadProps($card->scenario),
            // On the board at setup, or dealt one to each player: BoardCard::STARTS.
            'start' => $card->start,
            // Which deal it is in — Townsfolk — when it is dealt; null otherwise.
            'deal_group' => $card->deal_group,
            'added_by_beat_id' => $card->added_by_beat_id,
            'added_by_beat' => $card->addedByBeat ? [
                'order' => $card->addedByBeat->order,
                'name' => $card->addedByBeat->name,
            ] : null,
            'is_placeholder' => $card->is_placeholder,
            'module_id' => $card->module_id,
            'set_icon' => $card->module?->set_icon,
            'origin' => $card->origin(),
        ];
    }

    public function playerCard(PlayerCard $card): array
    {
        return [
            'id' => $card->id,
            'slug' => $card->slug,
            'name' => $card->name,
            'flavour' => $card->flavour,
            // The picture, its window and how it fills it, defaults resolved.
            ...CardArt::present($card, false),
            'qty' => $card->qty,
            'role' => $card->role,
            'origin' => $card->origin,
            // Which pool the card came out of, so a printed card says where it
            // belongs. Null for a character's own cards.
            'domain' => $card->domain?->name,
            'domain_slug' => $card->domain?->slug,
            // A Tale's reward has no domain; it wears the Tale's set icon so
            // the box can be sorted after play.
            'set_icon' => $card->domain?->set_icon ?? $card->tale?->set_icon,
            'tale' => $card->tale?->name,
            'tale_slug' => $card->tale?->slug,
            'tale_id' => $card->tale_id,
            'type' => $card->type,
            // The character's own two colours, so every card a hero brings
            // reads as theirs. A domain card has no character, so it takes
            // its domain's colours instead, falling back to the dark blue
            // head every player card printed before either could be picked.
            'colour' => $card->character?->colour ?? $card->domain?->colour,
            'colour_secondary' => $card->character?->colour_secondary ?? $card->domain?->colour_secondary,
            'gold_cost' => $card->gold_cost,
            'omen_icons' => $card->omen_icons,
            // A Hireling's two numbers, and nothing else's: the card face and
            // the editor both draw them only when this is true.
            'is_hireling' => $card->isHireling(),
            'uses' => $card->uses,
            'sacrifice_value' => $card->sacrifice_value,
            'shop_cost' => $card->shop_cost,
            'start_zone' => $card->start_zone,
            'traits' => $card->traits ?? [],
            'keywords' => $card->keywords ?? [],
            'text' => $card->text,
            'html' => $this->markup->withName($card->name)->toHtml((string) $card->text, $this->autoIcons),
            'reminders' => $this->markup->withName($card->name)->reminders((string) $card->text),
            'upgrades_to' => $card->upgrades_to,
            'upgrade_of' => $card->upgrade_of,
            // The names behind the two slugs, so the card and the editor can
            // say what a pair is without a second lookup in the template.
            'upgrades_to_name' => $card->upgrade()?->name,
            'replaces_name' => $card->replaces()?->name,
            'character_id' => $card->character_id,
            'character' => $card->character?->name,
            'domain_id' => $card->domain_id,
            'is_placeholder' => $card->is_placeholder,
        ];
    }

    /**
     * One number that may count the players, as the three things every card
     * face needs from it: the plain number it falls back to, the equation the
     * designer wrote, and that equation rendered with the {perPlayer} icon.
     *
     * The card prints the equation rather than a number because a printed card
     * cannot know how many people are at the table. Only the playtest table,
     * which knows who is playing, works one out.
     *
     * @return array<string, mixed>
     */
    private function scaled(string $key, PlayerScaled $value): array
    {
        return [
            $key => $value->number,
            $key.'_equation' => $value->equation,
            $key.'_html' => $this->markup->toHtml($value->markup()),
        ];
    }

    /** The character card itself: health, hand size and its abilities. */
    public function character(Character $character): array
    {
        $markup = $this->markup->withName($character->name);
        // One reminder per keyword across the whole card, at the ability that
        // uses it first.
        $seen = [];
        $reminders = $markup->reminders((string) $character->ability_text, $seen);
        $extra = [];

        foreach ($character->extraAbilities() as $ability) {
            $extra[] = [
                ...$ability,
                'html' => $markup->toHtml((string) $ability['text'], $this->autoIcons),
                'reminders' => $markup->reminders((string) $ability['text'], $seen),
            ];
        }

        return [
            'id' => $character->id,
            'slug' => $character->slug,
            'name' => $character->name,
            // The picture, its window and how it fills it, defaults resolved.
            ...CardArt::present($character, false),
            'title' => $character->title,
            'story' => $character->story,
            'status' => $character->status,
            'identity' => $character->identity,
            // Two colours, printed as a slight gradient across the head band.
            // Either may be empty: one alone is a flat band, neither is the
            // dark head every other card kind prints.
            'colour' => $character->colour,
            'colour_secondary' => $character->colour_secondary,
            // Each of the three may be a plain number or an equation counting
            // the players. The number is what it always was; the equation and
            // the rendered form travel beside it so the preview can draw it
            // itself and the print sheet has it ready.
            ...$this->scaled('health', $character->scaledHealth()),
            ...$this->scaled('hand_size', $character->scaledHandSize()),
            ...$this->scaled('gold_per_round', $character->scaledGoldPerRound()),
            'ability_name' => $character->ability_name,
            'ability_text' => $character->ability_text,
            'html' => $markup->toHtml((string) $character->ability_text, $this->autoIcons),
            'reminders' => $reminders,
            // Any abilities beyond the identity one, printed under it in the
            // order written. Each renders through the markup like the first.
            'extra_abilities' => $extra,
            'is_placeholder' => $character->is_placeholder,
        ];
    }

    /**
     * A district of the town, as a card. The town is a handful of actions every
     * player can take once a round, so it prints like anything else on the
     * table: one card per district, its cost in the corner the deck cards put a
     * cost in, and the omen it adds where a board card carries health.
     */
    /**
     * A card of a Tale's own. It has no scenario, so the Dread tokens print
     * `?dreadRule` like a module card's. Its type line is free text; empty is
     * null, and the face prints "Tale". Mirrors the tale branch of
     * CardPreview.vue and `.tale-card` in the print partial.
     */
    public function taleCard(TaleCard $card): array
    {
        $markup = $this->dreadOf(null)->withName($card->name);

        return [
            'id' => $card->id,
            'slug' => $card->slug,
            'name' => $card->name,
            // The picture, its window and how it fills it, defaults resolved.
            ...CardArt::present($card, false),
            'qty' => $card->qty,
            'type_line' => ($card->type_line ?? '') === '' ? null : $card->type_line,
            'text' => $card->text,
            'flavour' => $card->flavour,
            'traits' => $card->traits ?? [],
            'html' => $markup->toHtml((string) $card->text, $this->autoIcons),
            'reminders' => $markup->reminders((string) $card->text),
            ...$this->dreadProps(null),
            'set_icon' => $card->tale?->set_icon,
            'tale' => $card->tale?->name,
            'tale_id' => $card->tale_id,
            'is_placeholder' => $card->is_placeholder,
        ];
    }

    public function townAction(TownAction $action): array
    {
        $markup = $this->dreadOf($action->scenario)->withName($action->name);

        // A common district in a scenario's town carries the pick, and the
        // pick's line prints after the district's own note. Folding it into
        // `note` here is the whole of that rule: both card faces already print
        // `note`, so neither needs a second copy of it.
        $pick = $action->relationLoaded('pick') ? $action->getRelation('pick') : null;
        $extra = trim((string) $pick?->extra);
        $note = implode("\n", array_filter([(string) $action->note, $extra], fn (string $s) => trim($s) !== ''));
        $note = $note === '' ? $action->note : $note;

        return [
            'id' => $action->id,
            'name' => $action->name,
            'flavour' => $action->flavour,
            // The picture, its window and how it fills it, defaults resolved.
            ...CardArt::present($action, false),
            'effect' => $action->effect,
            'gold_cost' => $action->gold_cost,
            'omen' => $action->omen,
            'note' => $note,
            // The district's note alone and the scenario's line alone, for the
            // editors: a common district is edited on /town, its line on the
            // scenario that picked it.
            'own_note' => $action->note,
            'extra' => $pick?->extra,
            'pick_id' => $pick?->id,
            'is_common' => $action->isCommon(),
            'html' => $markup->toHtml((string) $action->effect, $this->autoIcons),
            // The note is a rule of its own — "while the Whirlpool is in play"
            // — so it renders like the effect rather than as plain words.
            'note_html' => $markup->toHtml((string) $note, $this->autoIcons),
            // Printed after the note, so they cover both.
            'reminders' => $markup->reminders(trim($action->effect."\n".$note)),
            // A module's district carries its set icon, like the module's
            // other cards, so the town can be sorted back out after play. A
            // module has no scenario, so its Dread tokens print `?dreadRule`.
            'set_icon' => $action->module?->set_icon,
            ...$this->dreadProps($action->scenario),
        ];
    }

    /**
     * The setup card: what to do with the other four piles before the first
     * round. The scenario's own board cards, beats and deck all print already;
     * nothing said how to lay them out, and the `## Setup` section of every
     * scenario's markdown is exactly that sentence.
     *
     * The steps are the designer's text, one per line — the splitting is
     * Scenario::setupSteps(), so the print sheet and the preview cannot
     * disagree about what a step is. The two numbers beside them are the
     * scenario's own: the Dread the dial starts on, and how many modules a
     * play asks for. Nothing here is written on the designer's behalf.
     *
     * The deck size is deliberately not one of them. deckSize() counts the
     * cards a scenario holds, beat-added ones included, and only the base deck
     * is shuffled at setup — a card saying "34" beside "shuffle the deck" would
     * be quietly wrong, and how the deck is built is a step the designer
     * writes, not a number the tool infers.
     */
    public function setupCard(Scenario $scenario): array
    {
        $markup = $this->dreadOf($scenario)->withName($scenario->name);
        $steps = $scenario->setupSteps();

        return [
            'id' => $scenario->id,
            'name' => $scenario->name,
            'setup' => $scenario->setup,
            // As typed, for the browser to render, and rendered, for the sheet.
            'steps' => $steps,
            'steps_html' => array_map(fn (string $step) => $markup->toHtml($step, $this->autoIcons), $steps),
            ...$this->scaled('starting_dread', $scenario->startingDread()),
            // The omen the pool starts on, in the head's right corner. The
            // scenario's own when it has one, the shared tunable number when it
            // does not — either way it is what the table is set up with.
            ...$this->scaled('starting_omen', $this->omenOf($scenario)),
            'modules_required' => $scenario->modules_required,
            ...$this->dreadProps($scenario),
        ];
    }

    public function storyBeat(StoryBeat $beat): array
    {
        // A beat always belongs to a scenario, so its Dread rule is never in
        // doubt the way a module card's is.
        $deck = $beat->deckCardsMarkup();
        $board = $beat->boardCardsMarkup();
        $markup = $this->dreadOf($beat->scenario)->withName($beat->name)->withBeat($deck, $board);

        return [
            'id' => $beat->id,
            'order' => $beat->order,
            'name' => $beat->name,
            // The picture, its window and how it fills it, defaults resolved.
            ...CardArt::present($beat, false),
            'flavour' => $beat->flavour,
            'on_reach' => $beat->on_reach,
            'advance' => $beat->advance,
            'on_advance' => $beat->on_advance,
            ...$this->scaled('dread_change', $beat->dreadChange()),
            ...$this->dreadProps($beat->scenario),
            // What {beatDeck} and {beatBoard} write out, as card text, so the
            // browser's preview renders them the way the sheet does.
            'beat_deck' => $deck,
            'beat_board' => $board,
            'html' => [
                'on_reach' => $markup->toHtml((string) $beat->on_reach, $this->autoIcons),
                'advance' => $markup->toHtml((string) $beat->advance, $this->autoIcons),
                'on_advance' => $markup->toHtml((string) $beat->on_advance, $this->autoIcons),
            ],
            // Each block's own, a keyword reminded at the first block using it.
            'reminders' => (function () use ($markup, $beat) {
                $seen = [];

                return [
                    'on_reach' => $markup->reminders((string) $beat->on_reach, $seen),
                    'advance' => $markup->reminders((string) $beat->advance, $seen),
                    'on_advance' => $markup->reminders((string) $beat->on_advance, $seen),
                ];
            })(),
        ];
    }
}
