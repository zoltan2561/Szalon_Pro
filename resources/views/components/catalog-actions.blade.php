@if($item->exists)
<div class="actions catalog-actions" aria-label="{{ __('workspace.sorrend_es_allapot') }}">
    <form method="post" action="{{ route('admin.'.$type.'.move', $item) }}">@csrf<button class="button secondary small" name="direction" value="up" aria-label="{{ $item->name }} {{ __('workspace.feljebb') }}">{{ __('workspace.feljebb_d9221') }}</button></form>
    <form method="post" action="{{ route('admin.'.$type.'.move', $item) }}">@csrf<button class="button secondary small" name="direction" value="down" aria-label="{{ $item->name }} {{ __('workspace.lejjebb') }}">{{ __('workspace.lejjebb_50e09') }}</button></form>
    <form method="post" action="{{ route('admin.'.$type.'.archive', $item) }}">@csrf<input type="hidden" name="active" value="{{ $item->active ? 0 : 1 }}"><button class="button secondary small">{{ $item->active ? __('workspace.archivalas') : __('workspace.ujra_aktivalas') }}</button></form>
</div>
<details class="catalog-delete"><summary>{{ __('workspace.vegleges_torles') }}</summary><form method="post" action="{{ route('admin.'.$type.'.delete', $item) }}">@csrf @method('DELETE')<label class="check"><input type="checkbox" name="confirm" value="1" required><span>{{ __('workspace.veglegesen_torlom') }}</span></label><button class="button danger small">{{ __('workspace.torles') }}</button></form></details>
<p class="muted">{{ __('workspace.a_torles_csak_kapcsolodo_adatok_nelkul_lehetseges_az_archivalas_megorzi') }}</p>
@endif
