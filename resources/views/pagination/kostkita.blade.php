@if ($paginator->hasPages())
<nav class="pager" role="navigation" aria-label="Halaman">
  @if ($paginator->onFirstPage())
    <span class="pg disabled">‹</span>
  @else
    <a class="pg" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya">‹</a>
  @endif

  @foreach ($elements as $element)
    @if (is_string($element))
      <span class="pg dots">{{ $element }}</span>
    @endif
    @if (is_array($element))
      @foreach ($element as $page => $url)
        @if ($page == $paginator->currentPage())
          <span class="pg current" aria-current="page">{{ $page }}</span>
        @else
          <a class="pg" href="{{ $url }}">{{ $page }}</a>
        @endif
      @endforeach
    @endif
  @endforeach

  @if ($paginator->hasMorePages())
    <a class="pg" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya">›</a>
  @else
    <span class="pg disabled">›</span>
  @endif
</nav>
@endif
