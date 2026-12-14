<div class="page-notices" data-page-notices>
    @foreach(['success', 'error', 'danger', 'warning', 'info', 'status'] as $kind)
        @php($notice = session($kind))
        @if($notice && !($kind === 'success' && session('logout_notice')))
            <div class="alert alert-{{ $kind === 'error' ? 'danger' : ($kind === 'status' ? 'info' : $kind) }}" data-alert role="{{ in_array($kind, ['error', 'danger', 'warning'], true) ? 'alert' : 'status' }}">
                <span @if(is_array($notice)) data-ar="{{ $notice['ar'] ?? '' }}" data-en="{{ $notice['en'] ?? '' }}" @endif>{{ is_array($notice) ? ($notice['ar'] ?? $notice['en'] ?? '') : $notice }}</span>
                <button type="button" data-dismiss aria-label="إغلاق" data-aria-label-ar="إغلاق" data-aria-label-en="Close">×</button>
            </div>
        @endif
    @endforeach
    @if($errors->any() && !(request()->routeIs('driver.page') && request()->route('page')==='availability') && !request()->routeIs('driver.availability.update'))
        <div class="alert alert-danger" data-alert role="alert">@include('pricing.message',['message'=>$errors->first()])<button type="button" data-dismiss aria-label="إغلاق" data-aria-label-ar="إغلاق" data-aria-label-en="Close">×</button></div>
    @endif
</div>
