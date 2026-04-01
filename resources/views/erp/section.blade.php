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
            justify-content: space-between;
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
            font-size: 15px;
        }

        .topbar-user {
            margin-left: auto;
            padding: 10px 14px;
            border-radius: 12px;
            border: 1px solid rgba(16, 40, 127, 0.16);
            background: rgba(16, 40, 127, 0.06);
            color: var(--table);
            font-size: 13px;
            font-weight: 600;
            line-height: 1.2;
            text-align: right;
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
            letter-spacing: 0.05em;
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
            font-size: 15px;
            color: #ffffff;
            letter-spacing: 0.14em;
        }

        .nav-list {
            display: grid;
            gap: 14px;
        }

        .sidebar-main {
            display: grid;
            gap: 24px;
        }

        .nav-link {
            display: block;
            padding: 15px 16px;
            border-radius: 18px;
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
            gap: 24px;
        }

        .panel-hero {
            display: grid;
            gap: 14px;
        }

        .eyebrow {
            display: inline-flex;
            width: fit-content;
            padding: 8px 12px;
            border-radius: 999px;
            background: rgba(16, 40, 127, 0.08);
            color: var(--table);
            font-size: 16px;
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
            font-size: 16px;
            letter-spacing: 0.06em;
            color: var(--title);
        }

        .placeholder-card span {
            color: var(--small-text);
            line-height: 1.6;
            font-size: 16px;
        }

        .feedback {
            padding: 16px 18px;
            border-radius: 22px;
            border: 1px solid transparent;
            font-size: 16px;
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
            border-radius: 22px;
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
            font-size: 15px;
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
            font-size: 16px;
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
            font-size: 16px;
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
            gap: 12px;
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
            font-size: 16px;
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
            font-size: 15px;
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
            font-size: 16px;
            letter-spacing: 0.08em;
        }

        .machine-map-wrap {
            padding: 22px;
            display: grid;
            gap: 14px;
        }

        .machine-map-frame {
            width: 100%;
            height: 360px;
            border: 0;
            border-radius: 18px;
            background: rgba(16, 40, 127, 0.06);
        }

        .machine-map-meta {
            display: grid;
            gap: 12px;
            font-size: 15px;
            color: rgba(10, 9, 12, 0.78);
        }

        .machine-map-actions {
            display: flex;
            gap: 14px;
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
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 0.05em;
        }

        .machine-map-empty {
            padding: 18px;
            border-radius: 18px;
            background: rgba(16, 40, 127, 0.06);
            color: rgba(10, 9, 12, 0.76);
            font-size: 16px;
            line-height: 1.6;
        }

        .erp-confirm-dialog {
            width: min(540px, calc(100vw - 28px));
            border: 0;
            border-radius: 22px;
            padding: 0;
            box-shadow: 0 24px 60px rgba(10, 9, 12, 0.28);
        }

        .erp-confirm-dialog::backdrop {
            background: rgba(10, 9, 12, 0.38);
        }

        .erp-confirm-shell {
            padding: 22px;
            display: grid;
            gap: 14px;
        }

        .erp-confirm-shell h4 {
            margin: 0;
            color: var(--table);
            font-size: 18px;
            letter-spacing: 0.05em;
        }

        .erp-confirm-shell p {
            margin: 0;
            font-size: 15px;
            line-height: 1.6;
            color: var(--small-text);
        }

        .erp-confirm-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
        }
        .planogram-card {
            display: grid;
            gap: 24px;
            padding: 18px;
        }

        .planogram-card {
            display: grid;
            gap: 12px;
            padding: 6px 0 0;
            border: 0;
            background: transparent;
            box-shadow: none;
        }

        .planogram-card .table-card-header {
            padding: 0 0 4px;
            border: 0;
            background: transparent;
        }

        .planogram-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }

        .planogram-meta strong {
            font-size: 15px;
            letter-spacing: 0.04em;
            color: var(--table);
        }

        .planogram-meta span {
            font-size: 14px;
            color: rgba(10, 9, 12, 0.72);
        }

        .planogram-workspace {
            display: grid;
            grid-template-columns: minmax(0, 1.7fr) 360px;
            gap: 8px;
            align-items: start;
        }

        .planogram-board-panel,
        .planogram-products-panel {
            padding: 0;
            border: 0;
            background: transparent;
            border-radius: 0;
        }

        .planogram-board-panel h4,
        .planogram-products-panel h4 {
            margin: 0 0 10px;
            font-size: 14px;
            letter-spacing: 0.06em;
            color: var(--table);
        }

        .planogram-board-wrap {
            width: 100%;
            max-height: 720px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 6px;
        }

        .planogram-board {
            display: grid;
            gap: 10px;
            width: 100%;
        }

        .planogram-cell {
            min-width: 0;
            min-height: 186px;
            border-radius: 16px;
            border: 1px solid rgba(16, 40, 127, 0.12);
            background: rgba(16, 40, 127, 0.05);
            padding: 8px;
            display: grid;
            grid-template-rows: auto 1fr;
            gap: 8px;
            text-align: left;
            color: var(--table);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
        }

        .planogram-cell-slot {
            color: var(--table);
        }

        .planogram-cell.is-drop-target {
            border-color: rgba(210, 97, 0, 0.6);
            box-shadow: 0 0 0 4px rgba(210, 97, 0, 0.12);
        }

        .planogram-cell.is-modified {
            border-color: rgba(34, 139, 94, 0.42);
            box-shadow: 0 0 0 4px rgba(34, 139, 94, 0.12);
        }

        .planogram-cell-code {
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.05em;
        }

        .planogram-cell-body {
            min-height: 0;
            display: grid;
            grid-template-rows: 1fr auto;
            gap: 8px;
            align-items: stretch;
        }

        .planogram-cell-thumb {
            width: 100%;
            height: 112px;
            border-radius: 12px;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(16, 40, 127, 0.08);
            display: grid;
            place-items: center;
        }

        .planogram-cell-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .planogram-cell-empty {
            font-size: 10px;
            font-weight: 700;
            color: rgba(16, 40, 127, 0.5);
            text-align: center;
        }

        .planogram-cell-copy {
            min-width: 0;
            display: grid;
            gap: 2px;
        }

        .planogram-cell-name {
            min-width: 0;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.25;
            word-break: break-word;
        }

        .planogram-cell-price {
            font-size: 11px;
            font-weight: 700;
            color: rgba(10, 9, 12, 0.72);
        }

        .planogram-cell-stock {
            font-size: 11px;
            font-weight: 700;
            color: rgba(16, 40, 127, 0.8);
        }

        .planogram-cell-stock-button {
            width: fit-content;
            border: 1px solid rgba(16, 40, 127, 0.32);
            background: rgba(16, 40, 127, 0.08);
            color: #10287f;
            border-radius: 8px;
            padding: 4px 8px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.04em;
            cursor: pointer;
        }

        .planogram-cell-stock-button:hover {
            background: rgba(16, 40, 127, 0.14);
        }

        .planogram-products-placeholder {
            display: grid;
            align-content: start;
        }

        .planogram-products-dock {
            min-height: 340px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            align-content: start;
        }

        .planogram-product-card {
            min-height: 98px;
            border-radius: 16px;
            border: 1px solid rgba(16, 40, 127, 0.12);
            background: rgba(16, 40, 127, 0.05);
            padding: 10px;
            display: grid;
            grid-template-columns: 56px minmax(0, 1fr);
            gap: 10px;
            align-items: center;
            cursor: grab;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .planogram-product-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(16, 40, 127, 0.08);
        }

        .planogram-product-card.is-dragging {
            opacity: 0.45;
            cursor: grabbing;
        }

        .planogram-product-thumb {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.92);
            display: grid;
            place-items: center;
            border: 1px solid rgba(16, 40, 127, 0.08);
        }

        .planogram-product-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .planogram-product-empty {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: rgba(16, 40, 127, 0.58);
            text-align: center;
        }

        .planogram-product-copy {
            min-width: 0;
            display: grid;
            gap: 4px;
        }

        .planogram-product-name {
            font-size: 13px;
            font-weight: 700;
            line-height: 1.35;
            color: var(--table);
            word-break: break-word;
        }

        .planogram-product-id {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.04em;
            color: rgba(10, 9, 12, 0.52);
        }


        .planogram-filter-form {
            width: 100%;
            display: flex;
            align-items: end;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
        }

        .planogram-filter-stack {
            flex: 1 1 640px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
        }

        .planogram-filter-group {
            display: grid;
            gap: 8px;
        }

        .planogram-filter-label {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: rgba(10, 9, 12, 0.62);
        }

        .planogram-filter-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            min-height: 48px;
            border: 1px solid rgba(16, 40, 127, 0.16);
            border-radius: 16px;
            background-color: rgba(16, 40, 127, 0.03);
            background-image: linear-gradient(45deg, transparent 50%, rgba(16, 40, 127, 0.72) 50%), linear-gradient(135deg, rgba(16, 40, 127, 0.72) 50%, transparent 50%);
            background-position: calc(100% - 20px) calc(50% - 3px), calc(100% - 14px) calc(50% - 3px);
            background-size: 6px 6px, 6px 6px;
            background-repeat: no-repeat;
            padding: 12px 40px 12px 14px;
            color: var(--text);
            font: inherit;
            font-weight: 600;
            cursor: pointer;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .planogram-filter-select:focus {
            outline: none;
            border-color: rgba(210, 97, 0, 0.72);
            box-shadow: 0 0 0 4px rgba(210, 97, 0, 0.12);
            background-color: #ffffff;
        }

        .planogram-toolbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .planogram-toolbar-actions form {
            margin: 0;
        }

        .planogram-change-counter {
            font-size: 13px;
            font-weight: 700;
            color: rgba(16, 40, 127, 0.72);
            letter-spacing: 0.04em;
        }
        .feedback-success {
            background: rgba(34, 139, 94, 0.1);
            border-color: rgba(34, 139, 94, 0.24);
            color: #1f6b47;
        }

        .section-toolbar {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .section-toolbar-compact {
            justify-content: flex-end;
            gap: 0;
        }

        .section-toolbar-footer {
            justify-content: flex-end;
            margin-top: 6px;
        }

        .panel-hero-compact h2 {
            font-size: clamp(28px, 3.2vw, 40px);
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .primary-button,
        .secondary-button {
            border: 0;
            border-radius: 999px;
            min-height: 46px;
            padding: 12px 20px;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.05em;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .primary-button {
            background: linear-gradient(135deg, var(--button), var(--button-dark));
            color: #ffffff;
            box-shadow: 0 12px 28px rgba(210, 97, 0, 0.22);
        }

        .primary-button:hover,
        .secondary-button:hover {
            transform: translateY(-1px);
        }

        .secondary-button {
            background: rgba(16, 40, 127, 0.08);
            color: var(--title);
        }

        .products-layout {
            gap: 24px;
        }

        .table-card-header-compact {
            padding-block: 12px;
        }

        .table-card-header-compact strong {
            font-size: 14px;
            letter-spacing: 0.08em;
        }

        .table-card-meta {
            padding: 12px 20px 0;
            color: rgba(10, 9, 12, 0.72);
            font-size: 15px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .products-table {
            min-width: 1180px;
        }

        .product-detail-cell {
            max-width: 320px;
        }

        .product-form-dialog {
            width: min(1360px, calc(100vw - 32px));
            min-height: calc(100vh - 32px);
            max-height: calc(100vh - 32px);
            border: 0;
            border-radius: 28px;
            padding: 0;
            box-shadow: 0 24px 60px rgba(10, 9, 12, 0.28);
        }

        .product-form-dialog::backdrop {
            background: rgba(10, 9, 12, 0.42);
        }

        .product-form-shell {
            min-height: calc(100vh - 32px);
            padding: 28px;
            background: #ffffff;
            display: grid;
            align-content: start;
            gap: 22px;
            overflow-y: auto;
        }

        .product-form-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
        }

        .product-form-head h3 {
            margin: 0;
            font-size: 30px;
            color: var(--table);
        }

        .product-form-head p {
            margin-top: 8px;
            max-width: 680px;
        }

        .product-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
        }

        .form-field {
            display: grid;
            gap: 12px;
        }

        .form-field-full {
            grid-column: 1 / -1;
        }

        .form-label {
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: var(--title);
        }

        .form-control {
            width: 100%;
            min-height: 48px;
            padding: 12px 14px;
            border-radius: 16px;
            border: 1px solid rgba(16, 40, 127, 0.16);
            background: rgba(16, 40, 127, 0.03);
            color: var(--text);
            font: inherit;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: rgba(210, 97, 0, 0.72);
            box-shadow: 0 0 0 4px rgba(210, 97, 0, 0.12);
            background: #ffffff;
        }

        .form-control-textarea {
            min-height: 120px;
            resize: vertical;
        }

        .form-help {
            font-size: 16px;
            color: rgba(10, 9, 12, 0.66);
        }

        .form-error-list {
            margin: 10px 0 0;
            padding-left: 18px;
        }

        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            flex-wrap: wrap;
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
            gap: 14px;
        }

        .sidebar-main {
            display: grid;
            gap: 24px;
        }

            .panel {
                min-height: auto;
            }

            .machine-dialog-layout {
                grid-template-columns: 1fr;
            }

            .planogram-workspace {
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

            .product-form-grid {
                grid-template-columns: 1fr;
            }

            .product-form-head,
            .form-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .product-form-dialog {
                width: calc(100vw - 20px);
                min-height: calc(100vh - 20px);
                max-height: calc(100vh - 20px);
            }
        }
    </style>
</head>
<body>
        @php
        $productColumns = data_get($productsData ?? [], 'columns', []);
        $productPaginator = data_get($productsData ?? [], 'paginator');
        $productMeta = data_get($productsData ?? [], 'meta', []);
        $productError = data_get($productsData ?? [], 'error');
        $productItems = $productPaginator ? $productPaginator->items() : [];
        $allProductItems = collect(data_get($productsData ?? [], 'all_items', $productItems));
        $normalizeProductId = function ($value): string {
            $stringValue = trim((string) $value);

            if ($stringValue === '') {
                return '';
            }

            if (is_numeric($stringValue)) {
                return (string) (int) $stringValue;
            }

            return $stringValue;
        };
        $planogramProductItems = $allProductItems
            ->filter(fn ($product) => data_get($product, 'summary.product_status') === 'Activo')
            ->values();
        $productCatalog = $allProductItems
            ->filter(fn ($product) => data_get($product, 'summary.product_id'))
            ->keyBy(fn ($product) => $normalizeProductId(data_get($product, 'summary.product_id')));
        $productUnits = [
            1 => 'Gramos (gr)',
            2 => 'Mililitros (ml)',
            3 => 'Litros (lt)',
            4 => 'Kilogramos (kg)',
            5 => 'Unidades (un)',
        ];
        $shouldOpenProductForm = $currentSection === 'productos' && ($errors->any() || session('product_form_should_open'));
        $shouldOpenPlanogramForm = $currentSection === 'planograma' && ($errors->any() || session('planogram_form_should_open'));
        $machineColumns = data_get($machinesData ?? [], 'columns', []);
        $machinePaginator = data_get($machinesData ?? [], 'paginator');
        $machineMeta = data_get($machinesData ?? [], 'meta', []);
        $machineError = data_get($machinesData ?? [], 'error');
        $machineItems = $machinePaginator ? $machinePaginator->items() : [];
        $planogramItems = data_get($planogramData ?? [], 'items', collect());
        $planogramError = data_get($planogramData ?? [], 'error');
        $planogramMachineId = data_get($planogramData ?? [], 'machine_id', 1);
        $planogramSelectedId = data_get($planogramData ?? [], 'selected_planogram_id', '');
        $planogramMeta = data_get($planogramData ?? [], 'meta', []);
        $planogramMachineOptions = data_get($planogramData ?? [], 'machine_options', collect());
        $planogramOptions = data_get($planogramData ?? [], 'planogram_options', collect());
        $planogramSelectedMachine = $planogramMachineOptions->first(fn ($machine) => (string) data_get($machine, 'id') === (string) $planogramMachineId);
        $planogramDefaultTypeId = old('tnTipoMaquina', data_get($planogramSelectedMachine, 'type_id', 1) ?: 1);
    @endphp

    <div class="shell">
        <header class="topbar">
            <div class="brand">
                <h1>BOXIPAGO</h1>
                <p>Panel ERP base</p>
            </div>

            @if ($userEmail)
                <div class="topbar-user">{{ $userEmail }}</div>
            @endif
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
            @elseif ($currentSection === 'productos')
                @include('erp.partials.products-section')
            @elseif ($currentSection === 'planograma')
                <section class="panel">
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
                                                    <option value="{{ data_get($machineOption, 'id') }}" {{ (string) data_get($machineOption, 'id') === (string) $planogramMachineId ? 'selected' : '' }}>
                                                        {{ data_get($machineOption, 'label') }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </label>

                                        <label class="planogram-filter-group">
                                            <span class="planogram-filter-label">PLANOGRAMA</span>
                                            <select class="planogram-filter-select" name="planogram" onchange="this.form.submit()" {{ $planogramOptions->isEmpty() ? 'disabled' : '' }}>
                                                @forelse ($planogramOptions as $planogramOption)
                                                    <option value="{{ data_get($planogramOption, 'identifier') }}" {{ (string) data_get($planogramOption, 'identifier') === (string) $planogramSelectedId ? 'selected' : '' }}>
                                                        {{ data_get($planogramOption, 'title') }}{{ data_get($planogramOption, 'is_active') ? ' | Activo' : '' }}
                                                    </option>
                                                @empty
                                                    <option value="">Sin planogramas disponibles</option>
                                                @endforelse
                                            </select>
                                        </label>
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
                                @endphp

                                <div class="planogram-meta">
                                    <strong>{{ data_get($layout, 'summary', 'Sin tamano definido') }}</strong>
                                </div>

                                <div class="planogram-workspace">
                                    <section class="planogram-board-panel">
                                        @if ($gridColumns > 0)
                                            <div class="planogram-board-wrap">
                                                <div class="planogram-board" style="grid-template-columns: repeat({{ $gridColumns }}, minmax(0, 1fr));">
                                                    @foreach (data_get($layout, 'slots', []) as $slot)
                                                        @php
                                                            $slotProductId = data_get($slot, 'product_id');
                                                            $assignedProduct = $productCatalog->get($normalizeProductId($slotProductId));
                                                            $slotProductName = data_get($slot, 'product_name', data_get($assignedProduct, 'summary.product_name', ''));
                                                            $slotProductPrice = data_get($slot, 'product_price', data_get($assignedProduct, 'summary.product_price', ''));
                                                            $slotProductImage = data_get($slot, 'product_image', data_get($assignedProduct, 'media.image_url', ''));
                                                            $slotStockQuantity = max((int) data_get($slot, 'stock_quantity', 0), 0);
                                                        @endphp
                                                        <div
                                                            class="planogram-cell planogram-cell-slot"
                                                            data-planogram-slot
                                                            data-cell-id="{{ data_get($slot, 'cell_id', '') }}"
                                                            data-row="{{ data_get($slot, 'row') }}"
                                                            data-column="{{ data_get($slot, 'column') }}"
                                                            data-label="{{ data_get($slot, 'label') }}"
                                                            data-physical-code="{{ data_get($slot, 'physical_code', '') }}"
                                                            data-commercial-code="{{ data_get($slot, 'commercial_code', data_get($slot, 'label')) }}"
                                                            data-product-id="{{ $slotProductId }}"
                                                            data-product-price="{{ $slotProductPrice }}"
                                                            data-stock-quantity="{{ $slotStockQuantity }}"
                                                            data-capacity="{{ (int) data_get($slot, 'capacity_grams', 0) }}"
                                                            data-enabled="{{ data_get($slot, 'enabled') ? '1' : '0' }}"
                                                        >
                                                            <div class="planogram-cell-code">{{ data_get($slot, 'label') }}</div>
                                                            <div class="planogram-cell-body">
                                                                <div class="planogram-cell-thumb">
                                                                    @if ($slotProductImage)
                                                                        <img src="{{ $slotProductImage }}" alt="Imagen de {{ $slotProductName ?: 'producto' }}" loading="lazy" draggable="false">
                                                                    @else
                                                                        <div class="planogram-cell-empty">SIN IMAGEN</div>
                                                                    @endif
                                                                </div>
                                                                <div class="planogram-cell-copy">
                                                                    <div class="planogram-cell-name">{{ $slotProductName }}</div>
                                                                    <div class="planogram-cell-price">{{ $slotProductPrice }}</div>
                                                                    <div class="planogram-cell-stock">Stock: <span data-stock-value>{{ $slotStockQuantity }}</span></div>
                                                                    <button class="planogram-cell-stock-button" type="button" data-stock-manage>STOCK</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <article class="placeholder-card">
                                                <strong>SIN TAMANO</strong>
                                                <span>No se pudo interpretar filas y columnas para este planograma.</span>
                                            </article>
                                        @endif
                                    </section>

                                    <aside class="planogram-products-panel">
                                        <h4>PRODUCTOS</h4>
                                        <div class="planogram-products-placeholder">
                                            <div class="planogram-products-dock">
                                                @forelse ($planogramProductItems as $product)
                                                    <article
                                                        class="planogram-product-card"
                                                        draggable="true"
                                                        data-planogram-product
                                                        data-product-id="{{ data_get($product, 'summary.product_id', '') }}"
                                                        data-product-name="{{ data_get($product, 'summary.product_name', '') }}"
                                                        data-product-price="{{ data_get($product, 'summary.product_price', '') }}"
                                                        data-product-image="{{ data_get($product, 'media.image_url', '') }}"
                                                    >
                                                        <div class="planogram-product-thumb">
                                                            @if (data_get($product, 'media.image_url'))
                                                                <img src="{{ data_get($product, 'media.image_url') }}" alt="Imagen de {{ data_get($product, 'summary.product_name', 'producto') }}" loading="lazy" draggable="false">
                                                            @else
                                                                <div class="planogram-product-empty">SIN IMAGEN</div>
                                                            @endif
                                                        </div>
                                                        <div class="planogram-product-copy">
                                                            <div class="planogram-product-name">{{ data_get($product, 'summary.product_name', 'Sin nombre') }}</div>
                                                            <div class="planogram-product-id">ID {{ data_get($product, 'summary.product_id', '-') }}</div>
                                                        </div>
                                                    </article>
                                                @empty
                                                    <article class="placeholder-card">
                                                        <strong>SIN PRODUCTOS</strong>
                                                        <span>No hay productos activos para mostrar.</span>
                                                    </article>
                                                @endforelse
                                            </div>
                                        </div>
                                    </aside>
                                </div>
                            @empty
                                <article class="placeholder-card">
                                    <strong>SIN DATOS</strong>
                                    <span>No se recibieron planogramas para la maquina seleccionada.</span>
                                </article>
                            @endforelse
                        </article>
                    </div>
                </section>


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
                                <h3>Stock de celda</h3>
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
                        <h4>Confirmar cambio</h4>
                        <p id="planogram-replace-message"></p>
                        <div class="erp-confirm-actions">
                            <button class="secondary-button" type="button" id="planogram-replace-cancel">CANCELAR</button>
                            <button class="primary-button" type="button" id="planogram-replace-confirm">REEMPLAZAR</button>
                        </div>
                    </div>
                </dialog>
<dialog class="product-form-dialog" id="planogram-form-dialog">
                    <div class="product-form-shell">
                        <div class="product-form-head">
                            <div>
                                <h3>Registrar planograma</h3>
                                <p>
                                    El registro se enviara al backend usando la maquina elegida y el formato real del planograma.
                                </p>
                            </div>
                            <button class="machine-dialog-close" type="button" data-dialog-close="planogram-form-dialog">CERRAR</button>
                        </div>

                        @if ($errors->any() && $currentSection === 'planograma')
                            <div class="feedback feedback-error">
                                <strong>Revisa el formulario:</strong>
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
                                        <option value="{{ data_get($machineOption, 'id') }}" data-machine-type="{{ data_get($machineOption, 'type_id', '') }}" {{ (string) old('tnMaquina', $planogramMachineId) === (string) data_get($machineOption, 'id') ? 'selected' : '' }}>
                                            {{ data_get($machineOption, 'label') }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>

                            <label class="form-field">
                                <span class="form-label">Tipo de maquina</span>
                                <input class="form-control planogram-type-control" type="number" name="tnTipoMaquina" value="{{ old('tnTipoMaquina', $planogramDefaultTypeId) }}" min="1" required>
                            </label>

                            <label class="form-field">
                                <span class="form-label">Filas</span>
                                <input class="form-control" type="number" name="tnFilas" value="{{ old('tnFilas', 6) }}" min="1" required>
                            </label>

                            <label class="form-field">
                                <span class="form-label">Columnas</span>
                                <input class="form-control" type="number" name="tnColumnas" value="{{ old('tnColumnas', 9) }}" min="1" required>
                            </label>

                            <label class="form-field form-field-full">
                                <span class="form-label">Nombre o version</span>
                                <input class="form-control" type="text" name="tcNombreVersion" value="{{ old('tcNombreVersion') }}" maxlength="255">
                            </label>

                            <label class="form-field">
                                <span class="form-label">Estado</span>
                                <select class="form-control" name="lbEstado">
                                    <option value="1" {{ (string) old('lbEstado', '1') === '1' ? 'selected' : '' }}>Activo</option>
                                    <option value="0" {{ (string) old('lbEstado') === '0' ? 'selected' : '' }}>Inactivo</option>
                                </select>
                            </label>

                            <div class="form-actions form-field-full">
                                <button class="secondary-button" type="button" data-dialog-close="planogram-form-dialog">CANCELAR</button>
                                <button class="primary-button" type="submit">ENVIAR AL BACKEND</button>
                            </div>
                        </form>
                    </div>
                </dialog>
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

        const shouldOpenProductForm = @json($shouldOpenProductForm);
        const shouldOpenPlanogramForm = @json($shouldOpenPlanogramForm);

        if (shouldOpenProductForm) {
            const productFormDialog = document.getElementById('product-form-dialog');

            if (productFormDialog && ! productFormDialog.open) {
                productFormDialog.showModal();
            }
        }

        if (shouldOpenPlanogramForm) {
            const planogramFormDialog = document.getElementById('planogram-form-dialog');

            if (planogramFormDialog && ! planogramFormDialog.open) {
                planogramFormDialog.showModal();
            }
        }

        const planogramMachineControl = document.querySelector('.planogram-machine-control');
        const planogramTypeControl = document.querySelector('.planogram-type-control');

        if (planogramMachineControl && planogramTypeControl) {
            const syncMachineType = (force = false) => {
                const selectedOption = planogramMachineControl.options[planogramMachineControl.selectedIndex];
                const machineType = selectedOption?.dataset.machineType ?? '';

                if (machineType !== '' && (force || ! planogramTypeControl.value)) {
                    planogramTypeControl.value = machineType;
                }
            };

            syncMachineType();
            planogramMachineControl.addEventListener('change', () => syncMachineType(true));
        }

        const planogramProducts = Array.from(document.querySelectorAll('[data-planogram-product]'));
        const planogramSlots = Array.from(document.querySelectorAll('[data-planogram-slot]'));
        const planogramSaveButton = document.getElementById('planogram-save-button');
        const planogramChangeCounter = document.getElementById('planogram-change-counter');
        const planogramSaveForm = document.getElementById('planogram-save-form');
        const planogramCellsPayload = document.getElementById('planogram-cells-payload');
        const planogramStockDialog = document.getElementById('planogram-stock-dialog');
        const planogramStockSubtitle = document.getElementById('planogram-stock-subtitle');
        const planogramStockInput = document.getElementById('planogram-stock-input');
        const planogramStockApply = document.getElementById('planogram-stock-apply');
        const planogramStockPlus1 = document.getElementById('planogram-stock-plus-1');
        const planogramStockPlus5 = document.getElementById('planogram-stock-plus-5');
        const planogramStockPlus10 = document.getElementById('planogram-stock-plus-10');
        const planogramReplaceDialog = document.getElementById('planogram-replace-dialog');
        const planogramReplaceMessage = document.getElementById('planogram-replace-message');
        const planogramReplaceConfirm = document.getElementById('planogram-replace-confirm');
        const planogramReplaceCancel = document.getElementById('planogram-replace-cancel');
        let draggedProduct = null;
        let activeStockSlot = null;
        let pendingReplaceResolver = null;
        const modifiedSlots = new Map();

        const normalizeStock = (value) => {
            const numeric = Number(value);

            if (! Number.isFinite(numeric) || numeric < 0) {
                return 0;
            }

            return Math.floor(numeric);
        };

        const refreshSaveState = () => {
            const count = modifiedSlots.size;

            if (planogramSaveButton) {
                planogramSaveButton.disabled = count === 0;
            }

            if (planogramChangeCounter) {
                planogramChangeCounter.textContent = `${count} cambio${count === 1 ? '' : 's'}`;
            }

            return count;
        };

        const resolveReplaceDialog = (accepted) => {
            if (pendingReplaceResolver) {
                pendingReplaceResolver(accepted);
                pendingReplaceResolver = null;
            }
        };

        const askPlanogramReplaceConfirmation = (message) => {
            if (! planogramReplaceDialog || ! planogramReplaceMessage) {
                return Promise.resolve(window.confirm(message));
            }

            return new Promise((resolve) => {
                pendingReplaceResolver = resolve;
                planogramReplaceMessage.textContent = message;
                planogramReplaceDialog.showModal();
            });
        };

        const upsertModifiedSlot = (slot, productIdOverride = null) => {
            const productId = Number(productIdOverride ?? slot.dataset.productId ?? 0);

            if (! Number.isFinite(productId) || productId <= 0) {
                return;
            }

            modifiedSlots.set(slot.dataset.label, {
                tnPlanogramaCelda: Number(slot.dataset.cellId || 0),
                tnFilaLogica: Number(slot.dataset.row || 0),
                tnColumnaLogica: Number(slot.dataset.column || 0),
                tcCodigoFisico: slot.dataset.physicalCode || '',
                tcCodigoComercial: slot.dataset.commercialCode || slot.dataset.label || '',
                tnProducto: productId,
                tnCantidad: normalizeStock(slot.dataset.stockQuantity || 0),
                tnCapacidad: Number(slot.dataset.capacity || 0),
                lbEstado: slot.dataset.enabled !== '0',
            });
        };

        const renderSlotProduct = (slot, product) => {
            const thumb = slot.querySelector('.planogram-cell-thumb');
            const name = slot.querySelector('.planogram-cell-name');
            const price = slot.querySelector('.planogram-cell-price');

            if (! thumb || ! name || ! price) {
                return;
            }

            if (product.image) {
                thumb.innerHTML = `<img src="${product.image}" alt="Imagen de ${product.name || 'producto'}" loading="lazy" draggable="false">`;
            } else {
                thumb.innerHTML = '<div class="planogram-cell-empty">SIN IMAGEN</div>';
            }

            name.textContent = product.name ?? '';
            price.textContent = product.price ?? '';
        };

        const openStockDialogForSlot = (slot) => {
            const productId = Number(slot.dataset.productId || 0);

            if (! Number.isFinite(productId) || productId <= 0) {
                window.alert('La celda no tiene producto asignado.');
                return;
            }

            activeStockSlot = slot;
            const currentStock = normalizeStock(slot.dataset.stockQuantity || 0);
            slot.dataset.stockQuantity = String(currentStock);

            if (planogramStockInput) {
                planogramStockInput.value = String(currentStock);
            }

            if (planogramStockSubtitle) {
                const label = slot.dataset.label || '';
                const name = slot.querySelector('.planogram-cell-name')?.textContent?.trim() || 'Producto sin nombre';
                planogramStockSubtitle.textContent = `Celda ${label} | ${name}`;
            }

            if (planogramStockDialog && ! planogramStockDialog.open) {
                planogramStockDialog.showModal();
            }
        };

        const changeStockInputBy = (delta) => {
            if (! planogramStockInput) {
                return;
            }

            const current = normalizeStock(planogramStockInput.value || 0);
            planogramStockInput.value = String(Math.max(current + delta, 0));
        };

        planogramProducts.forEach((productCard) => {
            productCard.addEventListener('dragstart', (event) => {
                draggedProduct = {
                    id: productCard.dataset.productId || '',
                    name: productCard.dataset.productName || '',
                    price: productCard.dataset.productPrice || '',
                    image: productCard.dataset.productImage || '',
                };

                if (event.dataTransfer) {
                    event.dataTransfer.setData('text/plain', draggedProduct.id || draggedProduct.name || 'product');
                    event.dataTransfer.effectAllowed = 'copy';
                }

                productCard.classList.add('is-dragging');
            });

            productCard.addEventListener('dragend', () => {
                draggedProduct = null;
                productCard.classList.remove('is-dragging');
            });
        });

        planogramSlots.forEach((slot) => {
            if (! slot.dataset.stockQuantity) {
                slot.dataset.stockQuantity = '0';
            }

            slot.addEventListener('dragover', (event) => {
                event.preventDefault();
                slot.classList.add('is-drop-target');
            });

            slot.addEventListener('dragleave', () => {
                slot.classList.remove('is-drop-target');
            });

            slot.addEventListener('drop', async (event) => {
                event.preventDefault();
                slot.classList.remove('is-drop-target');

                if (! draggedProduct) {
                    return;
                }

                const currentProductId = slot.dataset.productId || '';
                const currentProductName = slot.querySelector('.planogram-cell-name')?.textContent?.trim() || '';
                const replacingExisting = (currentProductId !== '' || currentProductName !== '') && currentProductId !== (draggedProduct.id || '') && currentProductName !== (draggedProduct.name || '');

                if (replacingExisting) {
                    const confirmed = await askPlanogramReplaceConfirmation(`La celda ${slot.dataset.label} ya tiene asignado "${currentProductName}". Deseas reemplazarlo por "${draggedProduct.name}"?`);

                    if (! confirmed) {
                        return;
                    }
                }

                if (currentProductId === (draggedProduct.id || '') && currentProductName === (draggedProduct.name || '')) {
                    return;
                }

                slot.dataset.productId = draggedProduct.id || '';
                slot.dataset.productPrice = draggedProduct.price || '';
                renderSlotProduct(slot, draggedProduct);
                slot.classList.add('is-modified');
                upsertModifiedSlot(slot, draggedProduct.id);
                refreshSaveState();
            });

            const stockButton = slot.querySelector('[data-stock-manage]');

            if (stockButton) {
                stockButton.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    openStockDialogForSlot(slot);
                });
            }
        });

        if (planogramStockPlus1) {
            planogramStockPlus1.addEventListener('click', () => changeStockInputBy(1));
        }

        if (planogramStockPlus5) {
            planogramStockPlus5.addEventListener('click', () => changeStockInputBy(5));
        }

        if (planogramStockPlus10) {
            planogramStockPlus10.addEventListener('click', () => changeStockInputBy(10));
        }

        if (planogramReplaceConfirm) {
            planogramReplaceConfirm.addEventListener('click', () => {
                resolveReplaceDialog(true);

                if (planogramReplaceDialog?.open) {
                    planogramReplaceDialog.close();
                }
            });
        }

        if (planogramReplaceCancel) {
            planogramReplaceCancel.addEventListener('click', () => {
                resolveReplaceDialog(false);

                if (planogramReplaceDialog?.open) {
                    planogramReplaceDialog.close();
                }
            });
        }

        if (planogramStockApply) {
            planogramStockApply.addEventListener('click', () => {
                if (! activeStockSlot) {
                    return;
                }

                const productId = Number(activeStockSlot.dataset.productId || 0);

                if (! Number.isFinite(productId) || productId <= 0) {
                    window.alert('La celda no tiene producto asignado.');
                    return;
                }

                const stockValue = normalizeStock(planogramStockInput?.value ?? 0);
                activeStockSlot.dataset.stockQuantity = String(stockValue);

                const stockTarget = activeStockSlot.querySelector('[data-stock-value]');

                if (stockTarget) {
                    stockTarget.textContent = String(stockValue);
                }

                activeStockSlot.classList.add('is-modified');
                upsertModifiedSlot(activeStockSlot, productId);
                refreshSaveState();

                if (planogramStockDialog) {
                    planogramStockDialog.close();
                }
            });
        }

        if (planogramSaveButton) {
            planogramSaveButton.addEventListener('click', () => {
                const count = refreshSaveState();

                if (count === 0) {
                    return;
                }

                if (! planogramSaveForm || ! planogramCellsPayload) {
                    window.alert('No se pudo preparar el envio al backend.');
                    return;
                }

                planogramCellsPayload.value = JSON.stringify(Array.from(modifiedSlots.values()));
                planogramSaveForm.submit();
            });
        }

        refreshSaveState();

        document.querySelectorAll('[data-auto-hide-feedback]').forEach((feedback) => {
            const timeout = Number(feedback.dataset.autoHideFeedback || 4500);

            window.setTimeout(() => {
                feedback.style.transition = 'opacity 220ms ease, transform 220ms ease';
                feedback.style.opacity = '0';
                feedback.style.transform = 'translateY(-6px)';

                window.setTimeout(() => {
                    feedback.remove();
                }, 240);
            }, Number.isFinite(timeout) ? timeout : 4500);
        });

        document.querySelectorAll('dialog').forEach((dialog) => {
            dialog.addEventListener('close', () => {
                if (dialog.id === 'planogram-stock-dialog') {
                    activeStockSlot = null;
                }

                if (dialog.id === 'planogram-replace-dialog') {
                    resolveReplaceDialog(false);
                }
            });

            dialog.addEventListener('click', (event) => {
                const rect = dialog.getBoundingClientRect();
                const isInside = rect.top <= event.clientY && event.clientY <= rect.top + rect.height && rect.left <= event.clientX && event.clientX <= rect.left + rect.width;

                if (! isInside) {
                    dialog.close();
                }
            });
        });
    </script>
</body>
</html>



















