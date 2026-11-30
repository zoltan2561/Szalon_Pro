<a class="showroom-brand" href="{{ $demoGuestHomeUrl }}">
    <span class="showroom-monogram" aria-hidden="true">{{ ['salon' => 'LM', 'barber' => 'SB', 'nails' => 'KM'][$brand['theme']] }}</span>
    <span>{{ __('showroom.'.$brand['theme'].'_name') }}</span>
</a>
