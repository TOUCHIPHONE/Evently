@if($paginator->hasPages())<nav class="pagination" aria-label="التنقل بين الصفحات">
@if($paginator->onFirstPage())<span class="disabled">السابق</span>@else<a href="{{ $paginator->previousPageUrl() }}">السابق</a>@endif
<span>صفحة {{ $paginator->currentPage() }} من {{ $paginator->lastPage() }}</span>
@if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">التالي</a>@else<span class="disabled">التالي</span>@endif
</nav>@endif
