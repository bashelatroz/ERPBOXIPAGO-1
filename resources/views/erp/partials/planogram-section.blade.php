<section class="panel planogram-panel-v2">
    <style>
        .planogram-panel-v2 .planogram-stage {
            display: grid;
            gap: 14px;
        }

        .planogram-panel-v2 .planogram-machine-view {
            border-radius: 20px;
            border: 1px solid rgba(16, 40, 127, 0.14);
            background-color: #eef3ff;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            padding: 16px;
            box-shadow: inset 0 0 0 9999px rgba(255, 255, 255, 0.45);
        }

        .planogram-panel-v2 .planogram-board {
            gap: 12px;
        }

        .planogram-panel-v2 .planogram-cell-code-meta {
            font-size: 10px;
            line-height: 1.2;
            color: rgba(16, 40, 127, 0.8);
            font-weight: 700;
        }

        .planogram-panel-v2 .planogram-cell {
            min-height: 210px;
            border-radius: 14px;
            border: 1px solid rgba(16, 40, 127, 0.2);
            background: rgba(255, 255, 255, 0.28);
            backdrop-filter: blur(1px);
            padding: 8px;
            display: grid;
            grid-template-rows: auto 1fr auto;
            gap: 8px;
        }

        .planogram-panel-v2 .planogram-slot-layers {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid rgba(16, 40, 127, 0.18);
            min-height: 118px;
            background: rgba(16, 40, 127, 0.06);
        }

        .planogram-panel-v2 .planogram-slot-bg {
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 20% 20%, rgba(255, 255, 255, 0.75), transparent 56%),
                linear-gradient(145deg, rgba(16, 40, 127, 0.10), rgba(16, 40, 127, 0.03));
            z-index: 1;
        }

        .planogram-panel-v2 .planogram-cell-thumb {
            position: relative;
            z-index: 2;
            width: 100%;
            height: 118px;
            display: grid;
            place-items: center;
            background: transparent;
            border: 0;
        }

        .planogram-panel-v2 .planogram-cell-thumb img {
            width: 92%;
            height: 92%;
            object-fit: contain;
            filter: drop-shadow(0 8px 8px rgba(0, 0, 0, 0.18));
        }

        .planogram-panel-v2 .planogram-slot-overlay {
            position: absolute;
            inset: auto 0 0 0;
            z-index: 3;
            padding: 5px 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(180deg, transparent, rgba(0, 0, 0, 0.46));
            color: #ffffff;
            font-size: 11px;
            letter-spacing: 0.04em;
            font-weight: 700;
        }

        .planogram-panel-v2 .planogram-stock-pill {
            border-radius: 999px;
            padding: 2px 7px;
            background: rgba(255, 255, 255, 0.2);
        }

        .planogram-panel-v2 .planogram-promo-strip {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 8px;
            margin-top: 8px;
        }

        .planogram-panel-v2 .planogram-promo-item {
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid rgba(16, 40, 127, 0.16);
            background: rgba(255, 255, 255, 0.8);
            min-height: 72px;
            display: grid;
            place-items: center;
        }

        .planogram-panel-v2 .planogram-promo-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .planogram-panel-v2 .planogram-products-panel {
            border: 1px solid rgba(16, 40, 127, 0.14);
            border-radius: 16px;
            padding: 10px;
            background: rgba(255, 255, 255, 0.62);
        }

        .planogram-panel-v2 .planogram-product-card {
            min-height: 88px;
            border-radius: 12px;
            background: #ffffff;
            border: 1px solid rgba(16, 40, 127, 0.14);
        }
    </style>

    @if (session('planogram_status'))
        <div class="feedback feedback-success" data-auto-hide-feedback="4500">
            {{ session('planogram_status') }}
        </div>
    @endif

    @if ($planogramError)
        <div class="feedback feedback-error">
            {{ $planogramError }}
        </div>
    @endif

    @if (session('planogram_error'))
        <div class="feedback feedback-error">
            {{ session('planogram_error') }}
        </div>
    @endif

    <div class="panel-hero">
        <h2>{{ $currentSectionLabel }}</h2>
    </div>

    <div class="machines-layout">
        <article class="table-card planogram-card">
            <div class="table-card-header">
                <form class="planogram-filter-form" method="GET" action="{{ route('erp.section', 'planograma') }}">
                    <div class="planogram-filter-stack">
                        <label class="planogram-filter-group">
                            <span class="planogram-filter-label">MAQUINA</span>
                            <select class="planogram-filter-select" name="machine" onchange="this.form.submit()">
                                @foreach ($planogramMachineOptions as $machineOption)
                                    <option value="{{ data_get($machineOption, 'tnMaquina') }}" {{ (string) data_get($machineOption, 'tnMaquina') === (string) $planogramMachineId ? 'selected' : '' }}>
                                        {{ data_get($machineOption, 'label') }}
                                    </option>
                                @endforeach
                            </select>
                        </label>                        <div class="planogram-filter-group">
                            <span class="planogram-filter-label">PLANOGRAMA</span>
                            <div class="planogram-filter-select" style="display:flex;align-items:center;">UNICO POR MAQUINA</div>
                        </div>
                    </div>

                    <div class="planogram-toolbar-actions">
                        <button class="secondary-button" type="button" id="planogram-save-button" disabled>
                            GUARDAR
                        </button>
                        <span class="planogram-change-counter" id="planogram-change-counter">0 cambios</span>

                        @if ($planogramSelectedId)
                            <button class="secondary-button" type="submit" form="planogram-activate-form" {{ data_get($planogramOptions->first(fn ($option) => (string) data_get($option, 'identifier') === (string) $planogramSelectedId), 'is_active') ? 'disabled' : '' }}>
                                ACTIVAR PLANOGRAMA
                            </button>
                        @endif
                        <button class="primary-button" type="button" data-dialog-target="planogram-form-dialog">
                            A&Ntilde;ADIR PLANOGRAMA
                        </button>
                    </div>
                </form>
            </div>

            @forelse ($planogramItems as $planogram)
                @php
                    $layout = data_get($planogram, 'layout', []);
                    $gridColumns = (int) data_get($layout, 'columns', 0);
                    $planogramBackground = data_get($planogram, 'media.background_image')
                        ?: data_get($planogram, 'raw.tcImagenFondo')
                        ?: data_get($planogram, 'raw.tcFondo')
                        ?: data_get($planogram, 'raw.tcImagen')
                        ?: data_get($planogram, 'raw.background_image')
                        ?: '';
                    $planogramPromoImages = collect(data_get($planogram, 'media.promo_images', []));
                @endphp

                <div class="planogram-meta">
                    <strong>{{ data_get($layout, 'summary', 'Sin tamano definido') }}</strong>
                </div>

                @if ($planogramPromoImages->isNotEmpty())
                    <div class="planogram-promo-strip">
                        @foreach ($planogramPromoImages as $promoImage)
                            <div class="planogram-promo-item">
                                <img src="{{ $promoImage }}" alt="Imagen promocional" loading="lazy" draggable="false">
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="planogram-workspace planogram-stage">
                    <section class="planogram-board-panel">
                        @if ($gridColumns > 0)
                            <div class="planogram-machine-view" style="{{ $planogramBackground ? 'background-image:url(' . e($planogramBackground) . ');' : '' }}">
                                <div class="planogram-board" style="grid-template-columns: repeat({{ $gridColumns }}, minmax(0, 1fr));">
                                    @foreach (data_get($layout, 'slots', []) as $slot)
                                        @php
                                            $slotProductId = data_get($slot, 'tnProducto');
                                            $assignedProduct = $productCatalog->get($normalizeProductId($slotProductId));
                                            $slotProductName = data_get($slot, 'tcNombre', data_get($assignedProduct, 'summary.tcNombre', ''));
                                            $slotProductPrice = data_get($slot, 'tnPrecio', data_get($assignedProduct, 'summary.tnPrecio', ''));
                                            $slotProductImage = data_get($slot, 'tcImagen', data_get($assignedProduct, 'media.image_url', ''));
                                            $slotStockQuantity = max((int) data_get($slot, 'stock_quantity', 0), 0);
                                        @endphp

                                        <div
                                            class="planogram-cell planogram-cell-slot"
                                            data-planogram-slot
                                            data-label="{{ data_get($slot, 'label') }}"
                                            data-cell-id="{{ data_get($slot, 'cell_id', '') }}"
                                            data-physical-code="{{ data_get($slot, 'physical_code', '') }}"
                                            data-commercial-code="{{ data_get($slot, 'commercial_code', '') }}"
                                            data-product-id="{{ $slotProductId }}"
                                            data-product-name="{{ $slotProductName }}"
                                            data-product-price="{{ $slotProductPrice }}"
                                            data-product-image="{{ $slotProductImage }}"
                                            data-stock-quantity="{{ $slotStockQuantity }}"
                                        >
                                            <div class="planogram-cell-code">{{ data_get($slot, 'label') }}</div>
                                            @if (data_get($slot, 'general_code') || data_get($slot, 'planogram_code'))
                                                <div class="planogram-cell-code-meta">
                                                    G: {{ data_get($slot, 'general_code', '-') }} | P: {{ data_get($slot, 'planogram_code', '-') }}
                                                </div>
                                            @endif

                                            <div class="planogram-slot-layers">
                                                <div class="planogram-slot-bg"></div>
                                                <div class="planogram-cell-thumb">
                                                    @if ($slotProductImage)
                                                        <img src="{{ $slotProductImage }}" alt="Imagen de {{ $slotProductName ?: 'producto' }}" loading="lazy" draggable="false">
                                                    @else
                                                        <div class="planogram-cell-empty">SIN IMAGEN</div>
                                                    @endif
                                                </div>
                                                <div class="planogram-slot-overlay">
                                                    <span class="planogram-cell-name">{{ $slotProductName ?: 'Celda libre' }}</span>
                                                    <span class="planogram-stock-pill">Stock <span data-stock-value>{{ $slotStockQuantity }}</span></span>
                                                </div>
                                            </div>

                                            <div class="planogram-cell-copy">
                                                <div class="planogram-cell-price">{{ $slotProductPrice }}</div>
                                                <div class="planogram-cell-stock">Stock <span data-stock-value>{{ $slotStockQuantity }}</span></div>
                                                <button class="planogram-cell-stock-button" type="button" data-stock-manage>STOCK</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </section>

                    <aside class="planogram-products-panel">
                        <h4>CATALOGO DE PRODUCTOS</h4>
                        <div class="planogram-products-placeholder">
                            <div class="planogram-products-dock">
                                @forelse ($planogramProductItems as $product)
                                    <article
                                        class="planogram-product-card"
                                        draggable="true"
                                        data-planogram-product
                                        data-product-id="{{ data_get($product, 'summary.tnProducto', '') }}"
                                        data-product-name="{{ data_get($product, 'summary.tcNombre', '') }}"
                                        data-product-price="{{ data_get($product, 'summary.tnPrecio', '') }}"
                                        data-product-image="{{ data_get($product, 'media.image_url', '') }}"
                                    >
                                        <div class="planogram-product-thumb">
                                            @if (data_get($product, 'media.image_url'))
                                                <img src="{{ data_get($product, 'media.image_url') }}" alt="Imagen de {{ data_get($product, 'summary.tcNombre', 'producto') }}" loading="lazy" draggable="false">
                                            @else
                                                <div class="planogram-product-empty">SIN IMAGEN</div>
                                            @endif
                                        </div>
                                        <div class="planogram-product-copy">
                                            <div class="planogram-product-name">{{ data_get($product, 'summary.tcNombre', 'Sin nombre') }}</div>
                                            <div class="planogram-product-id">ID {{ data_get($product, 'summary.tnProducto', '-') }}</div>
                                        </div>
                                    </article>
                                @empty
                                    <p>No hay productos activos disponibles para asignar.</p>
                                @endforelse
                            </div>
                        </div>
                    </aside>
                </div>
            @empty
                <div class="feedback feedback-error">
                    No se encontraron planogramas para la maquina seleccionada.
                </div>
            @endforelse

            @if ($planogramSelectedId)
                <form id="planogram-activate-form" method="POST" action="{{ route('erp.planograms.activate', ['planogram' => $planogramSelectedId]) }}" hidden>
                    @csrf
                    <input type="hidden" name="machine" value="{{ $planogramMachineId }}">
                </form>

                <form id="planogram-save-form" method="POST" action="{{ route('erp.planograms.cells.store', ['planogram' => $planogramSelectedId]) }}" hidden>
                    @csrf
                    <input type="hidden" name="machine" value="{{ $planogramMachineId }}">
                    <input type="hidden" name="laCeldas" id="planogram-cells-payload">
                </form>
            @endif

            <dialog class="product-form-dialog" id="planogram-stock-dialog">
                <div class="product-form-shell">
                    <div class="product-form-head">
                        <div>
                            <h3>AJUSTAR STOCK DE CELDA</h3>
                            <p id="planogram-stock-subtitle"></p>
                        </div>
                        <button class="machine-dialog-close" type="button" data-dialog-close="planogram-stock-dialog">CERRAR</button>
                    </div>

                    <form class="product-form-grid" id="planogram-stock-form" onsubmit="return false;">
                        <label class="form-field form-field-full">
                            <span class="form-label">Cantidad actual</span>
                            <input class="form-control" id="planogram-stock-input" type="number" min="0" step="1" value="0">
                        </label>

                        <div class="form-actions form-field-full">
                            <button class="secondary-button" type="button" id="planogram-stock-plus-1">+1</button>
                            <button class="secondary-button" type="button" id="planogram-stock-plus-5">+5</button>
                            <button class="secondary-button" type="button" id="planogram-stock-plus-10">+10</button>
                            <button class="primary-button" type="button" id="planogram-stock-apply">GUARDAR STOCK</button>
                        </div>
                    </form>
                </div>
            </dialog>

            <dialog class="erp-confirm-dialog" id="planogram-replace-dialog">
                <div class="erp-confirm-shell">
                    <h4>REEMPLAZAR PRODUCTO</h4>
                    <p id="planogram-replace-message"></p>
                    <div class="erp-confirm-actions">
                        <button class="secondary-button" type="button" id="planogram-replace-cancel">CANCELAR</button>
                        <button class="primary-button" type="button" id="planogram-replace-confirm">REEMPLAZAR</button>
                    </div>
                </div>
            </dialog>
        </article>
    </div>

    <dialog class="product-form-dialog" id="planogram-form-dialog">
        <div class="product-form-shell">
            <div class="product-form-head">
                <div>
                    <h3>NUEVO PLANOGRAMA</h3>
                    <p>Define filas, columnas y metadatos base para registrar el planograma en el backend.</p>
                </div>
                <button class="machine-dialog-close" type="button" data-dialog-close="planogram-form-dialog">CERRAR</button>
            </div>

            @if ($errors->any() && $currentSection === 'planograma')
                <div class="feedback feedback-error">
                    <strong>Corrige los campos del formulario:</strong>
                    <ul class="form-error-list">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="product-form-grid" method="POST" action="{{ route('erp.planograms.store') }}">
                @csrf

                <label class="form-field">
                    <span class="form-label">Maquina</span>
                    <select class="form-control planogram-machine-control" name="tnMaquina" required>
                        @foreach ($planogramMachineOptions as $machineOption)
                            <option value="{{ data_get($machineOption, 'tnMaquina') }}" data-machine-type="{{ data_get($machineOption, 'tnTipoMaquina', '') }}" {{ (string) old('tnMaquina', $planogramMachineId) === (string) data_get($machineOption, 'tnMaquina') ? 'selected' : '' }}>
                                {{ data_get($machineOption, 'label') }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label class="form-field">
                    <span class="form-label">Tipo de Maquina</span>
                    <input class="form-control planogram-type-control" type="number" name="tnTipoMaquina" value="{{ old('tnTipoMaquina', $planogramDefaultTypeId) }}" min="1" required>
                </label>

                <label class="form-field form-field-full">
                    <span class="form-label">Nombre/Version</span>
                    <input class="form-control" type="text" name="tcNombreVersion" value="{{ old('tcNombreVersion') }}" maxlength="255">
                </label>

                <label class="form-field">
                    <span class="form-label">Filas</span>
                    <input class="form-control" type="number" name="tnFilas" value="{{ old('tnFilas', 6) }}" min="1" required>
                </label>

                <label class="form-field">
                    <span class="form-label">Columnas</span>
                    <input class="form-control" type="number" name="tnColumnas" value="{{ old('tnColumnas', 8) }}" min="1" required>
                </label>

                <input type="hidden" name="lbEstado" value="1">

                <div class="form-actions form-field-full">
                    <button class="secondary-button" type="button" data-dialog-close="planogram-form-dialog">CANCELAR</button>
                    <button class="primary-button" type="submit">ENVIAR AL BACKEND</button>
                </div>
            </form>
        </div>
    </dialog>
</section>
