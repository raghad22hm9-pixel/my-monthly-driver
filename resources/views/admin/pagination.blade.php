<nav class="admin-pagination" aria-label="Pagination" data-admin-pagination>
<span data-ar="عرض {{ $records->firstItem()??0 }}–{{ $records->lastItem()??0 }} من {{ $records->total() }}" data-en="Showing {{ $records->firstItem()??0 }}–{{ $records->lastItem()??0 }} of {{ $records->total() }}">Showing {{ $records->firstItem()??0 }}–{{ $records->lastItem()??0 }} of {{ $records->total() }}</span>
@if($records->hasPages())<div>
@if($records->onFirstPage())<span class="admin-page-link is-disabled" aria-disabled="true" data-ar="السابق" data-en="Previous">Previous</span>@else<a class="admin-page-link" href="{{ $records->previousPageUrl() }}" rel="prev" data-ar="السابق" data-en="Previous">Previous</a>@endif
@php($near=min($records->currentPage(),$records->lastPage()))
@php($pages=collect([1,...range(max(1,$near-2),min($records->lastPage(),$near+2)),$records->lastPage()])->unique()->sort()->values())
@foreach($pages as $number)
@if($loop->index>0 && $number>$pages[$loop->index-1]+1)<span class="admin-page-ellipsis">…</span>@endif
@if($number===$records->currentPage())<span class="admin-page-link is-current" aria-current="page">{{ $number }}</span>@else<a class="admin-page-link" href="{{ $records->url($number) }}">{{ $number }}</a>@endif
@endforeach
@if($records->hasMorePages())<a class="admin-page-link" href="{{ $records->nextPageUrl() }}" rel="next" data-ar="التالي" data-en="Next">Next</a>@else<span class="admin-page-link is-disabled" aria-disabled="true" data-ar="التالي" data-en="Next">Next</span>@endif
</div>@endif
</nav>
