<?php

namespace Tests\Feature;

use App\Models\PlayerCard;
use App\Support\Icons;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerPrintTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('design:import');
    }

    public function test_the_print_page_offers_a_characters_own_decks(): void
    {
        $this->get('/print/character/gunslinger')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/Options')
                ->where('kind', 'character')
                ->where('options.deck', 'player')
                // 20 signature + 1 kit + 5 upgrades, counted by copy, plus
                // the character card, which is its own deck.
                ->where('counts.player', 26)
                ->where('counts.character', 1)
                ->has('decks', 3)
            );
    }

    public function test_it_prints_every_copy_of_every_card_plus_the_character(): void
    {
        $html = $this->get('/print/character/gunslinger/sheet?deck=all')->assertOk()->getContent();

        $this->assertSame(26, substr_count($html, 'class="card player-card"'));
        $this->assertSame(1, substr_count($html, 'class="card character-card"'));

        // Three copies of Standard Round, one row in the editor.
        $this->assertSame(3, substr_count($html, '>Standard Round</div>'));
    }

    public function test_the_character_card_prints_health_hand_size_and_the_ability(): void
    {
        $html = $this->get('/print/character/soothsayer/sheet?deck=character')->assertOk()->getContent();

        $this->assertStringContainsString('Thread Reader', $html);
        $this->assertStringContainsString('6', $html);
        $this->assertStringContainsString('4'.Icons::svg('gold', 'icon pip-mark').' a round', $html);
        $this->assertStringContainsString('8'.Icons::svg('health', 'icon pip-mark'), $html);
        // Not written yet, and the card has to keep saying so.
        $this->assertStringContainsString('name and story not written', $html);
    }

    public function test_a_player_card_prints_its_costs_and_where_it_starts(): void
    {
        $html = $this->get('/print/character/gunslinger/sheet?deck=player')->assertOk()->getContent();

        // Gold to play on the left, omen icons beside it, shop price in the foot.
        $this->assertStringContainsString('<div class="omen">0'.Icons::svg('gold', 'icon pip-mark').'</div>', $html);
        $this->assertStringContainsString('<div class="omen-pips">'.str_repeat(Icons::svg('omen'), 2).'</div>', $html);
        $this->assertStringContainsString('shop 2'.Icons::svg('gold'), $html);
        $this->assertStringContainsString('starts in shop', $html);
    }

    public function test_an_upgrade_prints_the_card_it_replaces(): void
    {
        $html = $this->get('/print/character/gunslinger/sheet?deck=player')->assertOk()->getContent();

        // Someone at the Smithy has to be able to read the swap off the card.
        $this->assertStringContainsString('replaces Hollow Point', $html);
        $this->assertStringContainsString('replaces Revolver', $html);
    }

    public function test_a_card_with_an_upgrade_carries_the_mark_and_others_do_not(): void
    {
        $withUpgrade = PlayerCard::whereNotNull('upgrades_to')->whereNotNull('character_id')->firstOrFail();
        $without = PlayerCard::whereNull('upgrades_to')->where('character_id', $withUpgrade->character_id)->firstOrFail();

        $sheet = fn (PlayerCard $card) => $this->get("/print/character/{$card->character->slug}/sheet?deck=player&only=player:{$card->id}")
            ->assertOk()
            ->getContent();

        $mark = '<div class="upgradable">'.Icons::svg('upgradable').'</div>';

        $this->assertStringContainsString($mark, $sheet($withUpgrade));
        $this->assertStringNotContainsString($mark, $sheet($without));
    }

    public function test_markup_renders_on_a_player_card(): void
    {
        PlayerCard::where('slug', 'lucky-coin')->firstOrFail()
            ->update(['text' => 'Gain {gold}. A deck is {config:deckSize}.']);
        $this->pinDeckSize(20, 20);

        $html = $this->get('/print/character/gunslinger/sheet?deck=player')->assertOk()->getContent();

        $this->assertStringContainsString('markup-icon-gold', $html);
        // A map-valued number prints its parts rather than "20 to 20".
        $this->assertStringContainsString('20 signature, 20 domain', $html);
    }

    public function test_a_characters_run_can_be_picked_down_to_one_card(): void
    {
        $card = PlayerCard::where('name', 'Standard Round')->firstOrFail();

        $html = $this->get("/print/character/gunslinger/sheet?deck=all&only=player:{$card->id}")
            ->assertOk()
            ->getContent();

        // Its three copies, and nothing else — the character card included,
        // because a named run is the whole answer.
        $this->assertSame(3, substr_count($html, '>Standard Round</div>'));
        $this->assertStringNotContainsString('class="card character-card"', $html);
        $this->assertStringContainsString('cards left out of this run', $html);
    }

    public function test_the_scenario_print_page_does_not_offer_player_decks(): void
    {
        $this->get('/print/kraken')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/Options')
                // Setup, entity deck, board, beats, town and everything.
                ->has('decks', 6)
                ->missing('decks.player')
            );
    }
}
