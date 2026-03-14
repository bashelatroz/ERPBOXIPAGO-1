<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $currentSectionLabel }} | BOXIPAGO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --bg: #eef1f6;
            --surface: #f7f7f7;
            --table: #10287f;
            --table-soft: rgba(16, 40, 127, 0.08);
            --border: rgba(6, 11, 23, 0.12);
            --title: #111111;
            --text: #1a1a1a;
            --small-text: #353535;
            --button: #d26100;
            --button-dark: #bb5600;
            --shadow: 0 18px 44px rgba(6, 11, 23, 0.10);
            --danger: #9c2f2f;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Poppins", "Segoe UI", sans-serif;
            background:
                radial-gradient(circle at top, rgba(16, 40, 127, 0.08), transparent 42%),
                var(--bg);
            color: var(--text);
        }

        .shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 280px 1fr;
            grid-template-rows: auto 1fr;
            grid-template-areas:
                "top top"
                "side main";
        }

        .topbar {
            grid-area: top;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 16px;
            padding: 20px 28px;
            background: rgba(255, 255, 255, 0.94);
            border-bottom: 3px solid rgba(16, 40, 127, 0.14);
            box-shadow: var(--shadow);
        }

        .brand h1 {
            margin: 0;
            font-size: 28px;
            letter-spacing: 0.18em;
            color: var(--table);
        }

        .brand p {
            margin: 6px 0 0;
            color: var(--small-text);
            font-size: 13px;
        }

        .logout-form {
            margin: 0;
        }

        .logout-button {
            width: 100%;
            border: 1px solid rgba(255, 255, 255, 0.26);
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border-radius: 999px;
            padding: 12px 18px;
            font-weight: 700;
            letter-spacing: 0.04em;
            cursor: pointer;
            text-align: left;
        }

        .sidebar {
            grid-area: side;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 28px;
            padding: 28px 20px;
            background: var(--table);
            border-right: 1px solid rgba(255, 255, 255, 0.12);
        }

        .sidebar-title {
            margin: 0 0 18px;
            font-size: 13px;
            color: #ffffff;
            letter-spacing: 0.14em;
        }

        .nav-list {
            display: grid;
            gap: 10px;
        }

        .sidebar-main {
            display: grid;
            gap: 18px;
        }

        .nav-link {
            display: block;
            padding: 15px 16px;
            border-radius: 14px;
            text-decoration: none;
            color: #ffffff;
            font-weight: 700;
            letter-spacing: 0.02em;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.14);
            transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 255, 255, 0.22);
            transform: translateX(2px);
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.16);
            border-color: rgba(255, 255, 255, 0.28);
            color: #ffffff;
            box-shadow: inset 4px 0 0 rgba(255, 255, 255, 0.92);
        }

        .main {
            grid-area: main;
            padding: 28px;
        }

        .panel {
            min-height: calc(100vh - 144px);
            background: rgba(255, 255, 255, 0.86);
            border: 1px solid rgba(6, 11, 23, 0.08);
            border-radius: 28px;
            box-shadow: var(--shadow);
            padding: 32px;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .panel-hero {
            display: grid;
            gap: 10px;
        }

        .eyebrow {
            display: inline-flex;
            width: fit-content;
            padding: 8px 12px;
            border-radius: 999px;
            background: rgba(16, 40, 127, 0.08);
            color: var(--table);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.12em;
        }

        .panel h2 {
            margin: 0;
            font-size: clamp(30px, 4vw, 46px);
            line-height: 1;
            color: var(--table);
        }

        .panel p {
            margin: 0;
            max-width: 720px;
            color: var(--small-text);
            line-height: 1.7;
            font-size: 16px;
        }

        .placeholder-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }

        .placeholder-card {
            padding: 22px;
            border-radius: 20px;
            background: var(--table-soft);
            border: 1px solid rgba(72, 169, 166, 0.48);
        }

        .placeholder-card strong {
            display: block;
            margin-bottom: 10px;
            font-size: 14px;
            letter-spacing: 0.06em;
            color: var(--title);
        }

        .placeholder-card span {
            color: var(--small-text);
            line-height: 1.6;
            font-size: 14px;
        }

        .feedback {
            padding: 16px 18px;
            border-radius: 18px;
            border: 1px solid transparent;
            font-size: 14px;
            line-height: 1.6;
        }

        .feedback-error {
            background: rgba(156, 47, 47, 0.1);
            border-color: rgba(156, 47, 47, 0.24);
            color: var(--danger);
        }

        .machines-layout {
            display: grid;
            gap: 12px;
            align-content: start;
        }

        .table-card {
            width: 100%;
            border-radius: 18px;
            border: 1px solid rgba(6, 11, 23, 0.08);
            background: rgba(255, 255, 255, 0.55);
            overflow: hidden;
        }

        .table-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 16px 20px;
            border-bottom: 1px solid rgba(6, 11, 23, 0.08);
            background: transparent;
        }

        .table-card-header strong {
            font-size: 15px;
            letter-spacing: 0.08em;
            color: var(--title);
        }

        .table-card-header span {
            font-size: 13px;
            color: rgba(10, 9, 12, 0.78);
            text-align: right;
        }

        .machines-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .machines-table thead th {
            background: rgba(16, 40, 127, 0.06);
            color: #111111;
            font-size: 12px;
            letter-spacing: 0.08em;
            text-align: left;
        }

        .machines-table th,
        .machines-table td {
            padding: 12px 14px;
            border-bottom: 1px solid rgba(6, 11, 23, 0.08);
            vertical-align: middle;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .machines-table tbody tr:nth-child(even) {
            background: rgba(16, 40, 127, 0.025);
        }

        .machines-table tbody tr:hover {
            background: rgba(16, 40, 127, 0.06);
        }

        .machines-table .empty-row td {
            text-align: center;
            color: var(--small-text);
            padding: 28px 14px;
        }

        .machine-action {
            width: 110px;
            text-align: right;
        }

        .detail-button {
            border: 0;
            background: rgba(16, 40, 127, 0.08);
            color: #111111;
            border-radius: 999px;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.05em;
            cursor: pointer;
        }

        .detail-button:hover {
            background: rgba(16, 40, 127, 0.14);
        }


        .pagination-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 20px;
            background: transparent;
        }


        .pagination-links {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .pagination-link,
        .pagination-current {
            background: rgba(16, 40, 127, 0.08);
            color: #111111;
        }

        .pagination-link {
            color: #111111;
            background: #fff;
        }

        .pagination-link:hover {
            background: rgba(16, 40, 127, 0.06);
        }

        .pagination-link.disabled {
            pointer-events: none;
            opacity: 0.4;
        }

        .pagination-current {
            background: rgba(16, 40, 127, 0.08);
            color: #111111;
        }

        .machine-dialog {
            width: min(1120px, calc(100vw - 32px));
            border: 0;
            border-radius: 24px;
            padding: 0;
            box-shadow: 0 24px 60px rgba(10, 9, 12, 0.28);
        }

        .machine-dialog::backdrop {
            background: rgba(10, 9, 12, 0.38);
        }

        .machine-dialog-shell {
            padding: 26px;
            background: #fff;
        }

        .machine-dialog-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
        }

        .machine-dialog-head h3 {
            margin: 0;
            font-size: 24px;
            color: var(--title);
        }

        .machine-dialog-subtitle {
            margin-top: 6px;
            font-size: 14px;
            color: rgba(10, 9, 12, 0.72);
        }

        .machine-dialog-close {
            border: 0;
            background: rgba(16, 40, 127, 0.08);
            color: var(--title);
            border-radius: 999px;
            padding: 8px 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .machine-dialog-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(340px, 420px);
            gap: 22px;
            align-items: start;
        }

        .machine-dialog-panel {
            border: 1px solid rgba(16, 40, 127, 0.14);
            border-radius: 20px;
            background: rgba(16, 40, 127, 0.03);
            overflow: hidden;
        }

        .machine-dialog-panel h4 {
            margin: 0;
            padding: 14px 16px;
            font-size: 13px;
            letter-spacing: 0.08em;
            color: var(--title);
            background: rgba(16, 40, 127, 0.06);
            border-bottom: 1px solid rgba(16, 40, 127, 0.12);
        }

        .machine-dialog-table {
            width: 100%;
            border-collapse: collapse;
        }

        .machine-dialog-table th,
        .machine-dialog-table td {
            padding: 10px 12px;
            border-bottom: 1px solid rgba(6, 11, 23, 0.08);
            text-align: left;
            vertical-align: top;
        }

        .machine-dialog-table th {
            width: 38%;
            color: var(--title);
            font-size: 12px;
            letter-spacing: 0.08em;
        }

        .machine-map-wrap {
            padding: 16px;
            display: grid;
            gap: 14px;
        }

        .machine-map-frame {
            width: 100%;
            height: 360px;
            border: 0;
            border-radius: 14px;
            background: rgba(16, 40, 127, 0.06);
        }

        .machine-map-meta {
            display: grid;
            gap: 8px;
            font-size: 13px;
            color: rgba(10, 9, 12, 0.78);
        }

        .machine-map-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .machine-map-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 10px 14px;
            border-radius: 999px;
            text-decoration: none;
            background: rgba(16, 40, 127, 0.06);
            color: var(--title);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.05em;
        }

        .machine-map-empty {
            padding: 18px;
            border-radius: 14px;
            background: rgba(16, 40, 127, 0.06);
            color: rgba(10, 9, 12, 0.76);
            font-size: 14px;
            line-height: 1.6;
        }


        @media (max-width: 960px) {
            .shell {
                grid-template-columns: 1fr;
                grid-template-areas:
                    "top"
                    "side"
                    "main";
            }

            .sidebar {
            grid-area: side;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 28px;
            padding: 28px 20px;
            background: var(--table);
            border-right: 1px solid rgba(255, 255, 255, 0.12);
        }

            .nav-list {
            display: grid;
            gap: 10px;
        }

        .sidebar-main {
            display: grid;
            gap: 18px;
        }

            .panel {
                min-height: auto;
            }

            .machine-dialog-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .topbar,
            .main,
            .sidebar {
            grid-area: side;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 28px;
            padding: 28px 20px;
            background: var(--table);
            border-right: 1px solid rgba(255, 255, 255, 0.12);
        }

            .topbar,
            .table-card-header,
            .pagination-bar,
            .machine-dialog-head {
                align-items: flex-start;
                flex-direction: column;
            }

            .panel {
                padding: 24px;
            }


            .machines-table {
                table-layout: auto;
            }

            .machine-dialog-shell {
            padding: 26px;
            background: #fff;
        }

            .machine-map-frame {
                height: 280px;
            }
        }
    </style>
</head>
<body>
        @php
        $machineColumns = data_get($machinesData ?? [], 'columns', []);
        $machinePaginator = data_get($machinesData ?? [], 'paginator');
        $machineMeta = data_get($machinesData ?? [], 'meta', []);
        $machineError = data_get($machinesData ?? [], 'error');
        $machineItems = $machinePaginator ? $machinePaginator->items() : [];
        $planogramItems = data_get($planogramData ?? [], 'items', collect());
        $planogramError = data_get($planogramData ?? [], 'error');
        $planogramMachineId = data_get($planogramData ?? [], 'machine_id', 1);
        $planogramMeta = data_get($planogramData ?? [], 'meta', []);
    @endphp

    <div class="shell">
        <header class="topbar">
            <div class="brand">
                <h1>BOXIPAGO</h1>
                <p>
                    Panel ERP base
                    @if ($userEmail)
                        | {{ $userEmail }}
                    @endif
                </p>
            </div>

        </header>

        <aside class="sidebar">
            <div class="sidebar-main">
                <h2 class="sidebar-title">NAVEGACION</h2>
                <nav class="nav-list">
                    @foreach ($sections as $key => $label)
                        <a
                            class="nav-link {{ $currentSection === $key ? 'active' : '' }}"
                            href="{{ route('erp.section', $key) }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <form class="logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout-button" type="submit">CERRAR SESION</button>
            </form>
        </aside>

        <main class="main">
            @if ($currentSection === 'maquinas')
                <section class="panel">
                    @if ($machineError)
                        <div class="feedback feedback-error">
                            {{ $machineError }}
                        </div>
                    @endif

                    <div class="machines-layout">
                        <article class="table-card">
                            <div class="table-card-header">
                                <strong>DATOS GENERALES DE MAQUINAS</strong>
                                <span>
                                    Pagina {{ $machinePaginator?->currentPage() ?? 1 }} de {{ $machinePaginator?->lastPage() ?? 1 }}
                                    | {{ count($machineItems) }} en pantalla
                                </span>
                            </div>

                            <table class="machines-table">
                                <thead>
                                    <tr>
                                        @foreach ($machineColumns as $column)
                                            <th>{{ $column }}</th>
                                        @endforeach
                                        <th class="machine-action">DETALLE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($machineItems as $index => $machine)
                                        <tr>
                                            @foreach (array_keys($machineColumns) as $columnKey)
                                                <td>{{ data_get($machine, 'summary.' . $columnKey, '') }}</td>
                                            @endforeach
                                            <td class="machine-action">
                                                <button class="detail-button" type="button" data-dialog-target="machine-dialog-{{ $index }}">
                                                    VER MAS
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr class="empty-row">
                                            <td colspan="{{ count($machineColumns) + 1 }}">
                                                No hay maquinas disponibles para mostrar en este momento.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>

                            <div class="pagination-bar">
                                <div class="pagination-links">
                                    @php
                                        $machineLastPage = $machinePaginator?->lastPage() ?? 1;
                                        $machineCurrentPage = $machinePaginator?->currentPage() ?? 1;
                                    @endphp

                                    <a class="pagination-link {{ $machineCurrentPage <= 1 ? 'disabled' : '' }}" href="{{ $machineCurrentPage > 1 ? $machinePaginator->url($machineCurrentPage - 1) : '#' }}">ANT</a>

                                    @for ($page = 1; $page <= $machineLastPage; $page++)
                                        @if ($page === $machineCurrentPage)
                                            <span class="pagination-current">{{ $page }}</span>
                                        @else
                                            <a class="pagination-link" href="{{ $machinePaginator->url($page) }}">{{ $page }}</a>
                                        @endif
                                    @endfor

                                    <a class="pagination-link {{ $machineCurrentPage >= $machineLastPage ? 'disabled' : '' }}" href="{{ $machineCurrentPage < $machineLastPage ? $machinePaginator->url($machineCurrentPage + 1) : '#' }}">SIG</a>
                                </div>
                            </div>
                        </article>

                </section>

                @foreach ($machineItems as $index => $machine)
                    <dialog class="machine-dialog" id="machine-dialog-{{ $index }}">
                        <div class="machine-dialog-shell">
                            <div class="machine-dialog-head">
                                <div>
                                    <h3>Maquina {{ data_get($machine, 'summary.machine_id', '') }}</h3>
                                    <div class="machine-dialog-subtitle">{{ data_get($machine, 'summary.machine_name', '') }}</div>
                                </div>
                                <button class="machine-dialog-close" type="button" data-dialog-close="machine-dialog-{{ $index }}">CERRAR</button>
                            </div>

                            <div class="machine-dialog-layout">
                                <section class="machine-dialog-panel">
                                    <h4>INFORMACION GENERAL</h4>
                                    <table class="machine-dialog-table">
                                        <tbody>
                                            @foreach (data_get($machine, 'details', []) as $detail)
                                                <tr>
                                                    <th>{{ data_get($detail, 'key', '') }}</th>
                                                    <td>{{ data_get($detail, 'value', '') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </section>

                                <section class="machine-dialog-panel">
                                    <h4>UBICACION GPS</h4>
                                    <div class="machine-map-wrap">
                                        @if (data_get($machine, 'map.embed_url'))
                                            <iframe
                                                class="machine-map-frame"
                                                src="{{ data_get($machine, 'map.embed_url') }}"
                                                loading="lazy"
                                                referrerpolicy="no-referrer-when-downgrade"
                                                title="Ubicacion GPS de la maquina {{ data_get($machine, 'summary.machine_id', '') }}"
                                            ></iframe>
                                        @else
                                            <div class="machine-map-empty">
                                                Esta maquina no tiene coordenadas validas para mostrar el mapa.
                                            </div>
                                        @endif

                                        <div class="machine-map-meta">
                                            <span><strong>UBICACION:</strong> {{ data_get($machine, 'map.location', '') }}</span>
                                        </div>

                                        @if (data_get($machine, 'map.external_url'))
                                            <div class="machine-map-actions">
                                                <a class="machine-map-link" href="{{ data_get($machine, 'map.external_url') }}" target="_blank" rel="noreferrer">ABRIR EN MAPA</a>
                                            </div>
                                        @endif
                                    </div>
                                </section>
                            </div>
                        </div>
                    </dialog>
                @endforeach
                        @elseif ($currentSection === 'planograma')
                <section class="panel">
                    @if ($planogramError)
                        <div class="feedback feedback-error">
                            {{ $planogramError }}
                        </div>
                    @endif

                    <div class="panel-hero">
                        <div class="eyebrow">MAQUINA {{ $planogramMachineId }}</div>
                        <h2>{{ $currentSectionLabel }}</h2>
                        <p>
                            Este apartado consume exclusivamente la API de planograma por maquina y muestra los planogramas asociados, destacando el que venga marcado como activo.
                        </p>
                    </div>

                    <div class="placeholder-grid">
                        <article class="placeholder-card">
                            <strong>TOTAL PLANOGRAMAS</strong>
                            <span>{{ data_get($planogramMeta, 'total', 0) }}</span>
                        </article>
                        <article class="placeholder-card">
                            <strong>ACTIVOS</strong>
                            <span>{{ data_get($planogramMeta, 'active_count', 0) }}</span>
                        </article>
                        <article class="placeholder-card">
                            <strong>MAQUINA</strong>
                            <span>{{ $planogramMachineId }}</span>
                        </article>
                    </div>

                    <div class="machines-layout">
                        @forelse ($planogramItems as $planogram)
                            <article class="table-card">
                                <div class="table-card-header">
                                    <strong>{{ data_get($planogram, 'title') }}</strong>
                                    <span>
                                        Maquina {{ data_get($planogram, 'machine_id') }}
                                        | {{ data_get($planogram, 'is_active') ? 'ACTIVO' : 'INACTIVO' }}
                                    </span>
                                </div>

                                <table class="machine-dialog-table">
                                    <tbody>
                                        @foreach (data_get($planogram, 'details', []) as $detail)
                                            <tr>
                                                <th>{{ data_get($detail, 'key', '') }}</th>
                                                <td>{{ data_get($detail, 'value', '') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </article>
                        @empty
                            <article class="placeholder-card">
                                <strong>SIN DATOS</strong>
                                <span>No se recibieron planogramas para la maquina {{ $planogramMachineId }}.</span>
                            </article>
                        @endforelse
                    </div>
                </section>
            @else
                <section class="panel">
                    <div class="panel-hero">
                        <div class="eyebrow">SECCION ACTIVA</div>
                        <h2>{{ $currentSectionLabel }}</h2>
                        <p>
                            Esta pantalla esta lista para conectarse con el backend. Por ahora no se muestran datos porque acordamos no inventar informacion y esperar las APIs reales.
                        </p>
                    </div>

                    <div class="placeholder-grid">
                        <article class="placeholder-card">
                            <strong>ESTADO</strong>
                            <span>Modulo preparado para consumir la API correspondiente cuando la compartas.</span>
                        </article>
                        <article class="placeholder-card">
                            <strong>SEGURIDAD</strong>
                            <span>El acceso a esta pantalla depende de haber recibido un token bearer valido desde el backend.</span>
                        </article>
                        <article class="placeholder-card">
                            <strong>INTEGRACION</strong>
                            <span>El siguiente paso sera reemplazar este espacio vacio por informacion real del servicio que nos indiques.</span>
                        </article>
                    </div>

                    <div class="footer-note">
                        BOXIPAGO ERP en Laravel. Cada apartado del menu ya es navegable y queda protegido por sesion.
                    </div>
                </section>
            @endif
        </main>
    </div>

    <script>
        document.querySelectorAll('[data-dialog-target]').forEach((button) => {
            button.addEventListener('click', () => {
                const dialog = document.getElementById(button.dataset.dialogTarget);

                if (dialog) {
                    dialog.showModal();
                }
            });
        });

        document.querySelectorAll('[data-dialog-close]').forEach((button) => {
            button.addEventListener('click', () => {
                const dialog = document.getElementById(button.dataset.dialogClose);

                if (dialog) {
                    dialog.close();
                }
            });
        });

        document.querySelectorAll('dialog').forEach((dialog) => {
            dialog.addEventListener('click', (event) => {
                const rect = dialog.getBoundingClientRect();
                const isInside = rect.top <= event.clientY
                    && event.clientY <= rect.top + rect.height
                    && rect.left <= event.clientX
                    && event.clientX <= rect.left + rect.width;

                if (! isInside) {
                    dialog.close();
                }
            });
        });
    </script>
</body>
</html>











