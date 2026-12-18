<?php

namespace Tests\Feature;

use App\Models\BoardCard;
use App\Models\EntityCard;
use App\Models\Scenario;
use App\Models\StoryBeat;
use App\Support\CardPresenter;
use App\Support\Markup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * {beatDeck} and {beatBoard}: a story beat writing out the cards marked as
 * added by it, so the beat's text and the cards' "added by" field cannot
 * disagree. The list is the tool's; the sentence around it is the designer's.
 */
class BeatCardsTokenTest extends TestCase
{
    use RefreshDatabase;

    private Scenario $scenario;

    private StoryBeat $beat;

    protected function setUp(): void
    {
        parent::setUp();

        // Its own scenario rather than one from design/, so the test is of the
        // tool and not of whichever cards this week's draft adds at a beat.
        $this->scenario = Scenario::create(['slug' => 'test-tide', 'name' => 'Test Tide', 'starting_dread' => 0]);
        $this->beat = StoryBeat::create(['scenario_id' => $this->scenario->id, 'order' => 1, 'name' => 'The Surge']);
    }

    private function entity(string $name, int $qty, ?StoryBeat $beat = null, int $sort = 0): EntityCard
    {
        return EntityCard::create([
            'scenario_id' => $this->scenario->id, 'name' => $name, 'qty' => $qty,
            'added_by_beat_id' => ($beat ?? $this->beat)->id, 'sort' => $sort,
        ]);
    }

    private function board(string $name, int $qty): BoardCard
    {
        return BoardCard::create([
            'scenario_id' => $this->scenario->id, 'name' => $name, 'qty' => $qty,
            'added_by_beat_id' => $this->beat->id,
        ]);
    }

    private function presented(string $onAdvance): array
    {
        $this->beat->update(['on_advance' => $onAdvance]);

        return CardPresenter::make()->storyBeat($this->beat->fresh());
    }

    public function test_the_deck_list_names_each_card_with_its_count(): void
    {
        $this->entity('Grasping Depths', 3, sort: 1);
        $this->entity('The Abyss', 1, sort: 2);

        $this->assertSame(
            '3 {card:test-tide/grasping-depths} and {card:test-tide/the-abyss}',
            $this->beat->fresh()->deckCardsMarkup()
        );
    }

    public function test_three_cards_are_a_list_with_commas(): void
    {
        $this->entity('Gale', 2, sort: 1);
        $this->entity('Squall', 1, sort: 2);
        $this->entity('Undertow', 3, sort: 3);

        $this->assertSame(
            '2 {card:test-tide/gale}, {card:test-tide/squall} and 3 {card:test-tide/undertow}',
            $this->beat->fresh()->deckCardsMarkup()
        );
    }

    public function test_the_beat_prints_the_cards_inside_the_designers_sentence(): void
    {
        $this->entity('Grasping Depths', 3);
        $this->board('Whirlpool', 1);

        $card = $this->presented("Shuffle {beatDeck} into the entity deck.\nPut {beatBoard} into play.");

        $this->assertStringContainsString('Shuffle 3 <span class="markup-card">Grasping Depths</span> into the entity deck.', $card['html']['on_advance']);
        $this->assertStringContainsString('Put <span class="markup-card">Whirlpool</span> into play.', $card['html']['on_advance']);
        $this->assertSame('3 {card:test-tide/grasping-depths}', $card['beat_deck']);
        $this->assertSame('{card:test-tide/whirlpool}', $card['beat_board']);
    }

    public function test_only_this_beats_cards_are_listed(): void
    {
        $other = StoryBeat::create(['scenario_id' => $this->scenario->id, 'order' => 2, 'name' => 'The Deep']);
        $this->entity('Grasping Depths', 3);
        $this->entity('Death Throes', 3, $other);
        EntityCard::create(['scenario_id' => $this->scenario->id, 'name' => 'The Ocean', 'qty' => 1]);

        $this->assertSame('3 {card:test-tide/grasping-depths}', $this->beat->fresh()->deckCardsMarkup());
        $this->assertSame('3 {card:test-tide/death-throes}', $other->fresh()->deckCardsMarkup());
    }

    public function test_moving_a_card_to_another_beat_moves_it_off_this_ones_card(): void
    {
        $card = $this->entity('Grasping Depths', 3);
        $other = StoryBeat::create(['scenario_id' => $this->scenario->id, 'order' => 2, 'name' => 'The Deep']);

        $card->update(['added_by_beat_id' => $other->id]);

        $html = $this->presented('Shuffle {beatDeck} in.')['html']['on_advance'];
        $this->assertStringContainsString('?beatDeck', $html, 'a beat with nothing added by it reports the token');
    }

    public function test_renaming_a_card_renames_it_on_the_beat(): void
    {
        $card = $this->entity('Grasping Depths', 3);
        $card->update(['name' => 'Clutching Depths']);

        $html = $this->presented('Shuffle {beatDeck} in.')['html']['on_advance'];
        $this->assertStringContainsString('3 <span class="markup-card">Clutching Depths</span>', $html);
    }

    public function test_a_card_that_is_no_beat_reports_the_tokens(): void
    {
        $html = Markup::make()->toHtml('Shuffle {beatDeck} and {beatBoard}.');

        $this->assertStringContainsString('<span class="markup-missing">?beatDeck</span>', $html);
        $this->assertStringContainsString('<span class="markup-missing">?beatBoard</span>', $html);
    }

    public function test_plain_text_writes_the_list_and_leaves_an_unfilled_token_as_typed(): void
    {
        $this->entity('Grasping Depths', 3);
        $markup = Markup::make()->withBeat($this->beat->fresh()->deckCardsMarkup(), '');

        $this->assertSame('Shuffle 3 Grasping Depths in. Put {beatBoard} out.', $markup->toPlain('Shuffle {beatDeck} in. Put {beatBoard} out.'));
    }

    public function test_the_stored_text_keeps_the_token(): void
    {
        $this->entity('Grasping Depths', 3);
        $this->presented('Shuffle {beatDeck} in.');

        $this->assertSame('Shuffle {beatDeck} in.', $this->beat->fresh()->on_advance);
    }
}
