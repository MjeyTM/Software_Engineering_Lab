@use('App\Support\Format')
@if($paginator->hasPages())
    <div class="panel-footer">
        <nav class="pagination" aria-label="صفحه‌بندی">
            @if($paginator->previousPageUrl()) <a class="button outline sm" href="{{ $paginator->previousPageUrl() }}">قبلی</a> @endif
            <span class="muted small">صفحه {{ Format::number($paginator->currentPage()) }}</span>
            @if($paginator->nextPageUrl()) <a class="button outline sm" href="{{ $paginator->nextPageUrl() }}">بعدی</a> @endif
        </nav>
    </div>
@endif
