<section class="panel">
    @php
        $salesFilters = data_get($salesMeta ?? [], 'filters', []);
        $salesFilterOptions = data_get($salesMeta ?? [], 'filter_options', []);
        $salesMachineOptions = collect(data_get($salesFilterOptions, 'maquinas', []));
        $salesProductOptions = collect(data_get($salesFilterOptions, 'productos', []));
        $selectedMachine = (string) data_get($salesFilters, 'tnMaquina', request('tnMaquina', ''));
        $selectedProduct = (string) data_get($salesFilters, 'tnProducto', request('tnProducto', ''));
        $selectedDateFrom = (string) data_get($salesFilters, 'fechaDesde', request('fechaDesde', ''));
        $selectedDateTo = (string) data_get($salesFilters, 'fechaHasta', request('fechaHasta', ''));
        $salesPerPageOptions = collect(data_get($salesMeta ?? [], 'per_page_options', ['10', '20', '50', '100']));
        $selectedPerPage = (string) data_get($salesFilters, 'perPage', request('perPage', '10'));
        $filteredTotal = (int) data_get($salesMeta ?? [], 'filtered_total', count($salesItems));
    @endphp

    @if ($salesError)
        <div class="feedback feedback-error">
            {{ $salesError }}
        </div>
    @endif

    <div class="machines-layout products-layout">
        <article class="table-card">
            <div class="table-card-header table-card-header-compact" style="display: block;">
                <form class="planogram-filter-form" method="GET" action="{{ route('erp.section', 'pedidos') }}" style="margin-bottom: 12px;">
                    <div class="planogram-filter-stack" style="grid-template-columns: repeat(5, minmax(0, 1fr));">
                        <label class="planogram-filter-group">
                            <span class="planogram-filter-label">MAQUINA</span>
                            <select class="planogram-filter-select" name="tnMaquina">
                                <option value="">TODAS</option>
                                @foreach ($salesMachineOptions as $option)
                                    <option value="{{ data_get($option, 'value') }}" {{ (string) data_get($option, 'value') === $selectedMachine ? 'selected' : '' }}>
                                        {{ data_get($option, 'label') }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="planogram-filter-group">
                            <span class="planogram-filter-label">PRODUCTO</span>
                            <select class="planogram-filter-select" name="tnProducto">
                                <option value="">TODOS</option>
                                @foreach ($salesProductOptions as $option)
                                    <option value="{{ data_get($option, 'value') }}" {{ (string) data_get($option, 'value') === $selectedProduct ? 'selected' : '' }}>
                                        {{ data_get($option, 'label') }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="planogram-filter-group">
                            <span class="planogram-filter-label">DESDE</span>
                            <input class="planogram-filter-select" type="date" name="fechaDesde" value="{{ $selectedDateFrom }}">
                        </label>

                        <label class="planogram-filter-group">
                            <span class="planogram-filter-label">HASTA</span>
                            <input class="planogram-filter-select" type="date" name="fechaHasta" value="{{ $selectedDateTo }}">
                        </label>

                        <label class="planogram-filter-group">
                            <span class="planogram-filter-label">FILAS</span>
                            <select class="planogram-filter-select" name="perPage">
                                @foreach ($salesPerPageOptions as $option)
                                    <option value="{{ (string) $option }}" {{ (string) $option === $selectedPerPage ? 'selected' : '' }}>
                                        {{ (string) $option }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div class="planogram-toolbar-actions" style="margin-top: 12px; justify-content: flex-end;">
                        <a class="secondary-button" href="{{ route('erp.section', 'pedidos') }}">LIMPIAR</a>
                        <button class="primary-button" type="submit">FILTRAR</button>
                    </div>
                </form>

                <div style="display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                    <strong>LISTADO DE PEDIDOS</strong>
                    <button id="ventas-export-btn" class="secondary-button" type="button">EXPORTAR EXCEL</button>
                    <span>
                        Pagina {{ $salesPaginator?->currentPage() ?? 1 }} de {{ $salesPaginator?->lastPage() ?? 1 }}
                        | {{ count($salesItems) }} en pantalla
                        | {{ $filteredTotal }} filtradas
                    </span>
                </div>
            </div>

            <div id="ventas-dt-buttons" style="display: none;"></div>

            <div class="table-responsive">
                <table id="ventas-table" class="machines-table products-table">
                    <thead>
                        <tr>
                            @foreach ($salesColumns as $column)
                                <th>{{ $column }}</th>
                            @endforeach
                            <th class="machine-action">DETALLE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($salesItems as $index => $sale)
                            @php
                                $dialogId = 'sale-detail-dialog-' . $index;
                            @endphp
                            <tr>
                                @foreach (array_keys($salesColumns) as $columnKey)
                                    <td>{{ data_get($sale, 'summary.' . $columnKey, '') }}</td>
                                @endforeach
                                <td class="machine-action">
                                    <button class="detail-button" type="button" data-dialog-target="{{ $dialogId }}">VER DETALLE</button>
                                </td>
                            </tr>
                        @empty
                            <tr class="empty-row">
                                <td colspan="{{ count($salesColumns) + 1 }}">
                                    No hay ventas disponibles para mostrar con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pagination-bar">
                <div class="pagination-links">
                    @php
                        $salesLastPage = $salesPaginator?->lastPage() ?? 1;
                        $salesCurrentPage = $salesPaginator?->currentPage() ?? 1;
                    @endphp

                    <a class="pagination-link {{ $salesCurrentPage <= 1 ? 'disabled' : '' }}" href="{{ $salesCurrentPage > 1 ? $salesPaginator->url($salesCurrentPage - 1) : '#' }}">ANT</a>

                    @for ($page = 1; $page <= $salesLastPage; $page++)
                        @if ($page === $salesCurrentPage)
                            <span class="pagination-current">{{ $page }}</span>
                        @else
                            <a class="pagination-link" href="{{ $salesPaginator->url($page) }}">{{ $page }}</a>
                        @endif
                    @endfor

                    <a class="pagination-link {{ $salesCurrentPage >= $salesLastPage ? 'disabled' : '' }}" href="{{ $salesCurrentPage < $salesLastPage ? $salesPaginator->url($salesCurrentPage + 1) : '#' }}">SIG</a>
                </div>
            </div>
        </article>
    </div>

    @foreach ($salesItems as $index => $sale)
        @php
            $dialogId = 'sale-detail-dialog-' . $index;
            $taVenta = data_get($sale, 'raw.taVenta', []);
            $taPedido = data_get($sale, 'raw.taPedido', []);
            $taMaquina = data_get($sale, 'raw.taMaquina', []);
            $taPago = data_get($sale, 'raw.taPago', []);
            $taPedidoDetalle = collect(data_get($sale, 'raw.taPedidoDetalle', []))->filter(fn ($item) => is_array($item))->values();
        @endphp

        <dialog class="machine-dialog" id="{{ $dialogId }}">
            <div class="machine-dialog-shell">
                <div class="machine-dialog-head">
                    <div>
                        <h3>DETALLE DE PEDIDO</h3>
                    </div>
                    <button class="machine-dialog-close" type="button" data-dialog-close="{{ $dialogId }}">CERRAR</button>
                </div>

                <div class="machine-dialog-layout">
                    <div class="machine-dialog-panel">
                        <h4>VENTA</h4>
                        <table class="machine-dialog-table">
                            <tbody>
                                <tr><th>VENTA</th><td>{{ data_get($taVenta, 'tnVenta', '-') }}</td></tr>
                                <tr><th>PEDIDO</th><td>{{ data_get($taVenta, 'tnPedido', data_get($taPedido, 'tnPedido', data_get($sale, 'summary.tnPedido', '-'))) }}</td></tr>
                                <tr><th>TOTAL</th><td>{{ data_get($taVenta, 'tnMontoTotal', '-') }}</td></tr>
                                <tr><th>ESTADO</th><td>{{ data_get($taVenta, 'tnEstado', '-') }}</td></tr>
                                <tr><th>FECHA</th><td>{{ data_get($taVenta, 'ltFechaCreacion', '-') }}</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="machine-dialog-panel">
                        <h4>PEDIDO</h4>
                        <table class="machine-dialog-table">
                            <tbody>
                                <tr><th>PEDIDO</th><td>{{ data_get($taPedido, 'tnPedido', '-') }}</td></tr>
                                <tr><th>MAQUINA</th><td>{{ data_get($taPedido, 'tcCodigoMaquina', data_get($taPedido, 'tcMaquina', data_get($taMaquina, 'tcCodigo', data_get($taMaquina, 'tcNombre', data_get($taMaquina, 'Nombre', data_get($sale, 'summary.tcMaquina', '-')))))) }}</td></tr>
                                <tr><th>ESTADO</th><td>{{ data_get($taPedido, 'tcEstado', '-') }}</td></tr>
                                <tr><th>TOTAL</th><td>{{ data_get($taPedido, 'tnMontoTotal', '-') }}</td></tr>
                                <tr><th>CLIENTE</th><td>{{ data_get($taPedido, 'tcNombreCliente', '-') }}</td></tr>
                                <tr><th>NIT</th><td>{{ data_get($taPedido, 'tcNITCliente', '-') }}</td></tr>
                                <tr><th>TELEFONO</th><td>{{ data_get($taPedido, 'tcTelefonoCliente', '-') }}</td></tr>
                                <tr><th>FECHA</th><td>{{ data_get($taPedido, 'ltFechaCreacion', '-') }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="machine-dialog-layout" style="margin-top: 16px; grid-template-columns: 1fr;">
                    <div class="machine-dialog-panel">
                        <h4>PAGO</h4>
                        <table class="machine-dialog-table">
                            <tbody>
                                <tr><th>PAGO</th><td>{{ data_get($taPago, 'tnPago', '-') }}</td></tr>
                                <tr><th>METODO</th><td>{{ data_get($taPago, 'tcMetodoPago', '-') }}</td></tr>
                                <tr><th>ESTADO</th><td>{{ data_get($taPago, 'tcEstado', '-') }}</td></tr>
                                <tr><th>TOTAL</th><td>{{ data_get($taPago, 'tnMontoTotal', '-') }}</td></tr>
                                <tr><th>PROVEEDOR TX</th><td>{{ data_get($taPago, 'tcProveedorTransactionId', '-') }}</td></tr>
                                <tr><th>FECHA PAGADO</th><td>{{ data_get($taPago, 'ltFechaPagado', '-') }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="machine-dialog-layout" style="margin-top: 16px; grid-template-columns: 1fr;">
                    <div class="machine-dialog-panel">
                        <h4>DETALLE DE PRODUCTOS</h4>
                        <table class="machine-dialog-table">
                            <thead>
                                <tr>
                                    <th>PRODUCTO</th>
                                    <th>CELDA</th>
                                    <th>CANTIDAD</th>
                                    <th>P. UNITARIO</th>
                                    <th>P. TOTAL</th>
                                    <th>ESTADO</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($taPedidoDetalle as $detalle)
                                    <tr>
                                        <td>{{ data_get($detalle, 'tcProducto', '-') }}</td>
                                        <td>{{ data_get($detalle, 'tcCodigoCelda', data_get($detalle, 'tnCelda', '-')) }}</td>
                                        <td>{{ data_get($detalle, 'tnCantidad', '-') }}</td>
                                        <td>{{ data_get($detalle, 'tnPrecioUnitario', '-') }}</td>
                                        <td>{{ data_get($detalle, 'tnPrecioTotal', '-') }}</td>
                                        <td>{{ data_get($detalle, 'tcEstado', '-') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6">No hay productos en este pedido.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </dialog>
    @endforeach
</section>





