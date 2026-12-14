@php
    $uploaded = $driver->id_document_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($driver->id_document_path);
    $state = !$uploaded ? 'missing' : match ($driver->verification_status) {
        'approved' => 'verified',
        'rejected' => 'rejected',
        default => 'pending',
    };
    $labels = ['missing' => ['مفقود', 'Missing'], 'verified' => ['موثّق', 'Verified'], 'rejected' => ['يتطلب إعادة الرفع', 'Resubmission required'], 'pending' => ['قيد المراجعة', 'Under review']];
@endphp
<section class="driver-card vehicle-documents">
    <header class="vehicle-documents-header"><i data-lucide="shield" aria-hidden="true"></i><span><h2 data-ar="وثيقة الهوية" data-en="ID Document">وثيقة الهوية</h2><p data-ar="ارفع وثيقة الهوية وأدرها. وثيقة الهوية مطلوبة للتحقق." data-en="Upload and manage your ID document. Your ID document is required for verification.">ارفع وثيقة الهوية وأدرها. وثيقة الهوية مطلوبة للتحقق.</p></span></header>
    @if($driver->verification_status === 'rejected' && $driver->verification_note)
        <div class="vehicle-doc-alert"><i data-lucide="circle-alert" aria-hidden="true"></i><span><strong data-ar="ملاحظة الإدارة" data-en="Administrator note">ملاحظة الإدارة</strong><small dir="auto">{{ $driver->verification_note }}</small></span></div>
    @endif
    <div class="vehicle-document-list"><div class="vehicle-document-row">
        <span class="vehicle-document-icon"><i data-lucide="file-text" aria-hidden="true"></i></span>
        <div class="vehicle-document-copy"><div><strong data-ar="وثيقة الهوية" data-en="ID Document">وثيقة الهوية</strong><em data-ar="مطلوب" data-en="Required">مطلوب</em></div><p data-ar="ارفع نسخة واضحة من وثيقة الهوية." data-en="Upload a clear copy of your ID document.">ارفع نسخة واضحة من وثيقة الهوية.</p><small data-ar="الصيغ المقبولة: PDF وJPG وPNG | الحجم الأقصى: 5 ميجابايت" data-en="Accepted formats: PDF, JPG, PNG | Max size: 5 MB">الصيغ المقبولة: PDF وJPG وPNG | الحجم الأقصى: 5 ميجابايت</small></div>
        <div class="vehicle-document-actions">
            <span class="vehicle-document-status {{ $state === 'rejected' ? 'missing' : $state }}"><i data-lucide="{{ $state === 'verified' ? 'circle-check' : ($state === 'pending' ? 'clock-3' : 'circle-alert') }}" aria-hidden="true"></i><span data-ar="{{ $labels[$state][0] }}" data-en="{{ $labels[$state][1] }}">{{ $labels[$state][0] }}</span></span>
            <form method="POST" action="{{ route('driver.profile.document.upload') }}" enctype="multipart/form-data" data-document-upload>@csrf<input id="profile-id-document" type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required hidden><label for="profile-id-document"><i data-lucide="upload" aria-hidden="true"></i><span data-ar="{{ $uploaded ? 'استبدال المستند' : 'رفع المستند' }}" data-en="{{ $uploaded ? 'Replace Document' : 'Upload Document' }}">{{ $uploaded ? 'استبدال المستند' : 'رفع المستند' }}</span></label></form>
            @if($uploaded)<a href="{{ route('driver.profile.document.show') }}" target="_blank" rel="noopener" data-ar="عرض المستند" data-en="View document">عرض المستند</a>@endif
        </div>
    </div></div>
    @error('document')<p class="vehicle-form-error" role="alert">{{ $message }}</p>@enderror
</section>
