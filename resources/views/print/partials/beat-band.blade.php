{{-- A card a story beat brings in later is kept out of the deck or off the
     board at setup, so it says so across its whole foot rather than in a
     small tag beside the traits. Entity and board cards both carry it.
     Mirrors .card-beat-band in resources/js/Components/CardPreview.vue. --}}
@if (! empty($card['added_by_beat']))
    <div class="beat-band">{!! \App\Support\Icons::svg('beat') !!} Set aside &middot; Beat {{ $card['added_by_beat']['order'] }}</div>
@endif
