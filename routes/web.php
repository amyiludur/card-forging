<?php

use App\Http\Controllers\ArtController;
use App\Http\Controllers\BoardCardController;
use App\Http\Controllers\CardTypeController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeckBuilderController;
use App\Http\Controllers\DeckController;
use App\Http\Controllers\DesignFolderController;
use App\Http\Controllers\DomainController;
use App\Http\Controllers\EntityCardController;
use App\Http\Controllers\KeywordController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\PlayerCardController;
use App\Http\Controllers\PocketController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\PrintPoolController;
use App\Http\Controllers\PrintPresetController;
use App\Http\Controllers\RulebookPrintController;
use App\Http\Controllers\RuleDocumentController;
use App\Http\Controllers\RulesConfigController;
use App\Http\Controllers\SavedDeckController;
use App\Http\Controllers\ScenarioController;
use App\Http\Controllers\StoryBeatController;
use App\Http\Controllers\TaleCardController;
use App\Http\Controllers\TaleController;
use App\Http\Controllers\TaleLogEntryController;
use App\Http\Controllers\TaleModeController;
use App\Http\Controllers\TalePrintController;
use App\Http\Controllers\TaleRunController;
use App\Http\Controllers\TaleStepController;
use App\Http\Controllers\TownActionController;
use App\Http\Controllers\TownPickController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('scenarios', [ScenarioController::class, 'index'])->name('scenarios.index');
Route::get('scenarios/create', [ScenarioController::class, 'create'])->name('scenarios.create');
Route::post('scenarios', [ScenarioController::class, 'store'])->name('scenarios.store');
Route::get('scenarios/{scenario}', [ScenarioController::class, 'show'])->name('scenarios.show');
Route::get('scenarios/{scenario}/edit', [ScenarioController::class, 'edit'])->name('scenarios.edit');
Route::put('scenarios/{scenario}', [ScenarioController::class, 'update'])->name('scenarios.update');
Route::delete('scenarios/{scenario}', [ScenarioController::class, 'destroy'])->name('scenarios.destroy');

Route::get('scenarios/{scenario}/deck', [DeckController::class, 'assembly'])->name('scenarios.deck');
Route::get('scenarios/{scenario}/storyline', [DeckController::class, 'storyline'])->name('scenarios.storyline');
Route::get('scenarios/{scenario}/play', [DeckController::class, 'play'])->name('scenarios.play');

Route::get('modules', [ModuleController::class, 'index'])->name('modules.index');
Route::get('modules/create', [ModuleController::class, 'create'])->name('modules.create');
Route::post('modules', [ModuleController::class, 'store'])->name('modules.store');
Route::get('modules/{module}', [ModuleController::class, 'show'])->name('modules.show');
Route::get('modules/{module}/edit', [ModuleController::class, 'edit'])->name('modules.edit');
Route::put('modules/{module}', [ModuleController::class, 'update'])->name('modules.update');
Route::delete('modules/{module}', [ModuleController::class, 'destroy'])->name('modules.destroy');

// A deck is a character plus a domain, so it belongs to neither: the whole
// choice lives in the query string.
Route::get('decks', [DeckBuilderController::class, 'index'])->name('decks.index');

// A deck's query string saved under a name, offered on the deck builder.
Route::post('saved-decks', [SavedDeckController::class, 'store'])->name('saved-decks.store');
Route::put('saved-decks/{savedDeck}', [SavedDeckController::class, 'update'])->name('saved-decks.update');
Route::delete('saved-decks/{savedDeck}',[SavedDeckController::class, 'destroy'])->name('saved-decks.destroy');

Route::get('domains', [DomainController::class, 'index'])->name('domains.index');
Route::get('domains/create', [DomainController::class, 'create'])->name('domains.create');
Route::post('domains', [DomainController::class, 'store'])->name('domains.store');
Route::get('domains/{domain}', [DomainController::class, 'show'])->name('domains.show');
Route::get('domains/{domain}/edit', [DomainController::class, 'edit'])->name('domains.edit');
Route::put('domains/{domain}', [DomainController::class, 'update'])->name('domains.update');
Route::delete('domains/{domain}', [DomainController::class, 'destroy'])->name('domains.destroy');

Route::get('characters', [CharacterController::class, 'index'])->name('characters.index');
Route::get('characters/create', [CharacterController::class, 'create'])->name('characters.create');
Route::post('characters', [CharacterController::class, 'store'])->name('characters.store');
Route::get('characters/{character}', [CharacterController::class, 'show'])->name('characters.show');
Route::get('characters/{character}/edit', [CharacterController::class, 'edit'])->name('characters.edit');
Route::put('characters/{character}', [CharacterController::class, 'update'])->name('characters.update');
Route::delete('characters/{character}', [CharacterController::class, 'destroy'])->name('characters.destroy');

Route::get('characters/{character}/cards/create', [PlayerCardController::class, 'create'])->name('player-cards.create');
Route::post('characters/{character}/cards', [PlayerCardController::class, 'store'])->name('player-cards.store');
// A domain's cards go through the same editor: only the owner differs.
Route::get('domains/{domain}/cards/create', [PlayerCardController::class, 'createForDomain'])->name('domain-cards.create');
Route::post('domains/{domain}/cards', [PlayerCardController::class, 'storeForDomain'])->name('domain-cards.store');

Route::get('tales', [TaleController::class, 'index'])->name('tales.index');
Route::get('tales/create', [TaleController::class, 'create'])->name('tales.create');
Route::post('tales', [TaleController::class, 'store'])->name('tales.store');
Route::get('tales/{tale}', [TaleController::class, 'show'])->name('tales.show');
Route::get('tales/{tale}/edit', [TaleController::class, 'edit'])->name('tales.edit');
Route::put('tales/{tale}', [TaleController::class, 'update'])->name('tales.update');
Route::delete('tales/{tale}', [TaleController::class, 'destroy'])->name('tales.destroy');

Route::post('tales/{tale}/steps', [TaleStepController::class, 'store'])->name('tale-steps.store');
Route::put('tale-steps/{step}', [TaleStepController::class, 'update'])->name('tale-steps.update');
Route::post('tale-steps/{step}/move', [TaleStepController::class, 'move'])->name('tale-steps.move');
Route::delete('tale-steps/{step}', [TaleStepController::class, 'destroy'])->name('tale-steps.destroy');

Route::post('tales/{tale}/modes', [TaleModeController::class, 'store'])->name('tale-modes.store');
Route::put('tale-modes/{mode}', [TaleModeController::class, 'update'])->name('tale-modes.update');
Route::post('tale-modes/{mode}/move', [TaleModeController::class, 'move'])->name('tale-modes.move');
Route::delete('tale-modes/{mode}', [TaleModeController::class, 'destroy'])->name('tale-modes.destroy');

Route::post('tales/{tale}/log-entries', [TaleLogEntryController::class, 'store'])->name('tale-log-entries.store');
Route::put('tale-log-entries/{entry}', [TaleLogEntryController::class, 'update'])->name('tale-log-entries.update');
Route::post('tale-log-entries/{entry}/move', [TaleLogEntryController::class, 'move'])->name('tale-log-entries.move');
Route::delete('tale-log-entries/{entry}', [TaleLogEntryController::class, 'destroy'])->name('tale-log-entries.destroy');

Route::post('tales/{tale}/tale-cards', [TaleCardController::class, 'store'])->name('tale-cards.store');
Route::put('tale-cards/{taleCard}', [TaleCardController::class, 'update'])->name('tale-cards.update');
Route::delete('tale-cards/{taleCard}', [TaleCardController::class, 'destroy'])->name('tale-cards.destroy');

// Playthroughs of a Tale, and the log each scenario played writes into.
Route::post('tales/{tale}/runs', [TaleRunController::class, 'store'])->name('tale-runs.store');
Route::put('tale-runs/{run}', [TaleRunController::class, 'update'])->name('tale-runs.update');
Route::delete('tale-runs/{run}', [TaleRunController::class, 'destroy'])->name('tale-runs.destroy');
Route::get('tale-runs/{run}/play', [TaleRunController::class, 'play'])->name('tale-runs.play');
Route::put('tale-runs/{run}/results/{step}', [TaleRunController::class, 'record'])->name('tale-runs.record');

// A Tale's reward cards go through the one player card editor too.
Route::get('tales/{tale}/cards/create', [PlayerCardController::class, 'createForTale'])->name('tale-rewards.create');
Route::post('tales/{tale}/cards', [PlayerCardController::class, 'storeForTale'])->name('tale-rewards.store');

Route::get('player-cards/{playerCard}/edit', [PlayerCardController::class, 'edit'])->name('player-cards.edit');
Route::put('player-cards/{playerCard}', [PlayerCardController::class, 'update'])->name('player-cards.update');
Route::post('player-cards/{playerCard}/duplicate', [PlayerCardController::class, 'duplicate'])->name('player-cards.duplicate');
Route::delete('player-cards/{playerCard}', [PlayerCardController::class, 'destroy'])->name('player-cards.destroy');

// Card art: uploaded into design/art, served back from there and nowhere else.
Route::post('art', [ArtController::class, 'store'])->name('art.store');
Route::get('art/{path}', [ArtController::class, 'show'])->where('path', '.*')->name('art.show');

Route::get('cards', [EntityCardController::class, 'index'])->name('cards.index');
Route::get('cards/create', [EntityCardController::class, 'create'])->name('cards.create');
Route::post('cards', [EntityCardController::class, 'store'])->name('cards.store');
Route::get('cards/{card}/edit', [EntityCardController::class, 'edit'])->name('cards.edit');
Route::put('cards/{card}', [EntityCardController::class, 'update'])->name('cards.update');
Route::post('cards/{card}/duplicate', [EntityCardController::class, 'duplicate'])->name('cards.duplicate');
Route::delete('cards/{card}', [EntityCardController::class, 'destroy'])->name('cards.destroy');

Route::post('scenarios/{scenario}/beats', [StoryBeatController::class, 'store'])->name('beats.store');
Route::put('beats/{beat}', [StoryBeatController::class, 'update'])->name('beats.update');
Route::delete('beats/{beat}', [StoryBeatController::class, 'destroy'])->name('beats.destroy');

Route::post('scenarios/{scenario}/board-cards', [BoardCardController::class, 'store'])->name('board-cards.store');
Route::post('modules/{module}/board-cards', [BoardCardController::class, 'storeForModule'])->name('modules.board-cards.store');
Route::put('board-cards/{boardCard}', [BoardCardController::class, 'update'])->name('board-cards.update');
Route::delete('board-cards/{boardCard}', [BoardCardController::class, 'destroy'])->name('board-cards.destroy');

Route::post('scenarios/{scenario}/town-actions', [TownActionController::class, 'store'])->name('town-actions.store');
Route::post('modules/{module}/town-actions', [TownActionController::class, 'storeForModule'])->name('modules.town-actions.store');
Route::put('town-actions/{townAction}', [TownActionController::class, 'update'])->name('town-actions.update');
Route::delete('town-actions/{townAction}', [TownActionController::class, 'destroy'])->name('town-actions.destroy');

// Common districts: written once at /town, picked by each scenario that wants
// one, with a line of the scenario's own.
Route::get('town', [TownActionController::class, 'index'])->name('town.index');
Route::post('town', [TownActionController::class, 'storeCommon'])->name('town.store');
Route::post('scenarios/{scenario}/town-picks', [TownPickController::class, 'store'])->name('town-picks.store');
Route::put('town-picks/{pick}', [TownPickController::class, 'update'])->name('town-picks.update');
Route::delete('town-picks/{pick}', [TownPickController::class, 'destroy'])->name('town-picks.destroy');

// The design folder from a button: the same design:import and design:export
// the designer has always run in a terminal, plus the commit that followed.
Route::get('design', [DesignFolderController::class, 'index'])->name('design.index');
Route::post('design/import', [DesignFolderController::class, 'import'])->name('design.import');
Route::post('design/export', [DesignFolderController::class, 'export'])->name('design.export');
Route::post('design/publish', [DesignFolderController::class, 'publish'])->name('design.publish');

Route::get('rules/config', [RulesConfigController::class, 'index'])->name('rules.config');
Route::put('rules/config', [RulesConfigController::class, 'update'])->name('rules.config.update');

// Before rules/{document}, or a keyword page would be read as a rules page.
Route::get('rules/card-types', [CardTypeController::class, 'index'])->name('card-types.index');
Route::post('rules/card-types', [CardTypeController::class, 'store'])->name('card-types.store');
Route::put('rules/card-types/{cardType}', [CardTypeController::class, 'update'])->name('card-types.update');
Route::delete('rules/card-types/{cardType}', [CardTypeController::class, 'destroy'])->name('card-types.destroy');

// A type of one scenario's own is added where the designer is when they want
// one: on the scenario's own page.
Route::post('scenarios/{scenario}/card-types', [CardTypeController::class, 'storeForScenario'])->name('scenarios.card-types.store');

Route::get('rules/keywords', [KeywordController::class, 'index'])->name('keywords.index');
Route::post('rules/keywords', [KeywordController::class, 'store'])->name('keywords.store');
Route::put('rules/keywords/{keyword}', [KeywordController::class, 'update'])->name('keywords.update');
Route::delete('rules/keywords/{keyword}', [KeywordController::class, 'destroy'])->name('keywords.destroy');

Route::get('rules', [RuleDocumentController::class, 'index'])->name('rules.index');
Route::post('rules', [RuleDocumentController::class, 'store'])->name('rules.store');
Route::get('rules/{document}', [RuleDocumentController::class, 'show'])->name('rules.show');
Route::put('rules/{document}', [RuleDocumentController::class, 'update'])->name('rules.update');
Route::post('rules/{document}/restore/{version}', [RuleDocumentController::class, 'restore'])->name('rules.restore');

// The pocket page: the rules and every card in one file, for reading on a phone
// away from this machine. `pocket:build` writes the copy that gets published;
// this route is the same page live, for checking it before pushing.
Route::get('pocket', [PocketController::class, 'show'])->name('pocket');

// A print setup saved under a name, offered on every print options page below.
Route::post('print-presets', [PrintPresetController::class, 'store'])->name('print-presets.store');
Route::delete('print-presets/{preset}', [PrintPresetController::class, 'destroy'])->name('print-presets.destroy');

// The rulebook, which is not a deck: a column of text rather than a grid of
// cards. Before print/{scenario} below, or "rules" would be read as a slug.
Route::get('print/rules', [RulebookPrintController::class, 'options'])->name('print.rules.options');
Route::get('print/rules/sheet', [RulebookPrintController::class, 'sheet'])->name('print.rules.sheet');
Route::get('print/rules/pdf', [RulebookPrintController::class, 'pdf'])->name('print.rules.pdf');

// The print pool: cards from anywhere, gathered onto one run. Before
// print/{scenario} below, or "pool" would be read as a slug.
Route::get('print/pool', [PrintPoolController::class, 'options'])->name('print.pool.options');
Route::get('print/pool/sheet', [PrintPoolController::class, 'sheet'])->name('print.pool.sheet');
Route::get('print/pool/pdf', [PrintPoolController::class, 'pdf'])->name('print.pool.pdf');
Route::post('print-pool', [PrintPoolController::class, 'store'])->name('print-pool.store');
Route::put('print-pool/{item}', [PrintPoolController::class, 'update'])->name('print-pool.update');
Route::delete('print-pool/{item}', [PrintPoolController::class, 'destroy'])->name('print-pool.destroy');
Route::delete('print-pool', [PrintPoolController::class, 'clear'])->name('print-pool.clear');

// A Tale prints as its box of cards, and as a book: its story, then its log
// sheet. Before print/{scenario} below, or "tale" would be read as a slug.
Route::get('print/tale/{tale}', [PrintController::class, 'taleOptions'])->name('print.tale.options');
Route::get('print/tale/{tale}/sheet', [PrintController::class, 'taleSheet'])->name('print.tale.sheet');
Route::get('print/tale/{tale}/pdf', [PrintController::class, 'talePdf'])->name('print.tale.pdf');
Route::get('print/tale/{tale}/book', [TalePrintController::class, 'book'])->name('print.tale.book');
Route::get('print/tale/{tale}/book/pdf', [TalePrintController::class, 'bookPdf'])->name('print.tale.book.pdf');

Route::get('print/character/{character}', [PrintController::class, 'characterOptions'])->name('print.character.options');
Route::get('print/character/{character}/sheet', [PrintController::class, 'characterSheet'])->name('print.character.sheet');
Route::get('print/character/{character}/pdf', [PrintController::class, 'characterPdf'])->name('print.character.pdf');

// A built deck carries its whole build in the query string.
Route::get('print/deck', [PrintController::class, 'deckOptions'])->name('print.deck.options');
Route::get('print/deck/sheet', [PrintController::class, 'deckSheet'])->name('print.deck.sheet');
Route::get('print/deck/pdf', [PrintController::class, 'deckPdf'])->name('print.deck.pdf');

Route::get('print/domain/{domain}', [PrintController::class, 'domainOptions'])->name('print.domain.options');
Route::get('print/domain/{domain}/sheet', [PrintController::class, 'domainSheet'])->name('print.domain.sheet');
Route::get('print/domain/{domain}/pdf', [PrintController::class, 'domainPdf'])->name('print.domain.pdf');

Route::get('print/module/{module}', [PrintController::class, 'moduleOptions'])->name('print.module.options');
Route::get('print/module/{module}/sheet', [PrintController::class, 'moduleSheet'])->name('print.module.sheet');
Route::get('print/module/{module}/pdf', [PrintController::class, 'modulePdf'])->name('print.module.pdf');

Route::get('print/{scenario}', [PrintController::class, 'options'])->name('print.options');
Route::get('print/{scenario}/sheet', [PrintController::class, 'sheet'])->name('print.sheet');
Route::get('print/{scenario}/pdf', [PrintController::class, 'pdf'])->name('print.pdf');
