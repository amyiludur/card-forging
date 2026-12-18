<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Scenario;
use App\Models\TownAction;
use App\Rules\PerPlayerEquation;
use App\Support\CardPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ScenarioController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Scenarios/Index', [
            'scenarios' => Scenario::withCount(['entityCards', 'boardCards', 'storyBeats'])
                ->orderBy('name')
                ->get()
                ->map(fn (Scenario $s) => [
                    'slug' => $s->slug,
                    'name' => $s->name,
                    'entity_type' => $s->entity_type,
                    'status' => $s->status,
                    'overview' => $s->overview,
                    'traits' => $s->traits ?? [],
                    'deck_size' => $s->deckSize(),
                    'board_cards_count' => $s->board_cards_count,
                    'story_beats_count' => $s->story_beats_count,
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Scenarios/Form', [
            'scenario' => null,
            'modules' => Module::shared()->orderBy('name')->get(['slug', 'name']),
            // What a scenario that sets no starting omen of its own falls back
            // to, as card text, so the form can say so beside the empty field.
            'sharedStartingOmen' => Scenario::sharedStartingOmen()->markup(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $scenario = Scenario::create($this->validated($request));

        return to_route('scenarios.show', $scenario)->with('success', "Created {$scenario->name}.");
    }

    public function show(Scenario $scenario): Response
    {
        $scenario->load([
            'storyBeats.entityCards', 'storyBeats.boardCards',
            'boardCards.addedByBeat',
            'townActions',
            'entityCards.faces.cardType',
            'entityCards.addedByBeat',
        ]);

        // The cards already know their scenario — it is the one being printed —
        // so it is handed to them rather than queried back per card. Same
        // pattern as a character's cards on the sheets above, and it is what
        // {dreadRule} reads.
        $scenario->entityCards->each->setRelation('scenario', $scenario);
        $scenario->boardCards->each->setRelation('scenario', $scenario);
        $scenario->storyBeats->each->setRelation('scenario', $scenario);
        $scenario->townActions->each->setRelation('scenario', $scenario);

        $presenter = CardPresenter::make();

        return Inertia::render('Scenarios/Show', [
            'scenario' => [
                'slug' => $scenario->slug,
                'name' => $scenario->name,
                'entity_type' => $scenario->entity_type,
                'status' => $scenario->status,
                'overview' => $scenario->overview,
                'setup' => $scenario->setup,
                'starting_dread' => $scenario->starting_dread,
                'starting_dread_equation' => $scenario->starting_dread_equation,
                // The same number as card text, for the setup steps: they
                // render through the markup, so {dreadAmount} resolves on the
                // page exactly as it does on the printed card.
                'dread_amount' => $scenario->startingDread()->markup(),
                // What the omen pool starts on — the scenario's own number, or
                // the shared tunable one it falls back to, and which it is.
                ...$this->startingOmen($scenario),
                'dread_effect' => $scenario->dread_effect,
                'traits' => $scenario->traits ?? [],
                'win_text' => $scenario->win_text,
                'lose_text' => $scenario->lose_text,
                'printed_arrows' => $scenario->printed_arrows,
                'deck_size' => $scenario->deckSize(),
                'modules_required' => $scenario->modules_required,
                'recommended_modules' => $scenario->recommended_modules ?? [],
            ],
            // The setup card, through the presenter like every other card, and
            // null when the designer has not written one — which is what the
            // page says rather than showing a blank card.
            'setupCard' => $scenario->hasSetup() ? $presenter->setupCard($scenario) : null,
            'beats' => $scenario->storyBeats->map(fn ($b) => $presenter->storyBeat($b))->values(),
            'boardCards' => $scenario->boardCards->map(fn ($c) => $presenter->boardCard($c))->values(),
            // Through the presenter, like every other card: the town prints
            // too, so the page has to show the face that will come out.
            // The whole town in order: its own districts and the common ones
            // it picked, each pick with the line this scenario adds.
            'townActions' => $scenario->town()->map(fn ($a) => $presenter->townAction($a))->values(),
            // Every common district, for the picker: the ones already in the
            // town are ticked by `pick_id` above.
            'commonDistricts' => TownAction::common()->orderBy('sort')->orderBy('name')->get(['id', 'name', 'effect'])
                ->map(fn (TownAction $a) => ['id' => $a->id, 'name' => $a->name, 'effect' => $a->effect])->values(),
            'cards' => $scenario->entityCards->map(fn ($c) => $presenter->entityCard($c))->values(),
            // The shared library plus this scenario's own, so the page counts
            // and the card editor offer the same set.
            'cardTypes' => CardTypeController::forScenario($scenario),
        ]);
    }

    public function edit(Scenario $scenario): Response
    {
        return Inertia::render('Scenarios/Form', [
            'scenario' => [
                'slug' => $scenario->slug,
                'name' => $scenario->name,
                'entity_type' => $scenario->entity_type,
                'status' => $scenario->status,
                'overview' => $scenario->overview,
                'setup' => $scenario->setup,
                'starting_dread' => $scenario->starting_dread,
                'starting_dread_equation' => $scenario->starting_dread_equation,
                // The scenario's own, as stored: both empty is "use the shared
                // number", which the form says rather than filling it in.
                'starting_omen' => $scenario->starting_omen,
                'starting_omen_equation' => $scenario->starting_omen_equation,
                'dread_effect' => $scenario->dread_effect,
                'traits' => $scenario->traits ?? [],
                'win_text' => $scenario->win_text,
                'lose_text' => $scenario->lose_text,
                'printed_arrows' => $scenario->printed_arrows,
                'modules_required' => $scenario->modules_required,
                'recommended_modules' => $scenario->recommended_modules ?? [],
                'module_note' => $scenario->module_note,
            ],
            'modules' => Module::shared()->orderBy('name')->get(['slug', 'name']),
            'sharedStartingOmen' => Scenario::sharedStartingOmen()->markup(),
        ]);
    }

    /**
     * A scenario's starting omen as the overview page shows it: the value the
     * pool really starts on, and whether it is the scenario's own or the shared
     * tunable number it falls back to.
     */
    private function startingOmen(Scenario $scenario): array
    {
        $omen = $scenario->startingOmen();

        return [
            'starting_omen' => $omen->number,
            'starting_omen_equation' => $omen->equation,
            'starting_omen_shared' => ! $scenario->hasOwnStartingOmen(),
            'omen_amount' => $omen->markup(),
        ];
    }

    public function update(Request $request, Scenario $scenario): RedirectResponse
    {
        $scenario->update($this->validated($request, $scenario));

        return to_route('scenarios.show', $scenario)->with('success', 'Scenario saved.');
    }

    public function destroy(Scenario $scenario): RedirectResponse
    {
        $scenario->delete();

        return to_route('scenarios.index')->with('success', 'Scenario deleted.');
    }

    private function validated(Request $request, ?Scenario $scenario = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('scenarios', 'slug')->ignore($scenario?->id)],
            'entity_type' => ['required', Rule::in(['creature', 'concept', 'group'])],
            'status' => ['nullable', 'string', 'max:255'],
            'overview' => ['nullable', 'string'],
            // The setup card's steps, one per line, as the designer types them.
            'setup' => ['nullable', 'string'],
            'starting_dread' => ['required', 'integer', 'min:0', 'max:99'],
            // Empty is the whole of "this is a plain number". When one is
            // written it is the value, and the number above is what the editor
            // puts back if the designer turns it off again.
            'starting_dread_equation' => ['nullable', 'string', 'max:120', new PerPlayerEquation],
            // Optional, unlike the Dread: both empty leaves the scenario on the
            // shared `startingOmen` tunable number.
            'starting_omen' => ['nullable', 'integer', 'min:0', 'max:99'],
            'starting_omen_equation' => ['nullable', 'string', 'max:120', new PerPlayerEquation],
            'dread_effect' => ['nullable', 'string'],
            'traits' => ['array'],
            'traits.*' => ['string', 'max:60'],
            'win_text' => ['nullable', 'string'],
            'lose_text' => ['nullable', 'string'],
            'printed_arrows' => ['boolean'],
            'modules_required' => ['integer', 'min:0', 'max:3'],
            'recommended_modules' => ['array'],
            'recommended_modules.*' => ['string', 'exists:modules,slug'],
            'module_note' => ['nullable', 'string'],
        ]);

        // 'slug' is nullable, so it is absent from the validated data when the
        // designer leaves it blank.
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);

        return $data;
    }
}
