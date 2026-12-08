@if(config('salon.support_email') || config('salon.support_phone'))
    <p class="support-contact"><strong>{{ __('operations.support') }}</strong>
        @if($email = config('salon.support_email')) <a href="mailto:{{ $email }}">{{ $email }}</a>@endif
        @if($phone = config('salon.support_phone')) <a href="tel:{{ preg_replace('/[^+0-9]/', '', $phone) }}">{{ $phone }}</a>@endif
    </p>
@endif
