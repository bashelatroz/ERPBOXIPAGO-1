<section class="panel">
    @if ($productError)
        <div class="feedback feedback-error">
            {{ $productError }}
        </div>
    @endif

    <div class="machines-layout products-layout">
        <article class="table-card">
            <div class="table-card-header table-card-header-compact">
                <strong>LISTADO DE PRODUCTOS</strong>
                <span>
                    Pagina {{ $productPaginator?->currentPage() ?? 1 }} de {{ $productPaginator?->lastPage() ?? 1 }}
                    | {{ count($productItems) }} en pantalla
                </span>
            </div>

            <div class="table-responsive">
                <table class="machines-table products-table">
                    <thead>
                        <tr>
                            @foreach ($productColumns as $column)
                                <th>{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($productItems as $product)
                            <tr>
                                @foreach (array_keys($productColumns) as $columnKey)
                                    <td class="{{ $columnKey === 'tcDetalle' ? 'product-detail-cell' : '' }} {{ $columnKey === 'tcImagen' ? 'product-image-cell' : '' }}">
                                        @if ($columnKey === 'tcImagen')
                                            @if (data_get($product, 'media.image_url'))
                                                <div class="product-table-image">
                                                    <img src="{{ data_get($product, 'media.image_url') }}" alt="Imagen de {{ data_get($product, 'summary.tcNombre', 'producto') }}" loading="lazy">
                                                </div>
                                            @else
                                                <div class="product-image-empty">SIN IMAGEN</div>
                                            @endif
                                        @else
                                            {{ data_get($product, 'summary.' . $columnKey, '') }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr class="empty-row">
                                <td colspan="{{ count($productColumns) }}">
                                    No hay productos disponibles para mostrar en este momento.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pagination-bar">
                <div class="pagination-links">
                    @php
                        $productLastPage = $productPaginator?->lastPage() ?? 1;
                        $productCurrentPage = $productPaginator?->currentPage() ?? 1;
                    @endphp

                    <a class="pagination-link {{ $productCurrentPage <= 1 ? 'disabled' : '' }}" href="{{ $productCurrentPage > 1 ? $productPaginator->url($productCurrentPage - 1) : '#' }}">ANT</a>

                    @for ($page = 1; $page <= $productLastPage; $page++)
                        @if ($page === $productCurrentPage)
                            <span class="pagination-current">{{ $page }}</span>
                        @else
                            <a class="pagination-link" href="{{ $productPaginator->url($page) }}">{{ $page }}</a>
                        @endif
                    @endfor

                    <a class="pagination-link {{ $productCurrentPage >= $productLastPage ? 'disabled' : '' }}" href="{{ $productCurrentPage < $productLastPage ? $productPaginator->url($productCurrentPage + 1) : '#' }}">SIG</a>
                </div>
            </div>
        </article>
    </div>
</section>