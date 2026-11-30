@if($demoViewer)
<x-admin-menu-group label="{{ __('workspace.a_bemutatoban') }}" :collapsible="$compactMenu ?? false" :expanded="true">
@foreach(['bookings.index'=>['list',__('workspace.foglalasok')],'services'=>['scissors',__('workspace.szolgaltatasok')],'staff'=>['users',__('workspace.csapat_es_munkarend')],'settings'=>['gear-six',__('workspace.beallitasok_es_arculat')]] as $key=>$item)
<a href="{{ route('admin.'.$key) }}" @if(request()->routeIs('admin.'.$key)) aria-current="page" @endif><x-icon :name="$item[0]" />{{ $item[1] }}</a>
@endforeach
@if($salon->featureEnabled('statistics'))<a href="{{ route('admin.statistics.index') }}" @if(request()->routeIs('admin.statistics.*')) aria-current="page" @endif><x-icon name="squares-four" />{{ __('workspace.statisztika') }}</a>@endif
@foreach(['google.index' => ['calendar-blank', __('workspace.google_naptar')], 'notifications' => ['envelope-simple', __('workspace.ertesitesek')], 'account' => ['user', __('workspace.fiok')]] as $key => $item)
<a class="menu-locked" href="{{ route('admin.'.$key) }}"><x-icon :name="$item[0]" /><span>{{ $item[1] }}</span><small class="menu-availability">{{ __('workspace.sajat_szalonnal') }}</small></a>
@endforeach
</x-admin-menu-group>
@else
<x-admin-menu-group label="{{ __('workspace.napi_mukodes') }}" :collapsible="$compactMenu ?? false" :expanded="true">
<a href="{{ route('admin.bookings.index') }}" @if(request()->routeIs('admin.bookings.*')) aria-current="page" @endif><x-icon name="list" />{{ __('workspace.foglalasok') }}</a>
<a href="{{ route('admin.leave.index') }}" @if(request()->routeIs('admin.leave.*')) aria-current="page" @endif><x-icon name="calendar-blank" />{{ __('workspace.szabadnapok') }}</a>
@if($salon->featureEnabled('waitlist'))
<a href="{{ route('admin.waitlist.index') }}" @if(request()->routeIs('admin.waitlist.*')) aria-current="page" @endif><x-icon name="list" />{{ __('workspace.varolista') }}</a>
@endif
@if(auth()->user()->role !== 'owner')<a href="{{ route('admin.google.index') }}" @if(request()->routeIs('admin.google.*')) aria-current="page" @endif><x-icon name="calendar-blank" />{{ __('workspace.sajat_google_naptar') }}</a>@endif
</x-admin-menu-group>
@if(auth()->user()->role === 'owner')
@if($salon->featureEnabled('billing') || $salon->featureEnabled('statistics') || $salon->featureEnabled('vouchers') || $salon->featureEnabled('sharing') || $salon->featureEnabled('passes') || $salon->featureEnabled('loyalty'))
<x-admin-menu-group label="{{ __('workspace.uzlet') }}" :collapsible="$compactMenu ?? false" :expanded="request()->routeIs('admin.billing.*', 'admin.statistics.*', 'admin.vouchers.*', 'admin.sharing.*', 'admin.benefits.*')">
@if($salon->featureEnabled('billing'))<a href="{{ route('admin.billing.index') }}" @if(request()->routeIs('admin.billing.*')) aria-current="page" @endif><x-icon name="list" />{{ __('workspace.bizonylatok') }}</a>@endif
@if($salon->featureEnabled('statistics'))<a href="{{ route('admin.statistics.index') }}" @if(request()->routeIs('admin.statistics.*')) aria-current="page" @endif><x-icon name="squares-four" />{{ __('workspace.statisztika') }}</a>@endif
@if($salon->featureEnabled('vouchers'))<a href="{{ route('admin.vouchers.index') }}" @if(request()->routeIs('admin.vouchers.*')) aria-current="page" @endif><x-icon name="sparkle" />{{ __('workspace.ajandekutalvanyok') }}</a>@endif
@if($salon->featureEnabled('sharing'))<a href="{{ route('admin.sharing.index') }}" @if(request()->routeIs('admin.sharing.*')) aria-current="page" @endif><x-icon name="arrow-up-right" />{{ __('workspace.megosztas') }}</a>@endif
@if($salon->featureEnabled('passes') || $salon->featureEnabled('loyalty'))
<a href="{{ route('admin.benefits.index') }}" @if(request()->routeIs('admin.benefits.*')) aria-current="page" @endif><x-icon name="sparkle" />{{ __('workspace.berletek_es_husegpontok') }}</a>
@endif
</x-admin-menu-group>
@endif
<x-admin-menu-group label="{{ __('workspace.beallitasok') }}" :collapsible="$compactMenu ?? false" :expanded="request()->routeIs('admin.services', 'admin.staff', 'admin.notifications', 'admin.modules.*', 'admin.settings', 'admin.account')">
@foreach(['services'=>['scissors',__('workspace.szolgaltatasok')],'staff'=>['user',__('workspace.munkatarsak_78845')],'notifications'=>['envelope-simple',__('workspace.ertesitesek')],'modules.index'=>['squares-four',__('labels.modulok')],'settings'=>['gear-six',__('workspace.beallitasok')],'account'=>['user',__('workspace.fiok')]] as $key=>$item)
<a href="{{ route('admin.'.$key) }}" @if(request()->routeIs('admin.'.$key)) aria-current="page" @endif><x-icon :name="$item[0]" />{{ $item[1] }}</a>
@endforeach
</x-admin-menu-group>
@endif
@endif
