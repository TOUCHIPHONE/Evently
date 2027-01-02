@if($paginator->hasPages())<nav class="pagination" aria-label="{{ __('التنقل بين الصفحات') }}">
@if($paginator->onFirstPage())<span class="disabled">{{ __('السابق') }}</span>@else<a href="{{ $paginator->previousPageUrl() }}">{{ __('السابق') }}</a>@endif
<span>{{ __('صفحة') }} {{ $paginator->currentPage() }} {{ __('من') }} {{ $paginator->lastPage() }}</span>
@if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">{{ __('التالي') }}</a>@else<span class="disabled">{{ __('التالي') }}</span>@endif
</nav>@endif
