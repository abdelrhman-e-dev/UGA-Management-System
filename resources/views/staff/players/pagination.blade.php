@if ($paginator->hasPages())
    <nav class="staff-pagination" aria-label="تصفح الصفحات">
        <div class="staff-pagination-summary">
            عرض {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} من {{ $paginator->total() }}
        </div>

        <div class="staff-pagination-links">
            @if ($paginator->onFirstPage())
                <span class="staff-pagination-link is-disabled" aria-disabled="true">السابق</span>
            @else
                <a class="staff-pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">السابق</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="staff-pagination-ellipsis">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="staff-pagination-link is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="staff-pagination-link" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="staff-pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next">التالي</a>
            @else
                <span class="staff-pagination-link is-disabled" aria-disabled="true">التالي</span>
            @endif
        </div>
    </nav>
@endif
