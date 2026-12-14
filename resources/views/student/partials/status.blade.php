@php
$status = $status ?: 'pending';
$statusAr = ['active'=>'نشط','accepted'=>'مقبول','completed'=>'مكتمل','paid'=>'مدفوع','pending'=>'قيد الانتظار','unpaid'=>'غير مدفوع','cancelled'=>'ملغى','rejected'=>'مرفوض'];
$tone = match($status) { 'active','accepted','paid'=>'success', 'completed'=>'completed', 'unpaid','cancelled','rejected'=>'danger', default=>'warning' };
@endphp
<span class="status-badge {{ $tone }}"><i data-lucide="{{ in_array($status,['pending']) ? 'clock' : (in_array($status,['unpaid','cancelled','rejected']) ? 'circle-x' : 'circle-check') }}"></i><span data-ar="{{ $statusAr[$status] ?? $status }}" data-en="{{ ucfirst($status) }}">{{ $statusAr[$status] ?? $status }}</span></span>
