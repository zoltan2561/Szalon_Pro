@if($brand['logo'])
    <img class="brand-logo {{ $brand['custom_logo'] ? 'custom-logo' : 'default-logo' }}" src="{{ $brand['logo'] }}" alt="" width="44" height="44">
@else
    <span class="salon-monogram" aria-hidden="true">{{ $brand['monogram'] }}</span>
@endif
