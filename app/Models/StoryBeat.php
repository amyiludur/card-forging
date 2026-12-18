<?php

namespace App\Models;

use App\Models\Concerns\HasArt;
use App\Models\Concerns\NamedByCards;
use App\Support\CardNames;
use App\Support\PlayerScaled;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class StoryBeat extends Model
{
    use HasArt, HasFactory, NamedByCards;

    protected $fillable = [
        'scenario_id', 'order', 'name', 'flavour', 'on_reach', 'advance', 'on_advance', 'dread_change',
        'dread_change_equation',
    ];

    /** What reaching this beat does to Dread: a number, or an equation counting the players. */
    public function dreadChange(): PlayerScaled
    {
        return PlayerScaled::make($this->dread_change, $this->dread_change_equation);
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(Scenario::class);
    }

    /** The entity cards marked as added by this beat: what it shuffles into the deck. */
    public function entityCards(): HasMany
    {
        return $this->hasMany(EntityCard::class, 'added_by_beat_id')->orderBy('sort')->orderBy('name');
    }

    /** The board cards marked as added by this beat: what it puts out. */
    public function boardCards(): HasMany
    {
        return $this->hasMany(BoardCard::class, 'added_by_beat_id')->orderBy('sort')->orderBy('name');
    }

    /**
     * What {beatDeck} writes out: every entity card this beat adds, as card
     * text naming each one — "3 {card:kraken/grasping-depths} and
     * {card:kraken/the-abyss}". Empty when nothing is marked as added by it.
     */
    public function deckCardsMarkup(): string
    {
        return $this->listMarkup($this->entityCards);
    }

    /** What {beatBoard} writes out: every board card this beat puts out, the same way. */
    public function boardCardsMarkup(): string
    {
        return $this->listMarkup($this->boardCards);
    }

    /**
     * A list of cards as card text. Each is a {card:owner/key} reference, so
     * the name prints as the card is called now and reads as a card; more than
     * one copy puts the count in front. A card's qty is what the table adds,
     * so that is the count — a board card's print run is not.
     */
    private function listMarkup(Collection $cards): string
    {
        $owner = (string) $this->scenario?->slug;

        $items = $cards
            ->filter(fn (Model $card): bool => CardNames::key($card->name) !== '')
            ->map(function (Model $card) use ($owner): string {
                $key = CardNames::key($card->name);
                $reference = $owner !== '' ? "{card:{$owner}/{$key}}" : "{card:{$key}}";

                return ($card->qty ?? 1) > 1 ? "{$card->qty} {$reference}" : $reference;
            })
            ->values()
            ->all();

        if (count($items) < 2) {
            return $items[0] ?? '';
        }

        $last = array_pop($items);

        return implode(', ', $items).' and '.$last;
    }
}
