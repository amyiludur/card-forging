<?php

namespace App\Http\Controllers;

use App\Models\SavedDeck;
use App\Support\DeckBuild;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * A deck build saved under a name — the character, the domain and the take
 * map the deck builder already carries in its query string, kept so it does
 * not have to be rebuilt or bookmarked by hand. The pairing itself still
 * lives nowhere but here: this is a shortcut back to a query string, not a
 * new place decks are assembled.
 */
class SavedDeckController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $name = trim($data['name']);

        // Saving under a name already in use overwrites it — the same way
        // printing a URL you have already bookmarked just updates the bookmark.
        $deck = SavedDeck::updateOrCreate(['name' => $name], ['build' => $this->build($request)]);

        return $this->toBuilder($deck)->with('success', "Saved as \"{$name}\".");
    }

    /**
     * Saving the deck being edited: its build, and its name if that changed.
     * The id stays, so a seat on the playtest table keeps pointing at it.
     * Renaming onto another deck's name is refused rather than merged, because
     * that would quietly delete the other one.
     */
    public function update(Request $request, SavedDeck $savedDeck): RedirectResponse
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:80',
                Rule::unique('saved_decks', 'name')->ignore($savedDeck->id),
            ],
        ], [
            'name.unique' => 'Another saved deck is already called that.',
        ]);

        $savedDeck->update(['name' => trim($data['name']), 'build' => $this->build($request)]);

        return $this->toBuilder($savedDeck)->with('success', "Saved \"{$savedDeck->name}\".");
    }

    public function destroy(SavedDeck $savedDeck): RedirectResponse
    {
        $name = $savedDeck->name;
        $savedDeck->delete();

        return back()->with('success', "Deleted \"{$name}\".");
    }

    private function build(Request $request): array
    {
        return [
            'character' => $request->string('character')->toString() ?: null,
            'domain' => $request->string('domain')->toString() ?: null,
            'take' => DeckBuild::takeFromRequest($request),
        ];
    }

    /** Back to the builder with the deck open, so the next save updates it. */
    private function toBuilder(SavedDeck $deck): RedirectResponse
    {
        return redirect()->route('decks.index', array_filter([
            'deck' => $deck->id,
            'character' => $deck->build['character'] ?? null,
            'domain' => $deck->build['domain'] ?? null,
            'take' => $deck->build['take'] ?? [],
        ]));
    }
}
