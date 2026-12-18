<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import CardPreview from '../../Components/CardPreview.vue';
import CardZoom from '../../Components/CardZoom.vue';
import Icon from '../../Components/Icon.vue';
import HirelingSummary from '../../Components/HirelingSummary.vue';
import { useCardZoom } from '../../useCardZoom';
import ScaledValue from '../../Components/ScaledValue.vue';

const props = defineProps({
    characters: { type: Array, default: () => [] },
    domains: { type: Array, default: () => [] },
    character: { type: Object, default: null },
    domain: { type: Object, default: null },
    pool: { type: Array, default: () => [] },
    take: { type: Object, default: () => ({}) },
    has_neutral_pool: { type: Boolean, default: false },
    signature: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({}) },
    warnings: { type: Array, default: () => [] },
    // Every saved deck, with who, which domain and how far through its picks.
    saved: { type: Array, default: () => [] },
    // The saved deck this build was opened from, its take already capped the
    // way the page caps one, so "changed" means the designer changed it.
    editing: { type: Object, default: null },
});

const page = usePage();
const nameError = computed(() => page.props.errors?.name ?? null);

// ---------------------------------------------------------------------------
// The take map, kept here so a stepper answers at once. The server still does
// the counting: a change is sent a moment later, and the page only takes the
// server's map back when nothing newer is waiting to go, so two quick clicks
// are two cards rather than one.
// ---------------------------------------------------------------------------
const take = ref({ ...props.take });
let pending = null;

watch(
    () => props.take,
    (fresh) => {
        if (pending === null) take.value = { ...fresh };
    },
);

const query = (overrides = {}) => ({
    deck: props.editing?.id ?? undefined,
    character: props.character?.slug ?? undefined,
    domain: props.domain?.slug ?? undefined,
    take: take.value,
    ...overrides,
});

const visit = (params, options = {}) => {
    clearTimeout(pending);
    pending = null;
    router.get('/decks', params, { preserveState: true, preserveScroll: true, replace: true, ...options });
};

const sendTake = () => {
    clearTimeout(pending);
    pending = setTimeout(() => {
        pending = null;
        visit(query());
    }, 250);
};

const takenOf = (card) => take.value[card.slug] ?? 0;

const setTake = (card, count) => {
    // card.limit is the pool's print run, or the copy cap when that is tighter.
    const next = Math.max(0, Math.min(count, card.limit));
    const map = { ...take.value };

    if (next === 0) delete map[card.slug];
    else map[card.slug] = next;

    take.value = map;
    sendTake();
};

const takenTotal = computed(() => Object.values(take.value).reduce((sum, n) => sum + Number(n), 0));
const slotsLeft = computed(() => (props.stats.rule?.domain ?? 0) - takenTotal.value);
const takenCards = computed(() => props.pool.filter((card) => takenOf(card) > 0));

const fillRest = () => {
    // A starting point to edit, not a recommendation: what is already taken
    // stays, and the rest of the slots fill in pool order.
    const map = { ...take.value };
    let left = slotsLeft.value;

    for (const card of props.pool) {
        if (left <= 0) break;
        const room = card.limit - (map[card.slug] ?? 0);
        if (room <= 0) continue;
        const n = Math.min(room, left);
        map[card.slug] = (map[card.slug] ?? 0) + n;
        left -= n;
    }

    take.value = map;
    sendTake();
};

const clearTake = () => {
    if (!confirm(`Put back all ${takenTotal.value} cards taken?`)) return;
    take.value = {};
    sendTake();
};

// ---------------------------------------------------------------------------
// Picking the two halves. Clicking the one already picked does nothing: it
// used to unpick it, and for a domain that threw every card taken away.
// ---------------------------------------------------------------------------
const pickCharacter = (slug) => {
    if (slug === props.character?.slug) return;
    visit(query({ character: slug }));
};

const pickDomain = (slug) => {
    if (slug === props.domain?.slug) return;
    // The cards of one domain mean nothing in another, so the picks go.
    if (takenTotal.value > 0 && !confirm(`Switching domain puts back the ${takenTotal.value} cards taken from ${props.domain?.name}. Switch?`)) return;
    visit(query({ domain: slug, take: {} }));
};

// ---------------------------------------------------------------------------
// The saved deck: which one is open, whether it has changed, saving it.
// ---------------------------------------------------------------------------
const sameTake = (a, b) => {
    const keys = new Set([...Object.keys(a ?? {}), ...Object.keys(b ?? {})]);
    for (const key of keys) if (Number(a?.[key] ?? 0) !== Number(b?.[key] ?? 0)) return false;
    return true;
};

const suggestedName = computed(() =>
    [props.character?.name, props.domain?.name].filter(Boolean).join(' / '),
);

const deckName = ref(props.editing?.name ?? '');
watch(
    () => props.editing?.id,
    () => {
        deckName.value = props.editing?.name ?? '';
    },
);

const hasBuild = computed(() => Boolean(props.character || props.domain));

const changed = computed(() => {
    const e = props.editing;
    if (!e) return false;

    return (
        e.character !== (props.character?.slug ?? null)
        || e.domain !== (props.domain?.slug ?? null)
        || !sameTake(e.take, take.value)
        || deckName.value.trim() !== e.name
    );
});

const saving = ref(false);
const finished = { preserveScroll: true, onFinish: () => (saving.value = false) };
const body = (name) => ({ ...query(), deck: undefined, name });

const save = () => {
    const name = deckName.value.trim() || suggestedName.value;
    if (!name) return;

    if (props.editing) {
        saving.value = true;
        router.put(`/saved-decks/${props.editing.id}`, body(name), finished);
        return;
    }

    // Saving a new deck under a name already used replaces that deck.
    if (props.saved.some((d) => d.name === name) && !confirm(`A saved deck is already called "${name}". Replace it?`)) return;

    saving.value = true;
    router.post('/saved-decks', body(name), finished);
};

const saveAsNew = () => {
    const base = deckName.value.trim() || suggestedName.value || 'Deck';
    const names = new Set(props.saved.map((d) => d.name));
    let name = `${base} copy`;
    for (let n = 2; names.has(name); n++) name = `${base} copy ${n}`;

    saving.value = true;
    router.post('/saved-decks', body(name), finished);
};

const confirmLeave = () => !changed.value || confirm(`"${props.editing.name}" has unsaved changes. Leave them?`);

const openDeck = (deck) => {
    if (deck.id === props.editing?.id) return;
    if (!confirmLeave()) return;

    visit(
        { deck: deck.id, character: deck.build.character ?? undefined, domain: deck.build.domain ?? undefined, take: deck.build.take ?? {} },
        { replace: false, preserveScroll: false },
    );
};

const newDeck = () => {
    if (!confirmLeave()) return;
    visit({}, { replace: false, preserveScroll: false });
};

const revert = () => {
    const e = props.editing;
    deckName.value = e.name;
    visit({ deck: e.id, character: e.character ?? undefined, domain: e.domain ?? undefined, take: e.take });
};

const deleteSaved = (deck) => {
    if (!confirm(`Delete the saved deck "${deck.name}"? The build stays on this page until you leave it.`)) return;
    router.delete(`/saved-decks/${deck.id}`, { preserveScroll: true });
};

// Leaving the page with an open deck changed: ask before it goes.
let stopListening = null;
const beforeUnload = (event) => {
    if (changed.value) event.preventDefault();
};

onMounted(() => {
    window.addEventListener('beforeunload', beforeUnload);
    stopListening = router.on('before', (event) => {
        const url = event.detail.visit.url;
        if (url.pathname === '/decks' || url.pathname.startsWith('/saved-decks')) return;
        if (!confirmLeave()) event.preventDefault();
    });
});

onBeforeUnmount(() => {
    clearTimeout(pending);
    window.removeEventListener('beforeunload', beforeUnload);
    stopListening?.();
});

// ---------------------------------------------------------------------------
// The pool on screen.
// ---------------------------------------------------------------------------
const show = ref('all');
const shownPool = computed(() => {
    if (show.value === 'taken') return props.pool.filter((card) => takenOf(card) > 0);
    if (show.value === 'left') return props.pool.filter((card) => takenOf(card) < card.limit);
    return props.pool;
});

const maxOmen = computed(() => Math.max(1, ...(props.stats.omen_curve ?? []).map((b) => b.count)));
const maxGold = computed(() => Math.max(1, ...(props.stats.gold_curve ?? []).map((b) => b.count)));

const printHref = computed(() => {
    const parts = [`character=${props.character?.slug ?? ''}`, `domain=${props.domain?.slug ?? ''}`];
    for (const [slug, n] of Object.entries(take.value)) parts.push(`take[${slug}]=${n}`);
    return `/print/deck?${parts.join('&')}`;
});

const entries = (object) => Object.entries(object ?? {});

const zoom = useCardZoom('player');
</script>

<template>
    <Head :title="editing ? `${editing.name} · Deck builder` : 'Deck builder'" />

    <PageHeader
        title="Deck builder"
        subtitle="A deck is a character plus a domain. Pick both, then take the domain cards this deck carries."
    >
        <template #actions>
            <a v-if="hasBuild" :href="printHref" class="btn-ghost"><Icon name="print" /> Print this deck</a>
        </template>
    </PageHeader>

    <div class="grid gap-8 px-6 py-6 xl:grid-cols-[20rem,minmax(0,1fr)]">
        <aside class="space-y-5">
            <!-- Saved decks: one list, click to open, the open one marked -->
            <div class="rounded-lg border border-stone-300 bg-white p-4">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <h2 class="font-serif text-base font-semibold">Decks</h2>
                    <button type="button" class="btn-ghost text-xs" @click="newDeck">+ New deck</button>
                </div>

                <ul v-if="saved.length" class="space-y-1">
                    <li v-for="deck in saved" :key="deck.id">
                        <button
                            type="button"
                            class="deck-row"
                            :class="{ 'deck-row-on': editing?.id === deck.id }"
                            @click="openDeck(deck)"
                        >
                            <span class="min-w-0">
                                <span class="block truncate font-medium">
                                    {{ deck.name }}
                                    <span v-if="editing?.id === deck.id && changed" class="text-amber-700" title="Unsaved changes">•</span>
                                </span>
                                <span class="block truncate text-xs text-stone-500">
                                    {{ deck.character_name ?? (deck.build.character ? `${deck.build.character}?` : 'no character') }}
                                    · {{ deck.domain_name ?? (deck.build.domain ? `${deck.build.domain}?` : 'no domain') }}
                                </span>
                            </span>
                            <span
                                class="shrink-0 text-xs tabular-nums"
                                :class="deck.taken === deck.domain_rule ? 'text-stone-500' : 'text-amber-700'"
                            >
                                {{ deck.taken }}/{{ deck.domain_rule }}
                            </span>
                        </button>
                    </li>
                </ul>
                <p v-else class="text-sm text-stone-600">
                    None saved yet. Build one, name it and save it to keep it — and to sit it down at the playtest table.
                </p>
            </div>

            <!-- 1. The character -->
            <div class="rounded-lg border border-stone-300 bg-white p-4">
                <h2 class="mb-1 flex items-center gap-2 font-serif text-base font-semibold">
                    <Icon name="character" class="text-stone-500" /> Character
                </h2>
                <p class="mb-3 text-xs text-stone-600">Brings {{ stats.rule?.signature ?? 20 }} signature cards.</p>

                <div v-if="characters.length" class="flex flex-wrap gap-1.5">
                    <button
                        v-for="option in characters"
                        :key="option.slug"
                        type="button"
                        class="pick"
                        :class="{ 'pick-on': character?.slug === option.slug }"
                        :title="`${option.signature_count} signature cards`"
                        @click="pickCharacter(option.slug)"
                    >
                        {{ option.name }}
                    </button>
                </div>
                <p v-else class="text-sm text-stone-600">
                    No characters yet. <Link href="/characters/create" class="underline">Make one.</Link>
                </p>
            </div>

            <!-- 2. The domain -->
            <div class="rounded-lg border border-stone-300 bg-white p-4">
                <h2 class="mb-1 flex items-center gap-2 font-serif text-base font-semibold">
                    <Icon name="domain" class="text-stone-500" /> Domain
                </h2>
                <p class="mb-3 text-xs text-stone-600">
                    Any domain goes with any character. {{ stats.rule?.domain ?? 20 }} of its cards join the deck.
                </p>

                <div v-if="domains.length" class="flex flex-wrap gap-1.5">
                    <button
                        v-for="option in domains"
                        :key="option.slug"
                        type="button"
                        class="pick"
                        :class="{ 'pick-on': domain?.slug === option.slug }"
                        :title="`${option.pool_size} cards in the pool`"
                        @click="pickDomain(option.slug)"
                    >
                        <Icon :name="option.is_neutral ? 'neutral' : 'domain'" class="opacity-60" />
                        {{ option.name }}
                        <span class="text-xs opacity-60">{{ option.pool_size }}</span>
                    </button>
                </div>
                <p v-else class="text-sm text-stone-600">
                    No domains yet. <Link href="/domains/create" class="underline">Make one.</Link>
                </p>
            </div>

            <!-- 3. What it adds up to, and the domain half as a list -->
            <div v-if="hasBuild" class="rounded-lg border border-stone-300 bg-white p-4">
                <h2 class="mb-2 font-serif text-base font-semibold">This deck</h2>
                <dl class="space-y-1 text-sm text-stone-700">
                    <div class="flex justify-between">
                        <dt>Signature</dt>
                        <dd :class="stats.signature_total === stats.rule?.signature ? '' : 'font-semibold text-amber-800'">
                            {{ stats.signature_total }} / {{ stats.rule?.signature }}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt>Domain</dt>
                        <dd :class="takenTotal === stats.rule?.domain ? '' : 'font-semibold text-amber-800'">
                            {{ takenTotal }} / {{ stats.rule?.domain }}
                        </dd>
                    </div>
                    <div class="flex justify-between border-t border-stone-200 pt-1 font-semibold">
                        <dt>Deck</dt>
                        <dd>{{ (stats.signature_total ?? 0) + takenTotal }} / {{ stats.deck_rule }}</dd>
                    </div>
                    <div class="flex justify-between text-stone-600">
                        <dt>Outside the deck</dt>
                        <dd>{{ stats.kit_total }} kit · {{ stats.upgrade_total }} upgrades</dd>
                    </div>
                </dl>

                <template v-if="domain">
                    <h3 class="mb-1 mt-4 text-xs font-semibold uppercase tracking-wide text-stone-500">Taken from the pool</h3>
                    <ul v-if="takenCards.length" class="divide-y divide-stone-100 text-sm">
                        <li v-for="(card, index) in takenCards" :key="card.id" class="flex items-center gap-1.5 py-1">
                            <Icon :name="card.type" class="shrink-0 text-stone-400" />
                            <button
                                type="button"
                                class="min-w-0 flex-1 truncate text-left hover:underline"
                                @click="zoom.open(takenCards, index, 'player')"
                            >
                                {{ card.name }}
                            </button>
                            <button type="button" class="step" @click="setTake(card, takenOf(card) - 1)">−</button>
                            <span class="w-5 text-center tabular-nums">{{ takenOf(card) }}</span>
                            <button type="button" class="step" :disabled="takenOf(card) >= card.limit" @click="setTake(card, takenOf(card) + 1)">+</button>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-stone-500">Nothing taken yet.</p>
                </template>
            </div>
        </aside>

        <div class="min-w-0 space-y-8">
            <!-- The deck being edited: its name, whether it is saved, and what
                 to do about it. Sticks to the top while the pool scrolls. -->
            <section
                v-if="hasBuild || editing"
                class="sticky top-0 z-10 rounded-lg border bg-white/95 px-4 py-3 shadow-sm backdrop-blur"
                :class="changed ? 'border-amber-400' : 'border-stone-300'"
            >
                <div class="flex flex-wrap items-center gap-3">
                    <div class="min-w-[14rem] flex-1">
                        <input
                            v-model="deckName"
                            type="text"
                            class="field w-full font-serif text-lg font-semibold"
                            :placeholder="suggestedName || 'Name this deck'"
                            aria-label="Deck name"
                            @keydown.enter.prevent="save"
                        >
                        <p v-if="nameError" class="field-error">{{ nameError }}</p>
                    </div>

                    <span class="text-sm" :class="editing ? (changed ? 'text-amber-800' : 'text-emerald-700') : 'text-stone-500'">
                        <template v-if="!editing">Not saved</template>
                        <template v-else-if="changed">Unsaved changes</template>
                        <template v-else>Saved</template>
                    </span>

                    <span
                        v-if="domain"
                        class="rounded-full px-2.5 py-0.5 text-sm tabular-nums"
                        :class="slotsLeft === 0 ? 'bg-stone-100 text-stone-700' : 'bg-amber-100 text-amber-900'"
                    >
                        <template v-if="slotsLeft > 0">{{ slotsLeft }} to pick</template>
                        <template v-else-if="slotsLeft < 0">{{ -slotsLeft }} too many</template>
                        <template v-else>{{ takenTotal }} / {{ stats.rule?.domain }} picked</template>
                    </span>

                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="btn-primary"
                            :disabled="saving || (editing && !changed) || (!deckName.trim() && !suggestedName)"
                            @click="save"
                        >
                            {{ editing ? 'Save' : 'Save deck' }}
                        </button>
                        <template v-if="editing">
                            <button type="button" class="btn-ghost" :disabled="saving" @click="saveAsNew">Save as new</button>
                            <button type="button" class="btn-ghost" :disabled="!changed" @click="revert">Revert</button>
                            <button type="button" class="btn-ghost hover:text-red-700" @click="deleteSaved(editing)">Delete</button>
                        </template>
                    </div>
                </div>
            </section>

            <section
                v-if="warnings.length"
                class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900"
            >
                <h2 class="flex items-center gap-2 font-serif text-base font-semibold">
                    <Icon name="warning" /> Worth a look
                </h2>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li v-for="warning in warnings" :key="warning">{{ warning }}</li>
                </ul>
                <p class="mt-2 text-xs text-amber-800">
                    These are reported, not corrected. Whether the cards are wrong or the rule is, is yours to decide.
                </p>
            </section>

            <p v-if="!character || !domain" class="rounded border border-dashed border-stone-300 p-8 text-center text-sm text-stone-600">
                <span v-if="!character && !domain">
                    Pick a character and a domain to start a deck<span v-if="saved.length">, or open a saved one</span>.
                </span>
                <span v-else-if="!character">Now pick a character.</span>
                <span v-else>Now pick a domain — any of them will do.</span>
            </p>

            <template v-else>
                <!-- Picking the domain half -->
                <section>
                    <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                        <div>
                            <h2 class="font-serif text-lg font-semibold">
                                Take from {{ domain.name }}<span v-if="has_neutral_pool"> and the colourless pool</span>
                            </h2>
                            <p class="text-sm text-stone-600">
                                {{ stats.pool_left }} of {{ stats.pool_total }} left in the pool
                                <span v-if="stats.max_copies"> · at most {{ stats.max_copies }} of any one card</span>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="segmented" role="group" aria-label="Show">
                                <button type="button" :class="{ on: show === 'all' }" @click="show = 'all'">All {{ pool.length }}</button>
                                <button type="button" :class="{ on: show === 'taken' }" @click="show = 'taken'">In deck {{ takenCards.length }}</button>
                                <button type="button" :class="{ on: show === 'left' }" @click="show = 'left'">Still to take</button>
                            </div>
                            <button type="button" class="btn-ghost" :disabled="slotsLeft <= 0" @click="fillRest">Fill the rest</button>
                            <button type="button" class="btn-ghost" :disabled="!takenTotal" @click="clearTake">Clear</button>
                        </div>
                    </div>

                    <div v-if="shownPool.length" class="flex flex-wrap gap-4">
                        <div v-for="(card, index) in shownPool" :key="card.id" class="w-[200px]">
                            <button
                                type="button"
                                class="card-button relative"
                                :class="{ 'opacity-45': !takenOf(card) }"
                                @click="zoom.open(shownPool, index, 'player')"
                            >
                                <CardPreview :card="card" kind="player" />
                                <span v-if="takenOf(card)" class="taken-badge">×{{ takenOf(card) }}</span>
                            </button>

                            <div class="mt-1 flex items-center gap-2 text-xs text-stone-700">
                                <button type="button" class="step" :disabled="!takenOf(card)" @click="setTake(card, takenOf(card) - 1)">−</button>
                                <span class="font-medium tabular-nums" :title="card.limit < card.qty ? `The pool prints ${card.qty}; a deck takes at most ${card.limit}.` : null">
                                    {{ takenOf(card) }} of {{ card.limit }}
                                </span>
                                <button type="button" class="step" :disabled="takenOf(card) >= card.limit" @click="setTake(card, takenOf(card) + 1)">+</button>
                                <Link :href="`/player-cards/${card.id}/edit`" class="ml-auto underline hover:text-stone-900">
                                    <Icon name="edit" /> Edit
                                </Link>
                            </div>
                        </div>
                    </div>

                    <p v-else-if="pool.length" class="rounded border border-dashed border-stone-300 p-6 text-center text-sm text-stone-600">
                        <template v-if="show === 'taken'">Nothing taken yet.</template>
                        <template v-else>Every card is taken as many times as it can be.</template>
                    </p>

                    <p v-else class="rounded border border-dashed border-stone-300 p-6 text-center text-sm text-stone-600">
                        {{ domain.name }} has no cards in its pool yet.
                        <Link :href="`/domains/${domain.slug}`" class="underline">Add some.</Link>
                    </p>
                </section>

                <!-- The curves across the whole 40, which is what a player draws from -->
                <section class="grid gap-4 lg:grid-cols-3">
                    <div class="rounded-lg border border-stone-300 bg-white p-4">
                        <h2 class="mb-2 font-serif text-base font-semibold">Omen icons</h2>
                        <p class="mb-2 text-xs text-stone-600">Across the whole deck, both halves together.</p>
                        <ul class="space-y-1 text-sm">
                            <li v-for="bucket in stats.omen_curve" :key="bucket.value" class="flex items-center gap-2">
                                <span class="flex w-12 shrink-0 items-center gap-1 text-stone-600">{{ bucket.value }} <Icon name="omen" /></span>
                                <span class="h-3 rounded bg-stone-800 transition-all" :style="{ width: `${(bucket.count / maxOmen) * 100}px` }" />
                                <span class="text-stone-600">{{ bucket.count }}</span>
                            </li>
                            <li v-if="!stats.omen_curve?.length" class="text-stone-500">Nothing in the deck yet.</li>
                        </ul>
                    </div>

                    <div class="rounded-lg border border-stone-300 bg-white p-4">
                        <h2 class="mb-2 font-serif text-base font-semibold">Gold cost</h2>
                        <p class="mb-2 text-xs text-stone-600">
                            Against the <ScaledValue :value="character.gold_per_round" :equation="character.gold_per_round_equation" /> a round this character generates.
                        </p>
                        <ul class="space-y-1 text-sm">
                            <li v-for="bucket in stats.gold_curve" :key="bucket.value" class="flex items-center gap-2">
                                <span class="flex w-12 shrink-0 items-center gap-1 text-stone-600">{{ bucket.value }} <Icon name="gold" /></span>
                                <span class="h-3 rounded bg-amber-700 transition-all" :style="{ width: `${(bucket.count / maxGold) * 100}px` }" />
                                <span class="text-stone-600">{{ bucket.count }}</span>
                            </li>
                            <li v-if="!stats.gold_curve?.length" class="text-stone-500">Nothing in the deck yet.</li>
                        </ul>
                    </div>

                    <div class="rounded-lg border border-stone-300 bg-white p-4">
                        <h2 class="mb-2 font-serif text-base font-semibold">Types and keywords</h2>
                        <p class="text-sm text-stone-700">
                            <span v-for="([type, count], i) in entries(stats.types)" :key="type">
                                <span v-if="i"> · </span>{{ count }} {{ type }}
                            </span>
                            <span v-if="!entries(stats.types).length" class="text-stone-500">Nothing in the deck yet.</span>
                        </p>
                        <HirelingSummary :hirelings="stats.hirelings" />
                        <p class="mt-2 text-sm text-stone-700">
                            <span v-for="([word, count], i) in entries(stats.keywords)" :key="word">
                                <span v-if="i"> · </span>{{ word }} ×{{ count }}
                            </span>
                            <span v-if="!entries(stats.keywords).length" class="text-stone-500">No keywords.</span>
                        </p>
                        <p class="mt-2 text-sm text-stone-600">
                            {{ stats.start_zones?.deck ?? 0 }} start in the deck · {{ stats.start_zones?.shop ?? 0 }} in the shop
                        </p>
                    </div>
                </section>

                <!-- The character's half, listed: it is already drawn on its own page -->
                <section>
                    <h2 class="mb-1 font-serif text-lg font-semibold">{{ character.name }} brings</h2>
                    <p class="mb-3 text-sm text-stone-600">
                        The signature half, plus a kit and upgrades that sit outside the deck.
                        <Link :href="`/characters/${character.slug}`" class="underline">See the cards.</Link>
                    </p>

                    <ul class="grid gap-x-6 rounded-lg border border-stone-300 bg-white p-4 text-sm text-stone-700 sm:grid-cols-2 lg:grid-cols-3">
                        <li v-for="card in signature" :key="card.id" class="flex items-center gap-2 py-0.5">
                            <span v-if="card.qty > 1" class="text-stone-500">×{{ card.qty }}</span>
                            <Icon :name="card.type" class="text-stone-400" />
                            <span class="min-w-0 truncate">{{ card.name }}</span>
                            <span class="ml-auto shrink-0 text-xs text-stone-500">
                                {{ card.gold_cost }}<Icon name="gold" />
                                <span v-if="card.omen_icons"> · {{ card.omen_icons }}<Icon name="omen" /></span>
                            </span>
                        </li>
                        <li v-if="!signature.length" class="text-stone-500">No signature cards yet.</li>
                    </ul>
                </section>
            </template>
        </div>
    </div>

    <CardZoom
        v-if="zoom.card"
        :card="zoom.card"
        kind="player"
        :position="zoom.position"
        :total="zoom.total"
        :edit-href="`/player-cards/${zoom.card.id}/edit`"
        :caption="zoom.card.name"
        @close="zoom.close()"
        @step="zoom.step($event)"
    />
</template>

<style scoped>
.deck-row {
    display: flex;
    width: 100%;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    border-radius: 0.375rem;
    border: 1px solid transparent;
    padding: 0.375rem 0.5rem;
    text-align: left;
    font-size: 0.875rem;
}
.deck-row:hover {
    background: rgb(250 250 249);
    border-color: rgb(231 229 228);
}
.deck-row-on,
.deck-row-on:hover {
    border-color: rgb(180 83 9);
    background: rgb(254 243 199);
    color: rgb(120 53 15);
}
.pick {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    border-radius: 9999px;
    border: 1px solid rgb(214 211 209);
    padding: 0.25rem 0.75rem;
    font-size: 0.875rem;
}
.pick:hover {
    border-color: rgb(168 162 158);
    background: rgb(250 250 249);
}
.pick-on,
.pick-on:hover {
    border-color: rgb(180 83 9);
    background: rgb(254 243 199);
    color: rgb(120 53 15);
    cursor: default;
}
.step {
    width: 1.5rem;
    border-radius: 0.25rem;
    border: 1px solid rgb(214 211 209);
    line-height: 1.25rem;
}
.step:hover:not(:disabled) {
    border-color: rgb(120 113 108);
    background: rgb(245 245 244);
}
.step:disabled {
    opacity: 0.4;
}
.segmented {
    display: inline-flex;
    overflow: hidden;
    border-radius: 0.375rem;
    border: 1px solid rgb(214 211 209);
    font-size: 0.8125rem;
}
.segmented button {
    padding: 0.3rem 0.65rem;
}
.segmented button + button {
    border-left: 1px solid rgb(214 211 209);
}
.segmented button.on {
    background: rgb(41 37 36);
    color: white;
}
.taken-badge {
    position: absolute;
    top: -0.4rem;
    right: -0.4rem;
    border-radius: 9999px;
    background: rgb(180 83 9);
    padding: 0.05rem 0.45rem;
    font-size: 0.75rem;
    font-weight: 600;
    color: white;
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.2);
}
</style>
