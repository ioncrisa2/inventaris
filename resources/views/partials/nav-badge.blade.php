{{-- Badge menu owner (lihat App\Support\OwnerNavigationBadges). --}}
@if (! empty($badge))
    <span class="nav-badge nav-badge--{{ $badge['tone'] }}" aria-hidden="true">{{ $badge['label'] }}</span>
    <span class="visually-hidden">({{ $badge['sr'] }})</span>
@endif
