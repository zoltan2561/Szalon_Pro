<a class="showroom-brand" href="{{ $demoGuestHomeUrl }}">
    <span class="showroom-monogram" aria-hidden="true">{{ ['salon' => 'RH', 'barber' => 'SB', 'nails' => 'LS'][$brand['theme']] }}</span>
    <span>{{ __('showroom.'.$brand['theme'].'_name') }}</span>
</a>
