<section class="panel">
    @if (session('product_status'))
        <div class="feedback feedback-success">
            {{ session('product_status') }}
        </div>
    @endif

    @if ($productError)
        <div class="feedback feedback-error">
            {{ $productError }}
        </div>
    @endif

    @if (session('product_error'))
        <div class="feedback feedback-error">
            {{ session('product_error') }}
        </div>
    @endif

    <div class="machines-layout products-layout">
        <article class="table-card">
            <div class="table-card-header table-card-header-compact">
                <strong>PRODUCTOS</strong>
            </div>

            <div class="table-responsive">
                <table class="machines-table products-table">
                    <thead>
                        <tr>
                            @foreach ($productColumns as $column)
                                <th class="{{ $loop->index === 1 ? 'product-image-column' : '' }}">{{ $column }}</th>
                            @endforeach
                            <th class="machine-action">DETALLE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($productItems as $index => $product)
                            <tr>
                                @foreach (array_keys($productColumns) as $columnKey)
                                    <td class="{{ $columnKey === 'product_detail' ? 'product-detail-cell' : '' }} {{ $columnKey === 'product_image' ? 'product-image-cell' : '' }}">
                                        @if ($columnKey === 'product_image')
                                            @if (data_get($product, 'media.image_url'))
                                                <div class="product-table-image">
                                                    <img src="{{ data_get($product, 'media.image_url') }}" alt="Imagen de {{ data_get($product, 'summary.product_name', 'producto') }}" loading="lazy">
                                                </div>
                                            @else
                                                <div class="product-image-empty">SIN IMAGEN</div>
                                            @endif
                                        @else
                                            {{ data_get($product, 'summary.' . $columnKey, '') }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="machine-action">
                                    <button class="detail-button" type="button" data-dialog-target="product-dialog-{{ $index }}">
                                        VER MAS
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr class="empty-row">
                                <td colspan="{{ count($productColumns) + 1 }}">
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

        <div class="section-toolbar section-toolbar-footer">
            <div class="toolbar-actions">
                <button class="primary-button" type="button" data-dialog-target="product-form-dialog">
                    A&Ntilde;ADIR PRODUCTO
                </button>
            </div>
        </div>
    </div>
</section>

@foreach ($productItems as $index => $product)
    <dialog class="machine-dialog" id="product-dialog-{{ $index }}">
        <div class="machine-dialog-shell">
            <div class="machine-dialog-head">
                <div>
                    <h3>Producto {{ data_get($product, 'summary.product_id', '') }}</h3>
                    <div class="machine-dialog-subtitle">{{ data_get($product, 'summary.product_name', '') }}</div>
                </div>
                <button class="machine-dialog-close" type="button" data-dialog-close="product-dialog-{{ $index }}">CERRAR</button>
            </div>

            <div class="machine-dialog-layout product-dialog-layout">
                <section class="machine-dialog-panel">
                    <h4>INFORMACION COMPLETA DEL BACKEND</h4>
                    <table class="machine-dialog-table">
                        <tbody>
                            @foreach (data_get($product, 'details', []) as $detail)
                                <tr>
                                    <th>{{ data_get($detail, 'key', '') }}</th>
                                    <td>{{ data_get($detail, 'value', '') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>

                <aside class="machine-dialog-panel product-dialog-visual">
                    <h4>IMAGEN DEL PRODUCTO</h4>
                    <div class="product-dialog-image-wrap">
                        @if (data_get($product, 'media.image_url'))
                            <img class="product-dialog-image" src="{{ data_get($product, 'media.image_url') }}" alt="Imagen ampliada de {{ data_get($product, 'summary.product_name', 'producto') }}" loading="lazy">
                        @else
                            <div class="product-image-empty product-image-empty-large">Este producto no trae imagen en la API.</div>
                        @endif
                    </div>
                </aside>
            </div>
        </div>
    </dialog>
@endforeach

<dialog class="product-form-dialog" id="product-form-dialog">
    <div class="product-form-shell">
        <div class="product-form-head">
            <div>
                <h3>Registrar producto</h3>
                <p>
                    Completa el formulario y el registro se enviara directo al backend. Nada se guarda en este ERP.
                </p>
            </div>
            <button class="machine-dialog-close" type="button" data-dialog-close="product-form-dialog">CERRAR</button>
        </div>

        @if ($errors->any())
            <div class="feedback feedback-error">
                <strong>Revisa el formulario:</strong>
                <ul class="form-error-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="product-form-grid" method="POST" action="{{ route('erp.products.store') }}">
            @csrf

            <label class="form-field">
                <span class="form-label">Nombre</span>
                <input class="form-control" type="text" name="tcNombre" value="{{ old('tcNombre') }}" maxlength="255" required>
            </label>

            <label class="form-field">
                <span class="form-label">Precio</span>
                <input class="form-control" type="number" name="tnPrecio" value="{{ old('tnPrecio') }}" step="0.01" min="0" required>
            </label>

            <label class="form-field form-field-full">
                <span class="form-label">Detalle</span>
                <textarea class="form-control form-control-textarea" name="tcDetalle" rows="4" maxlength="2000" required>{{ old('tcDetalle') }}</textarea>
            </label>

            <label class="form-field">
                <span class="form-label">Unidad</span>
                <select class="form-control" name="tnUnidad" required>
                    @foreach ($productUnits as $unitValue => $unitLabel)
                        <option value="{{ $unitValue }}" {{ (string) old('tnUnidad', '1') === (string) $unitValue ? 'selected' : '' }}>
                            {{ $unitLabel }}
                        </option>
                    @endforeach
                </select>
                <span class="form-help">1=gr, 2=ml, 3=lt, 4=kg, 5=un</span>
            </label>

            <label class="form-field">
                <span class="form-label">Contenido por unidad</span>
                <input class="form-control" type="number" name="tnContenidoUnidad" value="{{ old('tnContenidoUnidad') }}" step="0.01" min="0" required>
            </label>

            <label class="form-field">
                <span class="form-label">Peso unitario en gramos</span>
                <input class="form-control" type="number" name="tnPesoUnitarioGramos" value="{{ old('tnPesoUnitarioGramos') }}" step="0.01" min="0" required>
            </label>

            <label class="form-field">
                <span class="form-label">Estado</span>
                <select class="form-control" name="lbEstado" required>
                    <option value="1" {{ (string) old('lbEstado', '1') === '1' ? 'selected' : '' }}>Activo</option>
                    <option value="0" {{ (string) old('lbEstado') === '0' ? 'selected' : '' }}>Inactivo</option>
                </select>
            </label>

            <div class="form-actions form-field-full">
                <button class="secondary-button" type="button" data-dialog-close="product-form-dialog">CANCELAR</button>
                <button class="primary-button" type="submit">ENVIAR AL BACKEND</button>
            </div>
        </form>
    </div>
</dialog>
