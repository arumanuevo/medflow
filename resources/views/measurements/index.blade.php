@extends('layouts.modern')

@section('title', 'Listado de Mediciones')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/measurements-styles.css') }}">
    <style>
        /* ============================================
                                                                                   HEADER MEJORADO
                                                                                   ============================================ */
        .card-header-tools {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }

        .card-header-tools .btn-group .btn {
            font-size: 0.75rem;
            padding: 0.25rem 0.6rem;
        }

        .card-header-tools .btn-group .btn i {
            margin-right: 3px;
        }

        .card-header-tools .dropdown-menu {
            min-width: 200px;
            font-size: 0.8rem;
        }

        .card-header-tools .dropdown-menu .dropdown-item {
            padding: 0.4rem 1rem;
        }

        .card-header-tools .dropdown-menu .dropdown-item i {
            margin-right: 8px;
            width: 18px;
            text-align: center;
        }

        .card-header-tools .dropdown-toggle::after {
            margin-left: 0.4rem;
        }

        /* ============================================
                                                                                   BUSCADOR
                                                                                   ============================================ */
        .search-wrapper {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex: 1;
            min-width: 200px;
            max-width: 400px;
        }

        .search-wrapper .form-control {
            font-size: 0.8rem;
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            border: 1px solid #ced4da;
            transition: all 0.2s;
            height: 32px;
        }

        .search-wrapper .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.15rem rgba(13, 110, 253, 0.15);
        }

        .search-wrapper .btn {
            font-size: 0.75rem;
            padding: 0.25rem 0.6rem;
            height: 32px;
            border-radius: 6px;
        }

        .search-wrapper .btn i {
            font-size: 0.85rem;
        }

        .search-clear {
            cursor: pointer;
            opacity: 0.5;
            transition: opacity 0.2s;
            font-size: 1.1rem;
            padding: 0 4px;
        }

        .search-clear:hover {
            opacity: 1;
        }

        /* ============================================
                                                                                   PAGINACION
                                                                                   ============================================ */
        .pagination-wrapper {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding-top: 0.75rem;
            border-top: 1px solid #e9ecef;
        }

        .pagination-info {
            font-size: 0.8rem;
            color: #6c757d;
        }

        .pagination-info strong {
            color: #212529;
        }

        .pagination-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .pagination-controls .btn-group .btn {
            font-size: 0.75rem;
            padding: 0.25rem 0.6rem;
            min-width: 32px;
        }

        .pagination-controls .btn-group .btn.active {
            background-color: #0d6efd;
            color: #fff;
            border-color: #0d6efd;
        }

        .pagination-controls .per-page-select {
            font-size: 0.75rem;
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            border: 1px solid #ced4da;
            height: 30px;
            background-color: #fff;
        }

        .pagination-controls .per-page-select:focus {
            border-color: #0d6efd;
            outline: none;
        }

        /* ============================================
                                                                                   EMPTY STATE
                                                                                   ============================================ */
        .empty-state {
            text-align: center;
            padding: 3rem 1.5rem;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .empty-state h4 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }

        .empty-state .btn {
            margin: 0.25rem;
        }

        /* ============================================
                                                                                   ESTILOS PARA FILTROS
                                                                                   ============================================ */
        .filter-section {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border: 1px solid #e9ecef;
        }

        .filter-section .form-label {
            font-weight: 600;
            color: #495057;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
        }

        .filter-section .form-select,
        .filter-section .form-control {
            font-size: 0.85rem;
            padding: 0.4rem 0.75rem;
            border-radius: 6px;
            border: 1px solid #ced4da;
        }

        .filter-section input[type="date"] {
            padding: 0.45rem 0.75rem;
            border-radius: 6px;
            font-size: 0.875rem;
        }

        /* ============================================
                                                                                   ESTILOS PARA TARJETAS DE ERRORES
                                                                                   ============================================ */
        #errorStatsContainer .row>div {
            margin-bottom: 10px;
        }

        #errorStatsContainer .card {
            height: 100%;
        }

        @keyframes pulse-subtle {
            0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.6); }
            50% { transform: scale(1.03); box-shadow: 0 0 0 8px rgba(220, 53, 69, 0); }
            100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
        }

        .pulse-audit-btn {
            animation: pulse-subtle 2.5s infinite ease-in-out;
            font-weight: 600 !important;
        }

        .error-card {
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            border-radius: 8px;
            margin-bottom: 15px;
            height: 100%;
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }

        .error-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.15);
        }

        .error-card .card-body {
            padding: 1.25rem;
        }

        .error-card .card-title {
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        .error-card .card-title i {
            font-size: 0.95rem;
        }

        .error-card .card-text.h4 {
            font-size: 1.75rem;
            font-weight: bold;
            margin: 0.5rem 0;
        }

        .error-card small {
            font-size: 0.8rem;
            opacity: 0.8;
            display: block;
            margin-top: 0.25rem;
        }

        /* ============================================
                                                                                   ESTILO PARA IDENTIFICADOR DEL SENSOR
                                                                                   ============================================ */
        .sensor-identifier {
            display: block;
            font-size: 0.65rem;
            color: #6c757d;
            font-weight: normal;
            margin-top: 1px;
        }

        .sensor-name {
            font-weight: 600;
        }

        .sensor-info {
            line-height: 1.3;
        }

        /* ============================================
                                                                                   RESPONSIVE
                                                                                   ============================================ */
        .card-header-tools .btn {
            font-size: 0.78rem;
            padding: 0.22rem 0.55rem;
            white-space: nowrap;
            line-height: 1.35;
        }

        @media (max-width: 576px) {
            .card-header-tools {
                width: 100%;
                justify-content: flex-start;
            }
        }

        @media (max-width: 992px) {
            .search-wrapper {
                max-width: 100%;
            }

            .pagination-wrapper {
                flex-direction: column;
                align-items: center;
            }
        }

        @media (max-width: 768px) {
            .table-actions {
                flex-wrap: wrap;
                justify-content: center;
            }

            .measurement-table-wrapper {
                overflow-x: auto !important;
                max-width: 100% !important;
                width: 100% !important;
                -webkit-overflow-scrolling: touch;
            }

            .measurement-table-wrapper .table th,
            .measurement-table-wrapper .table td {
                padding: 0.3rem 0.3rem;
                font-size: 0.7rem;
            }

            .pagination-controls {
                flex-wrap: wrap;
                justify-content: center;
            }
        }
    </style>
@endpush

@section('content')
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary text-white py-2 px-3">
                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap flex-xl-nowrap">
                            <h5 class="mb-0 fw-bold d-flex align-items-center gap-2" style="font-size: 1.05rem; white-space: nowrap;">
                                <i class="bi bi-graph-up-arrow"></i>
                                <span>Mediciones y Consumos</span>
                                <span id="totalCountBadge" class="badge bg-light text-dark ms-1"
                                    style="font-size: 0.72rem; padding: 0.25em 0.55em;">0</span>
                            </h5>

                            <div class="card-header-tools d-flex align-items-center gap-2 justify-content-end">
                                <!-- MENÚ UNIFICADO DE ACCIONES (mismo estilo que Medidores) -->
                                <div class="btn-group">
                                    <button type="button" class="btn btn-light btn-sm dropdown-toggle d-inline-flex align-items-center gap-1 fw-semibold"
                                        id="measurementsActionsDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                                        title="Acciones de mediciones, exportación, auditoría e importación">
                                        <i class="bi bi-plus-circle"></i>
                                        <span>Acciones</span>
                                        <span id="actionsAuditPill" class="badge rounded-pill bg-danger text-white d-none" style="font-size: 0.65rem;">0</span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-2" aria-labelledby="measurementsActionsDropdown" style="min-width: 265px; font-size: 0.84rem;">
                                        <li><h6 class="dropdown-header text-uppercase text-muted py-1" style="font-size: 0.68rem;">Carga e Importación</h6></li>
                                        <li>
                                            @if($canImportMeasurements ?? false)
                                                <a href="{{ route('measurements.bulk-import') }}" class="dropdown-item py-2 d-flex align-items-center gap-2">
                                                    <i class="bi bi-file-earmark-arrow-up text-warning fs-6"></i>
                                                    <span>Importar Mediciones</span>
                                                </a>
                                            @else
                                                <button type="button" class="dropdown-item py-2 d-flex justify-content-between align-items-center text-muted"
                                                    onclick="alert('La importación masiva de mediciones desde Excel/CSV es una funcionalidad exclusiva del Plan Premium. Puedes mejorar tu plan desde Mi Perfil.');">
                                                    <span class="d-flex align-items-center gap-2"><i class="bi bi-lock-fill text-muted"></i> Importar Mediciones</span>
                                                    <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">Premium</span>
                                                </button>
                                            @endif
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2" id="btnBulkUploadPhotos">
                                                <i class="bi bi-cloud-arrow-up text-info fs-6"></i>
                                                <span>Carga Masiva Fotos</span>
                                            </button>
                                        </li>

                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li><h6 class="dropdown-header text-uppercase text-muted py-1" style="font-size: 0.68rem;">Exportación</h6></li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2" id="btnExportExcelAllFiltered">
                                                <i class="bi bi-file-earmark-excel text-success fs-6"></i>
                                                <span>Exportar a Excel (Filtradas)</span>
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2 d-flex justify-content-between align-items-center" id="btnExportExcelSelected" disabled>
                                                <span class="d-flex align-items-center gap-2">
                                                    <i class="bi bi-check2-square text-success fs-6"></i>
                                                    <span>Exportar Seleccionadas</span>
                                                </span>
                                                <span class="badge bg-secondary rounded-pill" id="exportSelectedCountBadge">0</span>
                                            </button>
                                        </li>

                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li><h6 class="dropdown-header text-uppercase text-muted py-1" style="font-size: 0.68rem;">Auditoría y Control</h6></li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2 d-flex justify-content-between align-items-center" id="toggleErrors">
                                                <span class="d-flex align-items-center gap-2">
                                                    <i class="bi bi-shield-exclamation text-danger fs-6" id="toggleErrorsIcon"></i>
                                                    <span id="toggleErrorsText">Auditoría</span>
                                                </span>
                                                <span id="auditBadge" class="badge rounded-pill d-none" style="font-size: 0.68rem;"></span>
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2" id="btnOpenGlobalRadar">
                                                <i class="bi bi-radar text-warning fs-6"></i>
                                                <span>Radar Global</span>
                                            </button>
                                        </li>
                                        <li>
                                            <a href="{{ route('sensor-groups.index') }}" class="dropdown-item py-2 d-flex align-items-center gap-2">
                                                <i class="bi bi-folder2-open text-primary fs-6"></i>
                                                <span>Ver Grupos</span>
                                            </a>
                                        </li>

                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2 text-danger d-flex justify-content-between align-items-center" id="btnBulkDeleteFromMenu" disabled>
                                                <span class="d-flex align-items-center gap-2">
                                                    <i class="bi bi-trash fs-6"></i>
                                                    <span>Eliminar Seleccionadas</span>
                                                </span>
                                                <span class="badge bg-secondary rounded-pill" id="deleteSelectedMenuCountBadge">0</span>
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2" id="btnRefreshMeasurementsMenu">
                                                <i class="bi bi-arrow-clockwise text-secondary fs-6"></i>
                                                <span>Recargar</span>
                                            </button>
                                        </li>
                                    </ul>
                                </div>

                                <button type="button" class="btn btn-light btn-sm" id="btnRefreshMeasurementsSmall" title="Recargar mediciones">
                                    <i class="bi bi-arrow-clockwise"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if(session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif



                        <!-- Estadísticas de errores (tarjetas clickeables) -->
                        <div class="row mb-4 d-none" id="errorStatsContainer">
                            <div class="col-md-3 col-6">
                                <div class="card text-white bg-danger error-card h-100"
                                    data-error-type="negative_consumption">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-graph-down me-2"></i> Consumos Negativos</h5>
                                        <p class="card-text h4" id="negativeConsumptionCount">0</p>
                                        <small>Mediciones con valor menor a la anterior</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="card text-white bg-warning error-card h-100"
                                    data-error-type="inconsistent_date">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-calendar-date me-2"></i> Fechas
                                            Inconsistentes</h5>
                                        <p class="card-text h4" id="inconsistentDateCount">0</p>
                                        <small>Mediciones con fecha anterior a la última</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="card text-white bg-info error-card h-100" data-error-type="first_measurement">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-clock-history me-2"></i> Primera Medición
                                        </h5>
                                        <p class="card-text h4" id="noPreviousCount">0</p>
                                        <small>Primera medición de un medidor</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="card text-white bg-success h-100">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-check-circle me-2"></i> Mediciones Válidas
                                        </h5>
                                        <p class="card-text h4" id="validMeasurementsCount">0</p>
                                        <small>Mediciones sin errores</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Panel Unificado de Filtros y Búsqueda -->
                        <div class="card mb-3 border-primary-subtle shadow-sm" id="unifiedFilterContainer" style="background-color: #f8fbff; border-radius: 10px;">
                            <div class="card-body p-2 p-md-3">
                                <!-- Cabecera del Panel de Filtros -->
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom border-primary-subtle">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-primary px-2 py-1"><i class="bi bi-funnel-fill"></i> Panel de Filtros y Búsqueda</span>
                                        <span class="small fw-semibold text-primary">Criterios fijos, plantillas, auditoría y atributos dinámicos</span>
                                        <span class="badge rounded-pill bg-info text-dark d-none" id="activeAdvancedFiltersBadge">0 filtros</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-primary dropdown-toggle py-1 px-2" type="button"
                                                id="btnFilterMemoriesDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                                                title="Aplicar o gestionar tus filtros guardados en memoria">
                                                <i class="bi bi-bookmarks-fill me-1"></i> Memorias
                                                <span class="badge bg-primary text-white ms-1" id="filterMemoriesCountBadge">0</span>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 310px; max-width: 380px;" aria-labelledby="btnFilterMemoriesDropdown">
                                                <div class="d-flex justify-content-between align-items-center px-2 pb-2 mb-1 border-bottom">
                                                    <span class="small fw-bold text-dark"><i class="bi bi-bookmarks text-primary me-1"></i> Memorias de Filtros</span>
                                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="btnOpenFilterMemoriesManagerFromMenu">
                                                        <i class="bi bi-sliders"></i> Gestionar
                                                    </button>
                                                </div>
                                                <div id="filterMemoriesQuickList" style="max-height: 260px; overflow-y: auto;">
                                                    <div class="text-muted small text-center py-2">Aún no tenés filtros guardados.</div>
                                                </div>
                                                <div class="border-top pt-2 mt-1 d-grid">
                                                    <button type="button" class="btn btn-sm btn-primary" id="btnSaveCurrentFromMenu">
                                                        <i class="bi bi-bookmark-plus me-1"></i> Guardar filtro actual...
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" id="btnQuickSaveFilterMemory"
                                            title="Guardar la combinación actual de filtros en el Gestor de Memorias">
                                            <i class="bi bi-bookmark-plus"></i> Guardar filtro
                                        </button>
                                        <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 text-muted ms-1" id="btnToggleAdvancedHelp" title="Ver ayuda sobre cómo buscar y cruzar criterios">
                                            <i class="bi bi-question-circle"></i> Ayuda de consulta
                                        </button>
                                    </div>
                                </div>

                                <!-- Fila 1: Filtros de Entidad / Medidor / Plantilla / Auditoría -->
                                <div class="row g-2 mb-2">
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="sensorFilter" class="form-label small fw-semibold text-muted mb-1">Medidor</label>
                                        <select class="form-select form-select-sm" id="sensorFilter">
                                            <option value="" selected>Todos los medidores</option>
                                            @foreach($sensors as $sensor)
                                                <option value="{{ $sensor->id }}"
                                                    title="{{ $sensor->name }} ({{ $sensor->identifier }})">
                                                    {{ $sensor->identifier ? $sensor->identifier . ' - ' : '' }}{{ Str::limit($sensor->name, 22) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="identifierFilter" class="form-label small fw-semibold text-muted mb-1">Buscar ID / Medidor / Foto</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control form-control-sm" id="identifierFilter"
                                                placeholder="Ej: 53651, A16F090716, 101, foto...">
                                            <button class="btn btn-outline-secondary" type="button" id="btnClearIdentifier" title="Limpiar este campo">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="groupFilter" class="form-label small fw-semibold text-muted mb-1">Grupo</label>
                                        <select class="form-select form-select-sm" id="groupFilter">
                                            <option value="" selected>Todos los grupos</option>
                                            @foreach($groups as $group)
                                                <option value="{{ $group->id }}" title="{{ $group->name }}">
                                                    {{ Str::limit($group->name, 22) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="templateFilter" class="form-label small fw-semibold text-muted mb-1">Tipo de Plantilla</label>
                                        <select class="form-select form-select-sm" id="templateFilter">
                                            <option value="" selected>Todas las plantillas</option>
                                            @if(isset($templates))
                                                @foreach($templates as $tmpl)
                                                    <option value="{{ $tmpl->id }}" title="{{ $tmpl->name }}">
                                                        {{ Str::limit($tmpl->name, 22) }}
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="errorFilter" class="form-label small fw-semibold text-muted mb-1">Estado de Auditoría</label>
                                        <select class="form-select form-select-sm" id="errorFilter">
                                            <option value="" selected>Todos los estados</option>
                                            <option value="first_measurement">1ra Medición</option>
                                            <option value="negative_consumption">Aviso Consumo (Negativo)</option>
                                            <option value="inconsistent_date">Aviso Fecha (Desfasada)</option>
                                            <option value="valid">Válidas (Sin anomalías)</option>
                                            <option value="any_error">Cualquier anomalía</option>
                                        </select>
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="photoFilter" class="form-label small fw-semibold text-muted mb-1">Fotografía</label>
                                        <select class="form-select form-select-sm" id="photoFilter">
                                            <option value="" selected>Todas (con/sin foto)</option>
                                            <option value="with_photo">Con foto adjunta</option>
                                            <option value="without_photo">Sin foto adjunta</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Fila 2: Consumo / Fechas / Motor de Atributos Dinámicos -->
                                <div class="row g-2 mb-3">
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="consumptionFilter" class="form-label small fw-semibold text-muted mb-1">Consumo / Costo</label>
                                        <select class="form-select form-select-sm" id="consumptionFilter">
                                            <option value="" selected>Todos los consumos</option>
                                            <option value="positive">Consumo positivo (&gt; 0)</option>
                                            <option value="zero">Consumo en cero (= 0)</option>
                                            <option value="negative">Consumo negativo (&lt; 0)</option>
                                            <option value="with_cost">Con tarifa de costo activa</option>
                                            <option value="without_cost">Sin tarifa de costo</option>
                                        </select>
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="dateFrom" class="form-label small fw-semibold text-muted mb-1">Fecha desde</label>
                                        <input type="date" class="form-control form-control-sm" id="dateFrom">
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="dateTo" class="form-label small fw-semibold text-muted mb-1">Fecha hasta</label>
                                        <input type="date" class="form-control form-control-sm" id="dateTo">
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="customFieldSelect" class="form-label small fw-semibold text-muted mb-1">Campo / Columna</label>
                                        <select class="form-select form-select-sm" id="customFieldSelect">
                                            <option value="">-- Cualquier campo (Medidor o Medición) --</option>
                                            @if(isset($availableExtraFields) && count($availableExtraFields) > 0)
                                                <optgroup label="Campos del Medidor (Metadata)">
                                                    @foreach($availableExtraFields as $ef)
                                                        <option value="meta:{{ $ef }}">{{ ucfirst(str_replace('_', ' ', $ef)) }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                            @if(isset($availableTemplateFields) && count($availableTemplateFields) > 0)
                                                <optgroup label="Campos de la Plantilla (Medición)">
                                                    @foreach($availableTemplateFields as $tf)
                                                        <option value="data:{{ $tf }}">{{ ucfirst(str_replace('_', ' ', $tf)) }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                            <optgroup label="Columnas de la Tabla">
                                                <option value="col:sensor_name">Nombre del Medidor</option>
                                                <option value="col:identifier">Identificador</option>
                                                <option value="col:group_name">Grupo</option>
                                                <option value="col:valor">Valor (Lectura)</option>
                                                <option value="col:foto">Foto (Nombre de archivo)</option>
                                            </optgroup>
                                        </select>
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="customOperatorSelect" class="form-label small fw-semibold text-muted mb-1">Condición / Cruce</label>
                                        <select class="form-select form-select-sm" id="customOperatorSelect">
                                            <option value="or" selected>Coincide con alguno (Lista: ej. 100, 144)</option>
                                            <option value="and">Contiene todas las palabras en el mismo campo (AND)</option>
                                            <option value="exact">Valor exacto</option>
                                            <option value="not">Excluir / No contiene</option>
                                        </select>
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label for="customValuesInput" class="form-label small fw-semibold text-muted mb-1">Valores a buscar</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control form-control-sm" id="customValuesInput"
                                                placeholder="Ej: 144, 178">
                                            <button class="btn btn-outline-secondary" type="button" id="btnClearCustomValues" title="Limpiar este campo">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Traducción Semántica en Lenguaje Natural -->
                                <div class="p-2 px-3 rounded-2 mb-2 border border-primary-subtle d-flex align-items-center gap-2" style="background-color: #ffffff;" id="semanticQueryContainer">
                                    <span class="badge bg-primary text-white flex-shrink-0" style="font-size: 0.72rem; padding: 0.35rem 0.55rem;">
                                        <i class="bi bi-chat-left-quote-fill me-1"></i> Interpretación:
                                    </span>
                                    <div class="text-dark small flex-grow-1" id="semanticQueryText" style="font-size: 0.82rem; line-height: 1.4;">
                                        Mostrando todas las mediciones registradas en el sistema (sin filtros aplicados).
                                    </div>
                                </div>

                                <!-- Ayuda contextual desplegable -->
                                <div class="mb-2 small text-muted d-none" id="advancedHelpText" style="font-size: 0.78rem; background: #ffffff; padding: 0.6rem; border-radius: 6px; border: 1px dashed #cbd5e1;">
                                    <i class="bi bi-info-circle text-primary me-1"></i>
                                    <strong>¿Cómo combinar filtros?</strong> Todos los criterios seleccionados se cruzan simultáneamente. Por ejemplo, al elegir el Grupo <em>Barrio Norte</em>, Plantilla <em>Agua</em>, Campo Personalizado <em>Lote</em> con valores <code>144, 178</code> (OR) y Estado <em>1ra Medición</em>, el sistema recuperará únicamente las mediciones que cumplan <strong>todas</strong> esas condiciones a la vez.
                                </div>

                                <!-- Barra de Acciones del Panel de Filtros -->
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1 border-top border-light-subtle">
                                    <div class="text-muted small">
                                        <i class="bi bi-info-circle me-1"></i><em>Presiona 'Filtrar' o pulsa Enter para actualizar los resultados.</em>
                                    </div>
                                    <div class="d-flex gap-2 align-items-center flex-wrap">
                                        <button class="btn btn-sm btn-outline-success" id="toggleCommunityFilterBtn"
                                            style="white-space:nowrap;">
                                            <i class="bi bi-tree-fill"></i> Áreas Comunes
                                        </button>
                                        <button class="btn btn-sm btn-outline-primary" id="btnRepeatLastFilter" disabled
                                            style="white-space:nowrap;"
                                            title="Aún no hay un último filtro guardado para repetir">
                                            <i class="bi bi-arrow-counterclockwise"></i> Repetir último filtro
                                        </button>
                                        <button class="btn btn-sm btn-secondary" id="resetFilters">
                                            <i class="bi bi-arrow-clockwise"></i> Limpiar Filtros
                                        </button>
                                        <button class="btn btn-sm btn-primary" id="applyFilters">
                                            <i class="bi bi-funnel"></i> Filtrar Resultados
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Banner estilo Gmail para seleccionar TODOS los registros filtrados -->
                        <div id="selectAllFilteredBanner" class="alert alert-warning border-warning d-none align-items-center justify-content-between flex-wrap gap-2 py-2 px-3 mb-2 mx-2" style="font-size: 0.85rem;">
                            <div id="selectAllFilteredText"></div>
                            <button type="button" class="btn btn-sm btn-warning fw-bold text-dark" id="btnToggleSelectAllFiltered"></button>
                        </div>

                        <!-- Tabla de Mediciones -->
                        <div class="measurement-table-wrapper table-responsive p-2">
                            <table class="table table-bordered table-striped table-hover mb-0" id="measurementsTable">
                                <thead>
                                    <tr>
                                        <!-- Checkbox para eliminar varios -->
                                        <th style="width: 40px; text-align: center;">
                                            <input class="form-check-input" type="checkbox" id="selectAllMeasurements">
                                        </th>
                                        <th class="sortable" data-field="sensor_id" style="cursor: pointer;">
                                            Medidor <i class="bi bi-arrow-down-up text-muted ms-1"
                                                style="font-size: 0.75rem;"></i>
                                        </th>
                                        <th class="sortable" data-field="identifier" style="cursor: pointer;">
                                            Identificador <i class="bi bi-arrow-down-up text-muted ms-1"
                                                style="font-size: 0.75rem;"></i>
                                        </th>
                                        <th class="sortable" data-field="group_name" style="cursor: pointer;">
                                            Grupo <i class="bi bi-arrow-down-up text-muted ms-1"
                                                style="font-size: 0.75rem;"></i>
                                        </th>
                                        <th>Plantilla</th>
                                        <th class="sortable" data-field="valor" style="cursor: pointer;">
                                            Valor <i class="bi bi-arrow-down-up text-muted ms-1"
                                                style="font-size: 0.75rem;"></i>
                                        </th>
                                        <th>Datos Dinámicos (Medición)</th>
                                        <th class="sortable" data-field="measured_at" style="cursor: pointer;">
                                            Fecha <i class="bi bi-arrow-down text-primary ms-1"
                                                style="font-size: 0.75rem;"></i>
                                        </th>
                                        <th>Consumo / Costo</th>
                                        <th>Estado</th>
                                        <th>Foto</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="measurementsTableBody">
                                    <tr>
                                        <td colspan="12" class="text-center">
                                            <div class="spinner-border text-primary" role="status">
                                                <span class="visually-hidden">Cargando...</span>
                                            </div> Cargando mediciones...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Paginación -->
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div id="paginationInfo"></div>
                            <nav aria-label="Page navigation">
                                <ul class="pagination pagination-sm" id="pagination">
                                    <!-- Paginación se generará dinámicamente -->
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver foto en grande con Zoom, Paneo, Rotación y Mejora de Lectura -->
    <div class="modal fade" id="photoModal" tabindex="-1" aria-labelledby="photoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="photoModalLabel">Evidencia Fotográfica</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    {{-- Estado real del archivo en el servidor --}}
                    <div id="photoServerStatusBanner" class="text-start mb-3 d-none"></div>

                    {{-- Barra de herramientas de Zoom / Rotación / Contraste (solo visible si la imagen existe en el servidor) --}}
                    <div id="photoZoomToolbar" class="d-none flex-wrap justify-content-center align-items-center gap-2 mb-2 p-2 bg-light border rounded-3">
                        <div class="btn-group btn-group-sm" role="group" aria-label="Controles de Zoom">
                            <button type="button" class="btn btn-outline-secondary" id="btnZoomOut" title="Alejar (-)">
                                <i class="bi bi-zoom-out"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary fw-bold px-2" id="btnZoomReset" title="Restablecer vista (100%)" style="min-width: 62px;">
                                100%
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="btnZoomIn" title="Acercar (+)">
                                <i class="bi bi-zoom-in"></i>
                            </button>
                        </div>

                        <div class="d-flex align-items-center gap-1 px-1" style="width: 140px;">
                            <input type="range" class="form-range" id="photoZoomSlider" min="1" max="5" step="0.1" value="1" title="Nivel de Zoom (100% a 500%)">
                        </div>

                        <div class="btn-group btn-group-sm" role="group" aria-label="Controles de Rotación">
                            <button type="button" class="btn btn-outline-secondary" id="btnRotateLeft" title="Girar 90° a la izquierda">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="btnRotateRight" title="Girar 90° a la derecha">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                        </div>

                        <button type="button" class="btn btn-sm btn-outline-dark" id="btnEnhancePhoto" title="Aumentar contraste y nitidez para leer mejor los dígitos del medidor">
                            <i class="bi bi-brightness-high"></i> Mejorar lectura
                        </button>
                    </div>

                    {{-- Visor interactivo (solo visible cuando el archivo existe en el servidor) --}}
                    <div id="photoViewerViewport"
                         class="position-relative overflow-hidden rounded-3 border bg-dark d-none align-items-center justify-content-center mb-3"
                         style="height: 46vh; cursor: grab; user-select: none; touch-action: none;">
                        <img id="modalPhoto"
                             src=""
                             alt="Foto de la medición"
                             draggable="false"
                             style="max-height: 100%; max-width: 100%; object-fit: contain; transform-origin: center center; transition: transform 0.08s ease-out; will-change: transform;">
                        <div class="position-absolute bottom-0 start-50 translate-middle-x mb-2 px-2 py-1 rounded bg-dark bg-opacity-75 text-white-50"
                             style="font-size: 0.7rem; pointer-events: none;">
                            💡 Rueda del mouse para zoom · Arrastra para mover · Doble clic para acercar (2.5x)
                        </div>
                    </div>

                    {{-- Dos caminos claros y separados para vincular o corregir la foto --}}
                    <div id="photoUploadContainer" class="p-3 bg-light border rounded-3 text-start">
                        <input type="hidden" id="uploadPhotoMeasurementsId" value="">

                        <ul class="nav nav-pills nav-fill gap-2 mb-3" id="photoActionTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active btn-sm fw-semibold" id="tabUploadPhotoBtn" data-bs-toggle="pill" data-bs-target="#paneUploadPhoto" type="button" role="tab">
                                    <i class="bi bi-cloud-upload me-1"></i> Opción 1: Subir imagen desde mi PC
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link btn-sm fw-semibold" id="tabEditDbNameBtn" data-bs-toggle="pill" data-bs-target="#paneEditDbName" type="button" role="tab">
                                    <i class="bi bi-pencil-square me-1"></i> Opción 2: Cambiar solo el nombre en BD
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            {{-- OPCIÓN 1: Subir archivo físico desde la PC --}}
                            <div class="tab-pane fade show active" id="paneUploadPhoto" role="tabpanel">
                                <p class="small text-muted mb-2">
                                    Elegí la imagen desde tu computadora. La medición <strong>nunca se borra ni pierde sus datos</strong>; solo se sube y asocia la foto.
                                </p>
                                <div class="input-group input-group-sm mb-2">
                                    <input type="file" class="form-control" id="newPhotoInput" accept="image/*">
                                    <button class="btn btn-success fw-semibold px-3" type="button" id="submitNewPhotoBtn">
                                        <i class="bi bi-cloud-upload me-1"></i> Subir y Vincular
                                    </button>
                                </div>

                                {{-- Vista previa local antes de subir --}}
                                <div id="localUploadPreviewBox" class="d-none p-2 mb-2 bg-white border rounded-3 d-flex align-items-center gap-3">
                                    <img id="localUploadPreviewImg" src="" alt="Vista previa" class="rounded border" style="width: 72px; height: 72px; object-fit: cover;">
                                    <div class="small flex-grow-1">
                                        <div class="fw-bold text-dark" id="localUploadPreviewName">—</div>
                                        <div class="text-muted" id="localUploadPreviewMeta">Lista para subir al servidor</div>
                                    </div>
                                </div>

                                {{-- Cómo guardar el nombre del archivo subido --}}
                                <div id="uploadNamingModeBox" class="p-2 bg-white border rounded-3 small">
                                    <div class="fw-semibold text-dark mb-1">¿Con qué nombre guardar la imagen en el servidor?</div>
                                    <div class="form-check mb-1" id="radioKeepDbNameWrap">
                                        <input class="form-check-input" type="radio" name="manualUploadNamingMode" id="radioManualKeepDbName" value="keep_db_name" checked>
                                        <label class="form-check-label" for="radioManualKeepDbName">
                                            <strong>Usar el nombre que ya espera la BD</strong> (<code id="radioKeepDbNameCode">—</code>)
                                            <span class="text-muted d-block" style="font-size: 0.74rem;">Renombra el archivo al subirlo para empatar con la BD sin modificar la tabla.</span>
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="manualUploadNamingMode" id="radioManualKeepUploadedName" value="keep_uploaded_name">
                                        <label class="form-check-label" for="radioManualKeepUploadedName">
                                            <strong>Conservar el nombre real del archivo que subo</strong>
                                            <span class="text-muted d-block" style="font-size: 0.74rem;">Sube la foto con su propio nombre y actualiza el campo foto en la BD.</span>
                                        </label>
                                    </div>
                                </div>
                                <div id="uploadResult" class="mt-2 small" style="display:none;"></div>
                            </div>

                            {{-- OPCIÓN 2: Cambiar solo el nombre en la BD (para empatar con archivo existente en servidor) --}}
                            <div class="tab-pane fade" id="paneEditDbName" role="tabpanel">
                                <p class="small text-muted mb-2">
                                    Usá esta opción si la foto <strong>ya existe en el servidor</strong> con otro nombre y querés que esta medición apunte a ella. Podés verificar antes si el archivo está almacenado y ver su vista previa.
                                </p>
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text">/measurements/</span>
                                    <input type="text" class="form-control" id="editDbPhotoNameInput" placeholder="Ej: 52_22-01-2026.png">
                                    <button class="btn btn-outline-secondary" type="button" id="btnCheckServerPhotoName" title="Comprobar si este archivo existe actualmente en el servidor">
                                        <i class="bi bi-search me-1"></i> Verificar en servidor
                                    </button>
                                    <button class="btn btn-primary fw-semibold" type="button" id="btnSaveDbPhotoName">
                                        <i class="bi bi-check-lg me-1"></i> Guardar en BD
                                    </button>
                                </div>

                                {{-- Resultado y vista previa real del archivo en el servidor --}}
                                <div id="serverNameCheckPreview" class="d-none mb-2"></div>

                                <div class="form-check form-switch mt-2 d-none" id="renamePhysicalSwitchWrap">
                                    <input class="form-check-input" type="checkbox" id="chkRenamePhysicalFile">
                                    <label class="form-check-label small text-muted" for="chkRenamePhysicalFile">
                                        Renombrar también el archivo físico anterior en el servidor al nuevo nombre
                                    </label>
                                </div>
                                <div id="dbPhotoNameResult" class="mt-2 small" style="display:none;"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para detalles de error -->
    <div class="modal fade" id="errorDetailsModal" tabindex="-1" aria-labelledby="errorDetailsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title fw-bold" id="errorDetailsModalLabel">
                        <i class="bi bi-exclamation-triangle-fill"></i> Detalles del Error
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="errorDetailsContent">
                    <!-- Contenido dinámico -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Edición Rápida de Medición (Corrección de Tipeo / Fecha) -->
    <div class="modal fade" id="quickEditMeasurementModal" tabindex="-1" aria-labelledby="quickEditMeasurementModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="quickEditMeasurementModalLabel">
                        <i class="bi bi-pencil-square me-2"></i> Corregir Medición
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <!-- Foto de evidencia asociada -->
                    <div id="quickEditPhotoContainer" class="p-2 mb-3 bg-light border rounded d-flex align-items-center justify-content-between d-none">
                        <div class="d-flex align-items-center gap-2">
                            <img id="quickEditPhotoThumb" src="" alt="Foto Medidor" style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px; cursor: pointer;" class="border btn-inspect-quick-photo" title="Clic para ampliar foto">
                            <div>
                                <strong class="d-block small text-dark"><i class="bi bi-camera me-1"></i> Foto de evidencia disponible</strong>
                                <small class="text-muted">Verifica los números reales del medidor.</small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm btn-inspect-quick-photo" id="btnQuickEditOpenPhoto">
                            <i class="bi bi-zoom-in me-1"></i> Ver Foto
                        </button>
                    </div>
                    <div id="quickEditNoPhotoNotice" class="text-muted small mb-3 d-none">
                        <i class="bi bi-image text-secondary me-1"></i> Esta medición no posee foto adjunta.
                    </div>

                    <!-- Contexto secuencial (anterior y siguiente) -->
                    <div class="card bg-light border-0 p-2 mb-3 small">
                        <div class="fw-bold mb-1 text-secondary"><i class="bi bi-clock-history me-1"></i> Línea de tiempo secuencial:</div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">• Lectura Anterior:</span>
                            <strong id="quickEditPrevInfo" class="text-dark">—</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">• Lectura Siguiente:</span>
                            <strong id="quickEditNextInfo" class="text-dark">—</strong>
                        </div>
                        <div id="quickEditSafeRangeNotice" class="text-primary fw-semibold border-top pt-1 mt-1 small"></div>
                    </div>

                    <form id="quickEditMeasurementForm" onsubmit="return false;">
                        <input type="hidden" id="quickEditMeasurementId">
                        <div class="mb-3">
                            <label class="form-label fw-bold">ID Medición</label>
                            <input type="text" class="form-control" id="quickEditDisplayId" readonly disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Lectura (Valor) <span class="text-danger">*</span></label>
                            <input type="number" step="any" class="form-control" id="quickEditValue" required placeholder="Ej: 1450.5">
                            <div class="form-text">Ingresa la lectura correcta visualizada en la foto o planilla.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Fecha y Hora <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="quickEditDate" required>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="quickEditSyncPhotoDate" checked>
                                <label class="form-check-label small text-muted" for="quickEditSyncPhotoDate">
                                    Si la foto contiene la fecha en su nombre, renombrarla automáticamente en BD y en el servidor
                                </label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input" type="checkbox" id="quickEditForce" checked>
                                <label class="form-check-label fw-bold text-dark" for="quickEditForce">
                                    Forzar corrección histórica
                                </label>
                            </div>
                            <div class="alert alert-warning py-2 px-3 small mb-0 border-0 shadow-sm" style="background-color: #fff8e1;">
                                <div class="fw-semibold text-warning-emphasis mb-1">
                                    <i class="bi bi-info-circle-fill me-1"></i> ¿Qué significa este parámetro?
                                </div>
                                <ul class="mb-0 ps-3 text-secondary" style="font-size: 0.8rem; line-height: 1.35;">
                                    <li><strong>Desactivado (Estricto):</strong> El sistema valida rigurosamente que el nuevo valor no supere la lectura siguiente ni sea menor a la anterior. Si supera la siguiente, lo bloquea para que la medición posterior no quede con consumo negativo.</li>
                                    <li><strong>Activado (Forzar):</strong> Omite el bloqueo si la medición siguiente tiene un valor menor. Úsalo si la siguiente medición <em>también</em> tenía un error de tipeo y planeas corregirla luego, o si estás arreglando una serie histórica en lote.</li>
                                </ul>
                            </div>
                        </div>
                        <div id="quickEditAlert" class="alert alert-danger d-none mb-0"></div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnSaveQuickEdit">
                        <i class="bi bi-check-lg me-1"></i> Guardar Corrección
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Confirmación de Cambio de Medidor (Reseteo / Muro Cortafuegos) -->
    <div class="modal fade" id="confirmResetModal" tabindex="-1" aria-labelledby="confirmResetModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title fw-bold" id="confirmResetModalLabel">
                        <i class="bi bi-arrow-repeat me-2"></i> Registrar Cambio de Medidor (Reseteo)
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p>¿Deseas registrar esta medición como un <strong>Reemplazo de Medidor Físico</strong> o <strong>Reseteo de Contador</strong>?</p>
                    <div class="card bg-light p-3 mb-3 border-0">
                        <div><strong>Medición ID:</strong> <span id="resetModalDisplayId"></span></div>
                        <div><strong>Medidor:</strong> <span id="resetModalDisplaySensor"></span></div>
                        <div><strong>Lectura Inicial (Nuevo Medidor):</strong> <span id="resetModalDisplayValue" class="badge bg-primary"></span></div>
                        <div><strong>Fecha:</strong> <span id="resetModalDisplayDate"></span></div>
                    </div>
                    <div class="alert alert-info py-2 small mb-0">
                        <i class="bi bi-shield-check me-1"></i>
                        <strong>Muro Cortafuegos:</strong> El sistema establecerá esta lectura como nueva línea de base. El cálculo de consumo no será negativo y las mediciones posteriores continuarán normalmente a partir de este nuevo medidor.
                    </div>
                    <input type="hidden" id="resetModalMeasurementId">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-warning fw-bold" id="btnConfirmReset">
                        <i class="bi bi-check-circle me-1"></i> Confirmar Cambio de Medidor
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Atributos y Campos Personalizados del Sensor -->
    <div class="modal fade" id="sensorMetadataModal" tabindex="-1" aria-labelledby="sensorMetadataModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="sensorMetadataModalLabel">
                        <i class="bi bi-tags-fill me-2"></i> Atributos del Medidor
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex align-items-center mb-3 p-3 bg-light rounded-3 border">
                        <div class="bg-primary text-white rounded-3 p-2 me-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-hdd-network-fill fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1" id="sensorMetaName">—</h6>
                            <small class="text-muted">Identificador: <code id="sensorMetaId" class="text-primary fw-bold">—</code></small>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-striped mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 45%;">Campo Personalizado</th>
                                    <th>Valor Asignado</th>
                                </tr>
                            </thead>
                            <tbody id="sensorMetaTableBody">
                                <!-- Filas dinámicas -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Carga Masiva de Fotos (ZIP o Multi-archivo) con Validación Estricta -->
    <div class="modal fade" id="bulkUploadPhotosModal" tabindex="-1" aria-labelledby="bulkUploadPhotosModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="bulkUploadPhotosModalLabel">
                        <i class="bi bi-cloud-arrow-up me-2"></i> Asistente de Carga Masiva de Fotos
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    {{-- Alerta informativa y reglas de seguridad --}}
                    <div class="alert alert-info border-0 rounded-3 mb-3" style="background-color: #e8f4fd;">
                        <h6 class="fw-bold text-primary mb-2">
                            <i class="bi bi-shield-check me-1"></i> Políticas estrictas de almacenamiento y vinculación
                        </h6>
                        <ul class="mb-0 small text-dark" style="line-height: 1.5;">
                            <li><strong>⏱️ Regla de Retención de 1 Año (365 días):</strong> Solo se aceptarán y guardarán fotos vinculadas a mediciones tomadas en los últimos 365 días. Toda foto con mayor antigüedad será rechazada para evitar sobrecargar el almacenamiento.</li>
                            <li><strong>🔗 Coincidencia con la Base de Datos (sin modificar mediciones):</strong> El nombre de cada archivo se compara contra el campo foto ya registrado en tus mediciones (solo lectura en BD: <strong>nunca modifica ni elimina mediciones</strong>). Si alguna no coincide, podrás vincularla/renombrarla en 1 clic desde el detalle.</li>
                            <li><strong>📦 Formatos soportados:</strong> Puedes subir un archivo comprimido <strong>.ZIP</strong> (recomendado para lotes masivos de miles de fotos) o seleccionar <strong>múltiples imágenes</strong> (.jpg, .jpeg, .png, .webp).</li>
                        </ul>
                    </div>

                    {{-- Zona de carga Drag and Drop --}}
                    <div id="bulkDropZone" class="border border-2 border-dashed rounded-4 p-4 text-center bg-light" style="cursor: pointer; transition: all 0.2s ease;">
                        <input type="file" id="bulkPhotoInput" class="d-none" multiple accept=".zip,.jpg,.jpeg,.png,.webp">
                        <i class="bi bi-file-earmark-zip text-primary" style="font-size: 3rem;"></i>
                        <h6 class="fw-bold mt-2">Arrastra aquí tu archivo .ZIP o tus fotos seleccionadas</h6>
                        <p class="text-muted small mb-3">O haz clic para explorar los archivos de tu equipo</p>
                        <button type="button" class="btn btn-outline-primary btn-sm px-3" onclick="$('#bulkPhotoInput').click()">
                            <i class="bi bi-folder2-open me-1"></i> Seleccionar Archivos
                        </button>
                        <div id="selectedFilesSummary" class="mt-3 text-primary fw-semibold small d-none"></div>
                    </div>

                    {{-- Barra de Progreso --}}
                    <div id="bulkUploadProgressContainer" class="mt-3 d-none">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span id="bulkUploadStatusText">Subiendo y procesando fotos en el servidor...</span>
                            <span id="bulkUploadPercent">0%</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="bulkUploadProgressBar" style="width: 0%;"></div>
                        </div>
                    </div>

                    {{-- Resumen de Resultados tras la Carga --}}
                    <div id="bulkUploadResults" class="mt-3 d-none">
                        <div class="alert alert-success border-success py-2 px-3 small mb-3 d-flex align-items-start gap-2" id="bulkUploadDoneBanner">
                            <i class="bi bi-check-circle-fill fs-5 text-success mt-1"></i>
                            <div>
                                <strong>¡Carga finalizada!</strong> Las fotos marcadas como <strong>Vinculadas</strong> <u>ya fueron subidas y guardadas definitivamente en el servidor</u> (no fue solo un análisis previo). No es necesario volver a presionar el botón de carga a menos que selecciones archivos nuevos.
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-clipboard-data me-1 text-primary"></i> Resumen del Procesamiento:</h6>
                            <span class="badge bg-light text-muted border small" id="bulkUploadTimestamp"></span>
                        </div>
                        <div class="row g-2 text-center small mb-3">
                            <div class="col-6 col-md-3">
                                <div class="p-2 border rounded bg-white shadow-sm">
                                    <div class="text-muted">Total Analizadas</div>
                                    <div class="fs-5 fw-bold text-dark" id="statTotalEvaluated">0</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 border rounded bg-success-subtle text-success border-success shadow-sm">
                                    <div>Vinculadas</div>
                                    <div class="fs-5 fw-bold" id="statLinkedCount">0</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 border rounded bg-warning-subtle text-warning-emphasis border-warning shadow-sm">
                                    <div>&gt; 1 Año (Rechazadas)</div>
                                    <div class="fs-5 fw-bold" id="statRejectedOlder">0</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 border rounded bg-secondary-subtle text-secondary border-secondary shadow-sm">
                                    <div>Sin Coincidencia (BD)</div>
                                    <div class="fs-5 fw-bold" id="statSkippedNoMatch">0</div>
                                </div>
                            </div>
                        </div>

                        {{-- Barra de Acciones del Informe --}}
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 bg-light rounded-3 border mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnToggleBulkPhotoAudit">
                                    <i class="bi bi-list-check me-1"></i> Ver Detalle y Supervisión (<span id="bulkPhotoAuditCount">0</span>)
                                </button>
                                <span class="small text-muted d-none d-md-inline">Revisa el motivo exacto de cada foto</span>
                            </div>
                            <div>
                                <button type="button" class="btn btn-sm btn-success text-white shadow-sm fw-semibold" id="btnDownloadBulkPhotoReport" title="Descargar informe completo en formato Excel / CSV">
                                    <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Descargar Informe Detallado (CSV / Excel)
                                </button>
                            </div>
                        </div>

                        {{-- Panel de Supervisión y Auditoría Detallada --}}
                        <div id="bulkPhotoAuditSection" class="d-none border rounded-3 p-2 p-md-3 bg-white shadow-sm mb-2">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                                <div class="btn-group btn-group-sm" role="group" id="bulkPhotoFilterTabs">
                                    <button type="button" class="btn btn-primary active" data-filter="all">Todas (<span id="tabCountAll">0</span>)</button>
                                    <button type="button" class="btn btn-outline-success" data-filter="linked">Vinculadas (<span id="tabCountLinked">0</span>)</button>
                                    <button type="button" class="btn btn-outline-danger" data-filter="issues">No Vinculadas / Con Problemas (<span id="tabCountIssues">0</span>)</button>
                                </div>
                                <div class="input-group input-group-sm" style="max-width: 220px;">
                                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                    <input type="text" class="form-control" id="bulkPhotoSearchInput" placeholder="Buscar archivo o medidor...">
                                </div>
                            </div>

                            <div class="table-responsive" style="max-height: 240px; overflow-y: auto;">
                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.77rem;" id="bulkPhotoAuditTable">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>Archivo</th>
                                            <th>Estado</th>
                                            <th>Diagnóstico / Motivo</th>
                                            <th>Medidor</th>
                                            <th>Fecha</th>
                                            <th class="text-center">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="bulkPhotoAuditTableBody">
                                        <!-- Renderizado dinámico -->
                                    </tbody>
                                </table>
                            </div>
                            <div class="small text-muted mt-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span id="bulkPhotoTableFooter"></span>
                                <span class="badge bg-light text-muted border">El informe descargable incluye el 100% de los registros</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-muted mb-0" id="bulkPhotoFooterHint" style="font-size: 0.76rem;">
                        <i class="bi bi-info-circle me-1"></i> Al presionar <strong>Subir y Guardar Fotos</strong>, los archivos se validan y se guardan en el servidor en un solo paso.
                    </small>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm d-none" id="btnRetryBulkPhotos" title="Volver a subir este mismo lote (solo útil si modificaste nombres de foto en la BD)">
                            <i class="bi bi-arrow-repeat me-1"></i> Re-subir mismo lote
                        </button>
                        <button type="button" class="btn btn-primary btn-sm px-3" id="btnSubmitBulkPhotos" disabled>
                            <i class="bi bi-cloud-arrow-up me-1"></i> Subir y Guardar Fotos
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Radar Global de Anomalías -->
    <div class="modal fade" id="globalRadarModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="bi bi-radar"></i> Radar Global de Anomalías</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-secondary py-2 px-3 mb-3 pointer-events-none">
                        <strong class="text-danger small"><i class="bi bi-shield-exclamation"></i> ¿Qué hace este Radar?</strong><br>
                        <small class="text-muted" style="font-size: 0.8rem;">
                            Escaneará <b>todos tus medidores</b> utilizando la tasa diaria de consumo y regresará un listado de los medidores que estén arrojando anomalías bajo la sensibilidad especificada.
                        </small>
                    </div>

                    <!-- Configuración del escaneo -->
                    <div class="row align-items-end mb-3 bg-light p-2 rounded mx-0 border">
                        <div class="col-md-3">
                            <label for="radarStartDate" class="form-label mb-1">Cota Inicial</label>
                            <input type="date" class="form-control form-control-sm" id="radarStartDate">
                        </div>
                        <div class="col-md-3">
                            <label for="radarEndDate" class="form-label mb-1">Cota Final</label>
                            <input type="date" class="form-control form-control-sm" id="radarEndDate">
                        </div>
                        <div class="col-md-2">
                            <label for="radarThreshold" class="form-label mb-1 text-danger" title="Salto en la tasa diaria">
                                <i class="bi bi-exclamation-triangle"></i> Anomalía
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="number" class="form-control text-danger fw-bold" id="radarThreshold" value="50" min="1" step="5">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label for="radarStagnation" class="form-label mb-1 text-secondary" title="Alerta si delta es 0 luego de X días">
                                <i class="bi bi-hourglass-top"></i> Estancamiento
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="number" class="form-control text-secondary fw-bold" id="radarStagnation" value="15" min="1" step="1">
                                <span class="input-group-text">Días</span>
                            </div>
                        </div>
                        <div class="col-md-2 d-grid px-1">
                            <button class="btn btn-warning btn-sm" id="btnScanGlobal" title="Iniciar Radar">
                                <i class="bi bi-search"></i> Escanear
                            </button>
                        </div>
                    </div>

                    <div id="radarLoading" class="text-center d-none py-4">
                        <div class="spinner-border text-warning" role="status"></div>
                        <p class="mt-2 text-muted mb-0">Rastreando trazos matemáticos, por favor espere...</p>
                    </div>

                    <div id="radarResults" class="d-none">
                        <hr>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-danger fw-bold mb-0">
                                <i class="bi bi-exclamation-octagon-fill"></i> Novedades Detectadas: <span id="radarCount">0</span>
                            </h6>
                            <div class="input-group input-group-sm w-50">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" id="radarSearch" placeholder="Buscar medidor o ID...">
                            </div>
                        </div>
                        <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr>
                                        <th>Sensor</th>
                                        <th>Incidencias</th>
                                        <th>Acción Directa</th>
                                    </tr>
                                </thead>
                                <tbody id="radarTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Análisis Avanzado por Medidor con Gráfico -->
    <div class="modal fade" id="analyzeSensorModal" tabindex="-1" aria-labelledby="analyzeSensorModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="analyzeSensorModalLabel">
                        <i class="bi bi-bar-chart-fill"></i> Análisis Avanzado: <span id="analyzeSensorName"></span>
                    </h5>
                    <div class="d-flex align-items-center ms-auto">
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body">
                    <div id="metaLoadingStatus" class="text-center text-muted small mb-2 d-none">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        Sincronizando fechas disponibles...
                    </div>

                    <div id="metaAvailableDates" class="alert alert-info py-1 px-3 mb-3 d-none">
                        <strong>Fechas disponibles:</strong> entre <span id="metaFirstDate"></span> y <span id="metaLastDate"></span>
                    </div>

                    <!-- Configuración del rango -->
                    <div class="row align-items-end mb-3 bg-light p-2 rounded mx-0 border">
                        <div class="col-md-3">
                            <label for="analyzeStartDate" class="form-label mb-1">Inicio</label>
                            <input type="date" class="form-control form-control-sm" id="analyzeStartDate">
                        </div>
                        <div class="col-md-3">
                            <label for="analyzeEndDate" class="form-label mb-1">Corte</label>
                            <input type="date" class="form-control form-control-sm" id="analyzeEndDate">
                        </div>
                        <div class="col-md-2">
                            <label for="analyzeThreshold" class="form-label mb-1 text-danger small">
                                <i class="bi bi-exclamation-triangle"></i> Anomalía
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="number" class="form-control text-danger fw-bold" id="analyzeThreshold" value="50" min="1" step="5">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="analyzeStagnation" class="form-label mb-1 text-secondary small">
                                <i class="bi bi-hourglass-top"></i> Estancamiento
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="number" class="form-control text-secondary fw-bold" id="analyzeStagnation" value="15" min="1" step="1">
                                <span class="input-group-text">Días</span>
                            </div>
                        </div>
                        <div class="col-md-1 d-grid px-1">
                            <button class="btn btn-primary btn-sm" id="btnCalculateRange" title="Calcular Rango">
                                <i class="bi bi-play-fill"></i>
                            </button>
                        </div>
                    </div>

                    <input type="hidden" id="analyzeSensorId" value="">

                    <!-- Resultados del Dashboard Analítico -->
                    <div id="analyzeResults" class="d-none">
                        <div class="row g-2 mb-3">
                            <div class="col-md-12 mb-1">
                                <div class="card border-dark shadow-sm" style="background-color: #f8f9fa;">
                                    <div class="card-body text-center py-2">
                                        <h6 class="text-muted mb-0"><i class="bi bi-cash-coin"></i> Facturación Total Estimada</h6>
                                        <h3 class="text-dark my-1 fw-bold" id="resFinalBilledTotal">0</h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card h-100 border-info shadow-sm">
                                    <div class="card-body text-center p-2">
                                        <h6 class="text-muted mb-1" style="font-size: 0.8rem;"><i class="bi bi-speedometer2"></i> Consumo Lote</h6>
                                        <h4 class="text-info my-1 fw-bold" id="resTotalDelta">0</h4>
                                        <p class="mb-0 text-muted" style="font-size: 0.65rem;"><span id="resMeasurementsCount" class="fw-bold"></span> lect.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card h-100 border-success shadow-sm" style="background-color: #f0fdf4;">
                                    <div class="card-body text-center p-2">
                                        <h6 class="text-success mb-1" style="font-size: 0.8rem;"><i class="bi bi-tree-fill"></i> Cargos Comunes</h6>
                                        <h4 class="text-success my-1 fw-bold" id="resCommunityContribution">0</h4>
                                        <p class="mb-0 text-muted" style="font-size: 0.65rem;">+ Prorrateado</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card h-100 border-secondary shadow-sm">
                                    <div class="card-body text-center p-2">
                                        <h6 class="text-muted mb-1" style="font-size: 0.8rem;"><i class="bi bi-calendar3"></i> Prom. Diario</h6>
                                        <h4 class="text-secondary my-1 fw-bold" id="resDailyAvg">0</h4>
                                        <p class="mb-0 text-muted" style="font-size: 0.65rem;"><span id="resDaysBetween"></span> días</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Gráfico Chart.js -->
                        <div class="card shadow-sm border-0 mb-2">
                            <div class="card-body p-2" style="position: relative; height: 230px; width: 100%;">
                                <canvas id="evolutionChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <div id="analyzeLoading" class="text-center d-none py-4">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2 text-muted mb-0">Calculando analíticas y dibujando trazados...</p>
                    </div>
                </div>
                <div class="modal-footer p-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Enviar Liquidación / Informe por WhatsApp -->
    <div class="modal fade" id="whatsappSendModal" tabindex="-1" aria-labelledby="whatsappSendModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-success text-white p-3 px-4">
                    <h5 class="modal-title fw-bold" id="whatsappSendModalLabel">
                        <i class="bi bi-whatsapp me-2"></i>Enviar Liquidación por WhatsApp
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-3 p-3 bg-light rounded-3 border">
                        <div class="bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                            <i class="bi bi-speedometer2 fs-4"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark fs-6" id="waSensorTitle">Sensor</div>
                            <small class="text-muted" id="waSensorSubtitle">Grupo</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="waPhoneNumber" class="form-label fw-semibold">
                            <i class="bi bi-telephone-fill text-success me-1"></i> Número de WhatsApp del Propietario / Residente
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-phone"></i></span>
                            <input type="text" class="form-control" id="waPhoneNumber" placeholder="Ej: 5491122334455 o 1122334455">
                        </div>
                        <div id="waPhoneStatusNotice" class="form-text small mt-1"></div>
                    </div>

                    <div class="mb-3">
                        <label for="waMessageText" class="form-label fw-semibold">
                            <i class="bi bi-chat-text text-primary me-1"></i> Mensaje a Enviar
                        </label>
                        <textarea class="form-control font-monospace" id="waMessageText" rows="7" style="font-size: 0.82rem; line-height: 1.5;"></textarea>
                        <div class="form-text small text-muted mt-1">
                            <i class="bi bi-info-circle me-1"></i> El mensaje incluye el enlace al visor oficial con foto del medidor para que el vecino audite su consumo.
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-3 px-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success rounded-pill px-4 fw-semibold" id="btnConfirmSendWhatsApp">
                        <i class="bi bi-whatsapp me-1"></i> Abrir WhatsApp (Web / App)
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Vincular y Renombrar Foto No Coincidente -->
    <div class="modal fade" id="linkUnmatchedPhotoModal" tabindex="-1" aria-hidden="true" style="z-index: 1065;">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-link-45deg text-warning me-2"></i> Vincular / Renombrar Foto No Coincidente
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 mb-3">
                        <div>
                            <span class="small text-muted d-block">Archivo físico subido sin coincidencia:</span>
                            <strong class="text-primary" id="linkUnmatchedFilename">-</strong>
                        </div>
                        <span class="badge bg-warning text-dark">Renombrado inteligente en servidor</span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">1. Buscar medición destino (por medidor, lote, identificador, fecha o nombre de foto en BD)</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control" id="linkUnmatchedSearchInput" placeholder="Ej: 100, San Gabriel, 2026-06, A16F...">
                            <button class="btn btn-primary" type="button" id="btnSearchUnmatchedTarget">Buscar</button>
                        </div>
                    </div>

                    <div class="table-responsive border rounded mb-3" style="max-height: 230px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.8rem;">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width: 32px;"></th>
                                    <th>ID</th>
                                    <th>Medidor / Identificador</th>
                                    <th>Fecha</th>
                                    <th>Valor</th>
                                    <th>Nombre Foto en BD</th>
                                </tr>
                            </thead>
                            <tbody id="linkUnmatchedResultsBody">
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-3">
                                        Escribe un criterio o haz clic en Buscar para listar mediciones.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3 bg-light rounded border mb-2">
                        <label class="form-label fw-bold small mb-2">2. ¿Cómo deseas empatar el nombre entre la BD y el archivo físico?</label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="linkNamingMode" id="linkModeKeepDb" value="keep_db_name" checked>
                            <label class="form-check-label small" for="linkModeKeepDb">
                                <strong>Renombrar el archivo físico en el servidor al nombre guardado en la BD</strong>
                                <span class="text-muted d-block" id="linkModeKeepDbHint">El archivo subido se guardará físicamente con el nombre que ya espera la tabla en BD (si la medición no tiene nombre, conservará el nombre subido).</span>
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="linkNamingMode" id="linkModeKeepUploaded" value="keep_uploaded_name">
                            <label class="form-check-label small" for="linkModeKeepUploaded">
                                <strong>Conservar el nombre del archivo subido y actualizar el campo en la BD</strong>
                                <span class="text-muted d-block">La imagen se guardará con su nombre físico actual y se actualizará el registro en la BD para que apunte a ella.</span>
                            </label>
                        </div>
                    </div>

                    <div id="linkUnmatchedFeedback" class="mt-2 d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success btn-sm fw-bold" id="btnConfirmLinkUnmatchedPhoto" disabled>
                        <i class="bi bi-check2-circle me-1"></i> Vincular y Guardar en Servidor
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Barra de acciones flotante (se muestra al seleccionar filas) -->
    <!-- Modal Gestor de Memorias de Filtros -->
    <div class="modal fade" id="filterMemoriesModal" tabindex="-1" aria-labelledby="filterMemoriesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="filterMemoriesModalLabel">
                        <i class="bi bi-bookmarks-fill me-2"></i> Gestor de Memorias de Filtros
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <!-- Guardar filtro actual -->
                    <div class="card border-primary-subtle bg-light mb-3">
                        <div class="card-body p-3">
                            <h6 class="fw-bold text-primary mb-2">
                                <i class="bi bi-bookmark-plus-fill me-1"></i> Guardar filtro actual como memoria
                            </h6>
                            <div class="small text-muted mb-2 p-2 bg-white border rounded" id="filterMemoryCurrentPreview">
                                Mostrando todas las mediciones (sin filtros activos).
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-md-5">
                                    <label for="filterMemoryNameInput" class="form-label small fw-semibold mb-1">Nombre de la memoria <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" id="filterMemoryNameInput" maxlength="120"
                                        placeholder="Ej: Barrio Talar · Consumos Negativos">
                                </div>
                                <div class="col-md-4">
                                    <label for="filterMemoryNoteInput" class="form-label small fw-semibold mb-1">Nota breve (opcional)</label>
                                    <input type="text" class="form-control form-control-sm" id="filterMemoryNoteInput" maxlength="300"
                                        placeholder="Ej: Revisión mensual de cierre">
                                </div>
                                <div class="col-md-3 d-grid">
                                    <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnSaveFilterMemorySubmit">
                                        <i class="bi bi-save me-1"></i> Guardar Memoria
                                    </button>
                                </div>
                            </div>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="filterMemoryPinnedInput">
                                <label class="form-check-label small text-muted" for="filterMemoryPinnedInput">
                                    <i class="bi bi-star-fill text-warning me-1"></i> Fijar como favorita (aparece primera en la lista)
                                </label>
                            </div>
                            <div id="filterMemoryFeedback" class="mt-2 d-none"></div>
                        </div>
                    </div>

                    <!-- Listado de memorias guardadas -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-collection me-1 text-primary"></i> Mis Memorias Guardadas (<span id="filterMemoriesModalCount">0</span>)
                        </h6>
                        <div class="input-group input-group-sm" style="max-width: 240px;">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" class="form-control" id="filterMemoriesSearchInput" placeholder="Buscar memoria...">
                        </div>
                    </div>

                    <div id="filterMemoriesModalList" class="d-flex flex-column gap-2" style="max-height: 320px; overflow-y: auto;">
                        <div class="text-center text-muted small py-4 border rounded bg-white">
                            No tenés memorias de filtros guardadas todavía.
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 d-flex justify-content-between align-items-center">
                    <small class="text-muted"><i class="bi bi-cloud-check me-1 text-success"></i> Tus memorias se sincronizan con tu cuenta.</small>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <div id="bulkActionsBar"
        class="position-fixed bottom-0 start-50 translate-middle-x mb-4 shadow rounded px-4 py-3 bg-white"
        style="display: none; z-index: 1050; border: 1px solid #dee2e6;">
        <div class="d-flex align-items-center gap-3">
            <span class="fw-bold" id="selectedCount">0 seleccionados</span>
            <button class="btn btn-success btn-sm" id="btnBulkExportExcel" title="Exportar únicamente los registros seleccionados">
                <i class="bi bi-file-earmark-excel me-1"></i> Exportar Seleccionados
            </button>
            <button class="btn btn-danger btn-sm" id="btnBulkDelete">
                <i class="bi bi-trash"></i> Eliminar Selección
            </button>
            <button type="button" class="btn-close ms-2" id="btnHideBulkActions" aria-label="Cerrar"></button>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        $(document).ready(function () {
            let currentPage = 1;
            const itemsPerPage = 10;
            let showErrors = false;
            let currentErrorType = null;
            let errorStats = null;
            let filterOnlyCommunity = false;
            let currentSortField = 'measured_at';
            let currentSortDirection = 'desc';
            let totalFilteredRecords = 0;
            let selectAllFilteredMode = false;
            let lastFilterParams = {};

            // Helpers para interpretación semántica en lenguaje natural
            function escapeHtml(text) {
                if (!text) return '';
                return text.toString()
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function formatNumberLatin(val, decimals = 2) {
                if (val === null || val === undefined || isNaN(val) || val === '') return '0,00';
                return Number(val).toLocaleString('es-ES', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                });
            }
            window.formatNumberLatin = formatNumberLatin;

            function formatDateHuman(d) {
                if (!d) return '';
                const parts = d.split('-');
                if (parts.length === 3) return `${parts[2]}/${parts[1]}/${parts[0]}`;
                return d;
            }

            function updateSemanticQueryTranslation() {
                const parts = [];

                // Grupo
                const groupVal = $('#groupFilter').val();
                if (groupVal) {
                    const groupText = $('#groupFilter option:selected').text().trim();
                    parts.push(`del grupo <strong>${escapeHtml(groupText)}</strong>`);
                }

                // Plantilla
                const tmplVal = $('#templateFilter').val();
                if (tmplVal) {
                    const tmplText = $('#templateFilter option:selected').text().trim();
                    parts.push(`con plantilla <strong>${escapeHtml(tmplText)}</strong>`);
                }

                // Sensor
                const sensorVal = $('#sensorFilter').val();
                if (sensorVal) {
                    const sensorText = $('#sensorFilter option:selected').text().trim();
                    parts.push(`del medidor <strong>${escapeHtml(sensorText)}</strong>`);
                }

                // Identificador / Sensor / ID / Foto
                const identifier = $('#identifierFilter').val() ? $('#identifierFilter').val().trim() : '';
                if (identifier) {
                    parts.push(`que coincida con ID / Sensor / Foto <strong>"${escapeHtml(identifier)}"</strong>`);
                }

                // Campo Dinámico
                const customVal = $('#customValuesInput').val() ? $('#customValuesInput').val().trim() : '';
                if (customVal) {
                    const customField = $('#customFieldSelect').val();
                    const customFieldText = customField ? $('#customFieldSelect option:selected').text().trim() : 'atributo dinámico';
                    const customOp = $('#customOperatorSelect').val();
                    let opDesc = '';
                    if (customOp === 'or') {
                        opDesc = `donde <strong>${escapeHtml(customFieldText)}</strong> sea cualquiera de: <em>"${escapeHtml(customVal)}"</em> (trae ambos lotes/valores)`;
                    } else if (customOp === 'and') {
                        const hasMultiple = customVal.includes(',') || customVal.toLowerCase().includes(' or ') || customVal.toLowerCase().includes(' and ') || customVal.toLowerCase().includes(' y ');
                        opDesc = `donde el <strong>mismo</strong> campo <strong>${escapeHtml(customFieldText)}</strong> contenga simultáneamente todas las palabras: <em>"${escapeHtml(customVal)}"</em>`;
                        if (hasMultiple && customField) {
                            opDesc += ` <span class="badge bg-warning text-dark"><i class="bi bi-info-circle"></i> Si buscas traer varios lotes a la vez, usa "Coincide con alguno (Lista)"</span>`;
                        }
                    } else if (customOp === 'exact') {
                        opDesc = `donde <strong>${escapeHtml(customFieldText)}</strong> sea exactamente: <em>"${escapeHtml(customVal)}"</em>`;
                    } else if (customOp === 'not') {
                        opDesc = `donde <strong>${escapeHtml(customFieldText)}</strong> excluya: <em>"${escapeHtml(customVal)}"</em>`;
                    }
                    parts.push(opDesc);
                }

                // Estado de auditoría
                const errorType = $('#errorFilter').val();
                if (errorType) {
                    const errorLabels = {
                        'first_measurement': '1ra Medición (inicial)',
                        'negative_consumption': 'Aviso de Consumo Negativo',
                        'inconsistent_date': 'Aviso de Fecha Desfasada',
                        'valid': 'Válidas (sin anomalías)',
                        'any_error': 'cualquier anomalía'
                    };
                    parts.push(`con estado de auditoría <strong>${errorLabels[errorType] || errorType}</strong>`);
                }

                // Foto
                const photo = $('#photoFilter').val();
                if (photo === 'with_photo') {
                    parts.push(`que <strong>tienen fotografía adjunta</strong>`);
                } else if (photo === 'without_photo') {
                    parts.push(`que <strong>no tienen fotografía</strong>`);
                }

                // Consumo / Costo
                const consumption = $('#consumptionFilter').val();
                if (consumption) {
                    const consumptionLabels = {
                        'positive': 'con consumo positivo (&gt; 0)',
                        'zero': 'con consumo nulo (= 0)',
                        'negative': 'con consumo negativo (&lt; 0)',
                        'with_cost': 'con tarifa de costo configurada',
                        'without_cost': 'sin tarifa de costo'
                    };
                    parts.push(`<strong>${consumptionLabels[consumption] || consumption}</strong>`);
                }

                // Fechas
                const dateFrom = $('#dateFrom').val();
                const dateTo = $('#dateTo').val();
                if (dateFrom && dateTo) {
                    parts.push(`registradas entre el <strong>${formatDateHuman(dateFrom)}</strong> y el <strong>${formatDateHuman(dateTo)}</strong>`);
                } else if (dateFrom) {
                    parts.push(`registradas desde el <strong>${formatDateHuman(dateFrom)}</strong>`);
                } else if (dateTo) {
                    parts.push(`registradas hasta el <strong>${formatDateHuman(dateTo)}</strong>`);
                }

                // Áreas Comunes
                if (filterOnlyCommunity) {
                    parts.push(`exclusivamente de <strong>Áreas Comunes</strong>`);
                }

                let message = '';
                if (parts.length === 0) {
                    message = 'Mostrando <strong>todas las mediciones</strong> registradas en el sistema (sin restricciones).';
                } else {
                    message = 'Buscando mediciones ' + parts.join(', ') + '.';
                }

                $('#semanticQueryText').html(message);
            }

            // Función para cargar mediciones desde la API
            function loadMeasurements() {
                const sensorId = $('#sensorFilter').val();
                const identifier = $('#identifierFilter').val();
                const groupId = $('#groupFilter').val();
                const templateId = $('#templateFilter').val();
                const errorType = $('#errorFilter').val();
                const hasPhoto = $('#photoFilter').val();
                const consumptionType = $('#consumptionFilter').val();
                const dateFrom = $('#dateFrom').val();
                const dateTo = $('#dateTo').val();
                const search = $('#searchInput').val();
                const customField = $('#customFieldSelect').val();
                const customOperator = $('#customOperatorSelect').val();
                const customValues = $('#customValuesInput').val();

                const params = {
                    page: currentPage,
                    per_page: itemsPerPage,
                    sort_field: currentSortField,
                    sort_direction: currentSortDirection
                };

                if (sensorId) params.sensor_id = sensorId;
                if (identifier) params.identifier = identifier;
                if (groupId) params.group_id = groupId;
                if (templateId) params.template_id = templateId;
                if (errorType) params.error_type = errorType;
                if (hasPhoto) params.has_photo = hasPhoto;
                if (consumptionType) params.consumption_type = consumptionType;
                if (dateFrom) params.date_from = dateFrom;
                if (dateTo) params.date_to = dateTo;
                if (search) params.search = search;
                if (filterOnlyCommunity) params.is_community = 1;

                if (customValues) {
                    params.custom_values = customValues;
                    params.custom_field = customField || '';
                    params.custom_operator = customOperator || 'or';
                    const fieldLabel = customField
                        ? ($('#customFieldSelect option:selected').text().trim() || customField.replace(/^(meta:|data:|col:)/, '').replace(/_/g, ' '))
                        : 'Cualquier campo';
                    $('#activeAdvancedFiltersBadge').text(`${fieldLabel} (${customOperator.toUpperCase()}): "${customValues}"`).removeClass('d-none');
                } else {
                    $('#activeAdvancedFiltersBadge').addClass('d-none');
                }

                // Guardar copia limpia de los filtros activos (sin paginación) para acciones masivas sobre todos los filtrados
                lastFilterParams = Object.assign({}, params);
                delete lastFilterParams.page;
                delete lastFilterParams.per_page;
                delete lastFilterParams.sort_field;
                delete lastFilterParams.sort_direction;
                selectAllFilteredMode = false;

                updateSemanticQueryTranslation();

                // Registrar automáticamente como "Último filtro" cuando hay al menos un criterio activo
                if (typeof recordLastAppliedFilterIfActive === 'function') {
                    recordLastAppliedFilterIfActive();
                }

                $.ajax({
                    url: '/api/measurements',
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    },
                    data: params,
                    beforeSend: function () {
                        $('#measurementsTableBody').html(`
                            <tr>
                                <td colspan="12" class="text-center">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Cargando...</span>
                                    </div> Cargando mediciones...
                                </td>
                            </tr>
                        `);
                    },
                    success: function (response) {
                        if (response.success) {
                            if (response.error_stats) {
                                errorStats = response.error_stats;
                                updateErrorStats(errorStats);
                            }

                            // Actualizar opciones agrupadas (Campos del Medidor + Plantilla + Columnas de la Tabla)
                            if (Array.isArray(response.available_extra_fields) || Array.isArray(response.available_template_fields)) {
                                const currentCustomField = $('#customFieldSelect').val();
                                const extraFields = response.available_extra_fields || [];
                                const templateFields = response.available_template_fields || [];

                                let selectHtml = '<option value="">-- Cualquier campo (Medidor o Medición) --</option>';

                                if (extraFields.length > 0) {
                                    selectHtml += '<optgroup label="Campos del Medidor (Metadata)">';
                                    extraFields.forEach(f => {
                                        const val = 'meta:' + f;
                                        const lbl = f.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                                        const isSel = (currentCustomField === val || currentCustomField === f) ? 'selected' : '';
                                        selectHtml += `<option value="${escapeHtml(val)}" ${isSel}>${escapeHtml(lbl)}</option>`;
                                    });
                                    selectHtml += '</optgroup>';
                                }

                                if (templateFields.length > 0) {
                                    selectHtml += '<optgroup label="Campos de la Plantilla (Medición)">';
                                    templateFields.forEach(f => {
                                        const val = 'data:' + f;
                                        const lbl = f.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                                        const isSel = currentCustomField === val ? 'selected' : '';
                                        selectHtml += `<option value="${escapeHtml(val)}" ${isSel}>${escapeHtml(lbl)}</option>`;
                                    });
                                    selectHtml += '</optgroup>';
                                }

                                const baseCols = [
                                    { val: 'col:sensor_name', lbl: 'Nombre del Medidor' },
                                    { val: 'col:identifier', lbl: 'Identificador' },
                                    { val: 'col:group_name', lbl: 'Grupo' },
                                    { val: 'col:valor', lbl: 'Valor (Lectura)' },
                                    { val: 'col:foto', lbl: 'Foto (Nombre de archivo)' }
                                ];
                                selectHtml += '<optgroup label="Columnas de la Tabla">';
                                baseCols.forEach(c => {
                                    const isSel = currentCustomField === c.val ? 'selected' : '';
                                    selectHtml += `<option value="${c.val}" ${isSel}>${c.lbl}</option>`;
                                });
                                selectHtml += '</optgroup>';

                                $('#customFieldSelect').html(selectHtml);
                            }

                            const groupExtraFields = response.group_extra_fields || [];
                            totalFilteredRecords = (response.meta && typeof response.meta.total === 'number')
                                ? response.meta.total
                                : (Array.isArray(response.data) ? response.data.length : 0);
                            renderTableHeaders(groupExtraFields);
                            renderMeasurements(response.data, groupExtraFields);
                            renderPagination(response.meta);

                            // Restablecer checkboxes al cargar nueva tabla
                            selectAllFilteredMode = false;
                            $('#selectAllMeasurements').prop('checked', false);
                            updateBulkActionsVisibility();
                        } else {
                            showError(response.message || 'Error al cargar mediciones');
                        }
                    },
                    error: function (xhr) {
                        console.error('Error cargando mediciones:', xhr);
                        const totalColspan = 12 + activeGroupExtraFields.length;
                        $('#measurementsTableBody').html(`
                            <tr>
                                <td colspan="${totalColspan}" class="text-center text-danger py-4">
                                    <i class="bi bi-exclamation-triangle"></i> Error al cargar las mediciones. Por favor, intente de nuevo.
                                </td>
                            </tr>
                        `);
                    }
                });
            }

            // Función para escapar HTML de forma segura
            function escapeHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            // Función para mostrar errores
            function showError(message) {
                const totalColspan = 12 + activeGroupExtraFields.length;
                $('#measurementsTableBody').html(`
                    <tr>
                        <td colspan="${totalColspan}" class="text-center text-danger py-4">
                            <i class="bi bi-exclamation-triangle"></i> ${escapeHtml(message)}
                        </td>
                    </tr>
                `);
            }

            // Función para actualizar estadísticas de errores y alertas visuales
            function updateErrorStats(stats) {
                const negCount = parseInt(stats.negative_consumption) || 0;
                const dateCount = parseInt(stats.inconsistent_date) || 0;
                const firstCount = parseInt(stats.first_measurement) || 0;
                const validCount = parseInt(stats.valid) || 0;

                $('#negativeConsumptionCount').text(negCount);
                $('#inconsistentDateCount').text(dateCount);
                $('#noPreviousCount').text(firstCount);
                $('#validMeasurementsCount').text(validCount);

                // Actualizar textos en el desplegable de filtro de Estado
                $('#errorFilter option[value="negative_consumption"]').text(`Aviso Consumo (${negCount})`);
                $('#errorFilter option[value="inconsistent_date"]').text(`Aviso Fecha (${dateCount})`);
                $('#errorFilter option[value="first_measurement"]').text(`1ra Medición (${firstCount})`);

                // Actualizar ítem de Auditoría dentro del menú Acciones + indicador discreto en el botón Acciones
                if (negCount > 0) {
                    $('#toggleErrors')
                        .attr('title', `Atención: Hay ${negCount} consumo(s) negativo(s) pendientes de revisión`);
                    $('#toggleErrorsIcon')
                        .removeClass('bi-exclamation-triangle-fill bi-shield-check text-warning text-success')
                        .addClass('bi-exclamation-octagon-fill text-danger');
                    $('#auditBadge')
                        .removeClass('d-none bg-warning text-dark bg-success text-white')
                        .addClass('bg-danger text-white fw-semibold')
                        .html(`<i class="bi bi-exclamation-circle-fill me-1"></i>${negCount} crítico(s)`);
                    $('#actionsAuditPill')
                        .removeClass('d-none bg-warning text-dark')
                        .addClass('bg-danger text-white')
                        .text(negCount);
                } else if (dateCount > 0) {
                    $('#toggleErrors')
                        .attr('title', `Aviso: Hay ${dateCount} fecha(s) desfasada(s)`);
                    $('#toggleErrorsIcon')
                        .removeClass('bi-exclamation-octagon-fill bi-shield-check text-danger text-success')
                        .addClass('bi-exclamation-triangle-fill text-warning');
                    $('#auditBadge')
                        .removeClass('d-none bg-danger text-white bg-success')
                        .addClass('bg-warning text-dark fw-semibold')
                        .text(`${dateCount} aviso(s)`);
                    $('#actionsAuditPill')
                        .removeClass('d-none bg-danger text-white')
                        .addClass('bg-warning text-dark')
                        .text(dateCount);
                } else {
                    $('#toggleErrors')
                        .attr('title', 'Todas las mediciones son consistentes y válidas');
                    $('#toggleErrorsIcon')
                        .removeClass('bi-exclamation-octagon-fill bi-exclamation-triangle-fill text-danger text-warning')
                        .addClass('bi-shield-check text-success');
                    $('#auditBadge')
                        .removeClass('d-none bg-danger bg-warning text-dark')
                        .addClass('bg-success text-white fw-semibold')
                        .html('<i class="bi bi-check-lg"></i> OK');
                    $('#actionsAuditPill').addClass('d-none').text('0');
                }
            }

            // Función para obtener campos dinámicos del sensor
            function getSensorDynamicFields(sensor) {
                if (!sensor) return {};
                const fields = {};
                if (sensor.numero_lote) fields.numero_lote = sensor.numero_lote;
                if (sensor.codigo_medidor) fields.codigo_medidor = sensor.codigo_medidor;
                if (sensor.numero_serie) fields.numero_serie = sensor.numero_serie;
                return fields;
            }

            let activeGroupExtraFields = [];

            // Renderizar dinámicamente los encabezados de la tabla
            function renderTableHeaders(groupExtraFields) {
                activeGroupExtraFields = groupExtraFields || [];

                const getSortIcon = (field) => {
                    if (currentSortField === field) {
                        return currentSortDirection === 'asc'
                            ? '<i class="bi bi-arrow-up text-primary ms-1" style="font-size: 0.75rem;"></i>'
                            : '<i class="bi bi-arrow-down text-primary ms-1" style="font-size: 0.75rem;"></i>';
                    }
                    return '<i class="bi bi-arrow-down-up text-muted ms-1" style="font-size: 0.75rem;"></i>';
                };

                let headersHtml = `
                    <th style="width: 40px; text-align: center;">
                        <input class="form-check-input" type="checkbox" id="selectAllMeasurements">
                    </th>
                    <th class="sortable" data-field="sensor_id" style="cursor: pointer;">
                        Sensor ${getSortIcon('sensor_id')}
                    </th>
                    <th class="sortable" data-field="identifier" style="cursor: pointer;">
                        Identificador ${getSortIcon('identifier')}
                    </th>
                    <th class="sortable" data-field="group_name" style="cursor: pointer;">
                        Grupo ${getSortIcon('group_name')}
                    </th>
                `;

                // Columnas dinámicas contextuales si se filtró por un grupo específico (ahora ordenables)
                activeGroupExtraFields.forEach(field => {
                    const label = field.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                    const sortKey = 'extra:' + field;
                    headersHtml += `
                        <th class="sortable bg-primary-subtle text-primary border-primary text-nowrap" data-field="${sortKey}" style="cursor: pointer;" title="Hacer clic para ordenar naturalmente por ${escapeHtml(label)}">
                            <i class="bi bi-tag-fill me-1" style="font-size: 0.72rem;"></i>${escapeHtml(label)} ${getSortIcon(sortKey)}
                        </th>
                    `;
                });

                headersHtml += `
                    <th>Plantilla</th>
                    <th class="sortable" data-field="valor" style="cursor: pointer;">
                        Valor ${getSortIcon('valor')}
                    </th>
                    <th>Datos Dinámicos (Medición)</th>
                    <th class="sortable" data-field="measured_at" style="cursor: pointer;">
                        Fecha ${getSortIcon('measured_at')}
                    </th>
                    <th>Consumo / Costo</th>
                    <th>Estado</th>
                    <th>Foto</th>
                    <th>Acciones</th>
                `;

                $('#measurementsTable thead tr').html(headersHtml);

                // Reasociar eventos de ordenamiento y selección general
                $('#selectAllMeasurements').off('change').on('change', function () {
                    const isChecked = $(this).prop('checked');
                    selectAllFilteredMode = false;
                    $('.measurement-checkbox').prop('checked', isChecked);
                    updateBulkActionsVisibility();
                });

                $('.sortable').off('click').on('click', function () {
                    const field = $(this).data('field');
                    if (currentSortField === field) {
                        currentSortDirection = currentSortDirection === 'asc' ? 'desc' : 'asc';
                    } else {
                        currentSortField = field;
                        currentSortDirection = 'asc';
                    }
                    loadMeasurements();
                });
            }

            // Función para renderizar mediciones
            function renderMeasurements(measurements, groupExtraFields) {
                const extraCols = groupExtraFields || [];
                const totalColspan = 12 + extraCols.length;

                if (!measurements || measurements.length === 0) {
                    $('#measurementsTableBody').html(`
                        <tr>
                            <td colspan="${totalColspan}" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i> No se encontraron mediciones
                            </td>
                        </tr>
                    `);
                    return;
                }

                let html = '';
                measurements.forEach(measurement => {
                    const data = measurement.data || {};

                    // ✅ Obtener el campo principal según el tipo de plantilla
                    const mainField = getMainField(measurement);
                    const value = data[mainField] ?? 'N/A';

                    // ✅ Obtener la unidad
                    const unit = getUnit(measurement);

                    const date = new Date(measurement.measured_at).toLocaleString('es-ES');
                    let photoPath = null;
                    if (data.foto && data.foto !== 'Sin Foto') {
                        photoPath = data.foto.startsWith('/') ? data.foto : `/${data.foto}`;
                    }

                    const status = getMeasurementStatus(measurement);
                    const statusBadge = getStatusBadge(status);
                    const consumption = measurement.consumption !== undefined ? measurement.consumption : 'N/A';
                    const consumptionClass = consumption < 0 ? 'text-danger fw-bold' : '';

                    let consumptionCellHtml = '';
                    if (consumption === 'N/A' || measurement.error_type === 'first_measurement') {
                        consumptionCellHtml = '<span class="badge bg-secondary">Inicial (0)</span>';
                    } else {
                        const badgeColor = consumption < 0 ? 'danger' : 'success';
                        consumptionCellHtml = `<span class="badge bg-${badgeColor}">${consumption > 0 ? '+' : ''}${formatNumberLatin(consumption)} ${unit}</span>`;
                    }
                    if (measurement.days_between) {
                        consumptionCellHtml += `<div class="text-muted mt-1" style="font-size:0.68rem;"><i class="bi bi-clock-history"></i> ${measurement.days_between} días (prom: ${measurement.daily_average || 0}/d)</div>`;
                    }
                    if (measurement.cost !== null && measurement.cost !== undefined) {
                        consumptionCellHtml += `<div class="text-success fw-bold mt-1" style="font-size:0.72rem;"><i class="bi bi-cash-stack"></i> $${Number(measurement.cost).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${escapeHtml(measurement.currency || 'ARS')}</div>`;
                    }

                    // ✅ Datos del sensor desde campos explícitos del API
                    const sensor = measurement.sensor || {};
                    const sensorName = sensor.name || 'N/A';
                    const sensorIdentifier = measurement.sensor_identifier || sensor.identifier || '';
                    const groupName = measurement.group_name || sensor.group?.name || 'Sin grupo';
                    const templateName = measurement.template_name || '';
                    const templateType = measurement.template_type || '';

                    // ✅ Campos extra del sensor (Metadata)
                    const extraFields = measurement.sensor_extra_fields || {};
                    const extraCount = Object.keys(extraFields).length;
                    const metaJsonSafe = escapeHtml(JSON.stringify(extraFields));

                    // ✅ Sensor display: limpio y compacto para no deformar celdas ni saturar con 25 badges
                    let sensorDisplay = `<span class="sensor-name">${escapeHtml(sensorName)}</span>`;
                    if (extraCount > 0 && extraCols.length === 0) {
                        // En vista unificada, mostrar enlace compacto y elegante para abrir la ficha de atributos
                        sensorDisplay += `
                            <a href="#" class="viewSensorMetaBtn text-decoration-none small text-muted d-inline-flex align-items-center mt-1" 
                               data-sensor-name="${escapeHtml(sensorName)}" 
                               data-sensor-id="${escapeHtml(sensorIdentifier)}" 
                               data-meta='${metaJsonSafe}'
                               title="Ver los ${extraCount} campos personalizados asignados a este sensor">
                                <i class="bi bi-tags text-primary me-1"></i> ${extraCount} atributos
                            </a>
                        `;
                    }

                    // ✅ Columnas dinámicas si se filtró por grupo específico
                    let dynamicCellsHtml = '';
                    extraCols.forEach(k => {
                        const val = (extraFields[k] !== undefined && extraFields[k] !== null && extraFields[k] !== '') ? extraFields[k] : '—';
                        dynamicCellsHtml += `<td class="text-nowrap fw-semibold text-dark">${escapeHtml(String(val))}</td>`;
                    });

                    // ✅ Construir label de plantilla
                    let templateDisplay = templateName || templateType || 'N/A';
                    if (templateName && templateType && templateName !== templateType) {
                        templateDisplay = `<span class="sensor-name">${escapeHtml(templateName)}</span><span class="sensor-identifier">${escapeHtml(templateType)}</span>`;
                    }

                    // ✅ Agregar datos dinámicos de la medición (excluyendo el campo principal y foto)
                    let measurementDataHtml = [];
                    Object.keys(data).forEach(k => {
                        if (k !== mainField && k !== 'foto' && k !== 'foto_evidencia') {
                            const lbl = k.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                            measurementDataHtml.push(`<div><strong>${escapeHtml(lbl)}:</strong> ${escapeHtml(String(data[k]))}</div>`);
                        }
                    });
                    const measurementDataDisplay = measurementDataHtml.length > 0 ? `<div style="font-size:0.75rem; color:#495057;">${measurementDataHtml.join('')}</div>` : '<span class="text-muted small">N/A</span>';

                    html += `
                                                                                            <tr class="${status === 'valid' ? '' : 'table-warning'}">
                                                                                                <td class="text-center">
                                                                                                    <input class="form-check-input measurement-checkbox" type="checkbox" value="${measurement.id}">
                                                                                                </td>
                                                                                                <td>
                                                                                                    <div class="sensor-info">${sensorDisplay}</div>
                                                                                                </td>
                                                                                                <td><code>${sensorIdentifier || '—'}</code></td>
                                                                                                <td>${groupName}</td>
                                                                                                ${dynamicCellsHtml}
                                                                                                <td><div class="sensor-info">${templateDisplay}</div></td>
                                                                                                <td><strong>${value} ${unit}</strong></td>
                                                                                                <td>${measurementDataDisplay}</td>
                                                                                                <td>${date}</td>
                                                                                                <td class="${consumptionClass}">${consumptionCellHtml}</td>
                                                                                                <td>${statusBadge}</td>
                                                                                                <td>
                                                                                                    ${photoPath ? (measurement.photo_exists === false ?
                            `<button class="btn btn-sm btn-outline-warning text-dark viewPhotoBtn" data-photo-path="${escapeHtml(photoPath)}" data-photo-exists="0" data-measurement-id="${measurement.id}" title="La BD tiene asignado ${escapeHtml(photoPath)} pero el archivo no existe en el servidor">
                                                                                                            <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> Falta foto
                                                                                                        </button>` :
                            `<button class="btn btn-sm btn-info viewPhotoBtn" data-photo-path="${escapeHtml(photoPath)}" data-photo-exists="1" data-measurement-id="${measurement.id}">
                                                                                                            <i class="bi bi-image me-1"></i> Ver
                                                                                                        </button>`) :
                            `<button class="btn btn-sm btn-outline-secondary editPhotoBtn" data-measurement-id="${measurement.id}">
                                                <i class="bi bi-camera"></i> Subir
                                            </button>`}
                                                                                                </td>
                                                                                                <td>
                                                                                                    <div class="table-actions">
                                                                                                        <button class="btn btn-sm btn-outline-success sendWhatsAppBtn" 
                                                                                                                title="Enviar liquidación por WhatsApp al propietario" 
                                                                                                                data-measurement-id="${measurement.id}"
                                                                                                                data-sensor-id="${sensor.id || measurement.sensor_id}" 
                                                                                                                data-sensor-name="${escapeHtml(sensorName)}" 
                                                                                                                data-sensor-identifier="${escapeHtml(sensorIdentifier)}"
                                                                                                                data-group-name="${escapeHtml(groupName)}"
                                                                                                                data-value="${escapeHtml(String(value))} ${escapeHtml(unit)}"
                                                                                                                data-consumption="${measurement.consumption !== null && measurement.consumption !== undefined ? Number(measurement.consumption).toFixed(2) : ''}"
                                                                                                                data-unit="${escapeHtml(unit)}"
                                                                                                                data-cost="${measurement.cost !== null && measurement.cost !== undefined ? Number(measurement.cost).toFixed(2) : ''}"
                                                                                                                data-currency="${escapeHtml(measurement.currency || 'ARS')}"
                                                                                                                data-date="${escapeHtml(date)}"
                                                                                                                data-token="${sensor.public_token || ''}"
                                                                                                                data-meta='${metaJsonSafe}'>
                                                                                                            <i class="bi bi-whatsapp"></i>
                                                                                                        </button>
                                                                                                        <button class="btn btn-sm btn-outline-info analyzeSensorBtn" 
                                                                                                                title="Análisis Avanzado y Gráfico de Consumo" 
                                                                                                                data-sensor-id="${sensor.id || measurement.sensor_id}" 
                                                                                                                data-sensor-name="${escapeHtml(sensorName)}">
                                                                                                            <i class="bi bi-bar-chart-fill"></i>
                                                                                                        </button>
                                                                                                        ${extraCount > 0 ? `
                                                                                                            <button class="btn btn-sm btn-outline-primary viewSensorMetaBtn" 
                                                                                                                    title="Ver atributos del sensor (${extraCount})" 
                                                                                                                    data-sensor-name="${escapeHtml(sensorName)}" 
                                                                                                                    data-sensor-id="${escapeHtml(sensorIdentifier)}" 
                                                                                                                    data-meta='${metaJsonSafe}'>
                                                                                                                <i class="bi bi-tags"></i>
                                                                                                            </button>
                                                                                                        ` : ''}
                                                                                                        <a href="{{ url('/mediciones/edit') }}/${measurement.id}" class="btn btn-sm btn-warning" title="Editar">
                                                                                                            <i class="bi bi-pencil"></i>
                                                                                                        </a>
                                                                                                        <button class="btn btn-sm btn-danger deleteMeasurementBtn" title="Eliminar" data-measurement-id="${measurement.id}">
                                                                                                            <i class="bi bi-trash"></i>
                                                                                                        </button>
                                                                                                        ${status !== 'valid' ?
                                                                                                            `<button class="btn btn-sm btn-info viewErrorBtn" title="Ver detalles del error" data-measurement-id="${measurement.id}">
                                                                                                                <i class="bi bi-exclamation-triangle"></i>
                                                                                                            </button>` : ''}
                                                                                                    </div>
                                                                                                </td>
                                                                                            </tr>
                                                                                        `;
                });

                $('#measurementsTableBody').html(html);

                // Evento para abrir modal de atributos del sensor
                $('.viewSensorMetaBtn').off('click').on('click', function (e) {
                    e.preventDefault();
                    const sensorName = $(this).attr('data-sensor-name') || 'Sensor';
                    const sensorId = $(this).attr('data-sensor-id') || '—';
                    let meta = $(this).attr('data-meta');
                    if (typeof meta === 'string') {
                        try { meta = JSON.parse(meta); } catch (err) { meta = {}; }
                    }
                    meta = meta || {};

                    $('#sensorMetaName').text(sensorName);
                    $('#sensorMetaId').text(sensorId);

                    let rowsHtml = '';
                    const keys = Object.keys(meta);
                    if (keys.length === 0) {
                        rowsHtml = '<tr><td colspan="2" class="text-center text-muted py-3">Este sensor no tiene atributos personalizados asignados.</td></tr>';
                    } else {
                        keys.forEach(k => {
                            const label = k.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                            rowsHtml += `
                                <tr>
                                    <td class="fw-semibold text-secondary align-middle">${escapeHtml(label)}</td>
                                    <td class="align-middle"><code class="text-dark bg-white border px-2 py-1 rounded fs-6">${escapeHtml(String(meta[k]))}</code></td>
                                </tr>
                            `;
                        });
                    }

                    $('#sensorMetaTableBody').html(rowsHtml);
                    $('#sensorMetadataModal').modal('show');
                });

                // Asignar eventos de foto usando el visor unificado con verificación real de existencia
                $('.viewPhotoBtn').click(function () {
                    const photoPath = $(this).data('photo-path');
                    const mId = $(this).data('measurement-id');
                    const existsFlag = String($(this).data('photo-exists')) !== '0';
                    openMeasurementPhotoModal(mId, photoPath, existsFlag, true);
                });

                $('.editPhotoBtn').click(function () {
                    const mId = $(this).data('measurement-id');
                    openMeasurementPhotoModal(mId, '', false, true);
                });

                $('.deleteMeasurementBtn').click(function () {
                    const measurementId = $(this).data('measurement-id');
                    if (confirm('¿Estás seguro de que deseas eliminar esta medición?')) {
                        deleteMeasurement(measurementId);
                    }
                });

                $('.viewErrorBtn').click(function () {
                    const measurementId = $(this).data('measurement-id');
                    viewErrorDetails(measurementId);
                });

                // Asignar eventos a las tarjetas de errores
                $('.error-card').click(function () {
                    const errorType = $(this).data('error-type');
                    showErrorDetailsModal(errorType);
                });
            }

            // ✅ Función para obtener el campo principal según la plantilla
            function getMainField(measurement) {
                const tipo = measurement.data?.tipo || '';

                const fieldMap = {
                    'agua': 'consumo_m3',
                    'gas': 'consumo_m3',
                    'electricidad': 'energia_kwh',
                    'temperatura': 'temperatura_c',
                    'presion': 'presion_bar',
                    'caudal': 'caudal_lmin',
                    'luz': 'iluminacion_lux',
                    'personalizado': 'medicion'
                };

                const mappedField = fieldMap[tipo] || 'valor';

                if (measurement.data && measurement.data[mappedField] !== undefined) {
                    return mappedField;
                }

                if (measurement.data) {
                    for (const key of Object.keys(measurement.data)) {
                        if (key !== 'foto' && key !== 'tipo' && key !== 'campos_personalizados' && key !== 'fecha_medicion') {
                            if (typeof measurement.data[key] === 'number' || !isNaN(measurement.data[key])) {
                                return key;
                            }
                        }
                    }
                }

                return 'valor';
            }

            // ✅ Función para obtener la unidad según el tipo de plantilla
            function getUnit(measurement) {
                const tipo = measurement.data?.tipo || '';

                const unitMap = {
                    'agua': 'm³',
                    'gas': 'm³',
                    'electricidad': 'kWh',
                    'temperatura': '°C',
                    'presion': 'bar',
                    'caudal': 'L/min',
                    'luz': 'lux',
                    'personalizado': ''
                };

                return unitMap[tipo] || '';
            }

            // Función para mostrar el modal de detalles de error por tipo
            function showErrorDetailsModal(errorType) {
                currentErrorType = errorType;
                const selectedGroupId = $('#groupFilter').val() || '';
                const detailsUrl = selectedGroupId
                    ? `/api/measurements/errors/${errorType}/details?group_id=${encodeURIComponent(selectedGroupId)}`
                    : `/api/measurements/errors/${errorType}/details`;

                $.ajax({
                    url: detailsUrl,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    },
                    beforeSend: function () {
                        $('#errorDetailsModalLabel').html(`
                                                                                                <i class="bi bi-exclamation-triangle-fill"></i> Cargando detalles...
                                                                                            `);
                        $('#errorDetailsContent').html(`
                                                                                                <div class="text-center">
                                                                                                    <div class="spinner-border text-primary" role="status">
                                                                                                        <span class="visually-hidden">Cargando...</span>
                                                                                                    </div>
                                                                                                    <p class="mt-2">Cargando detalles del error...</p>
                                                                                                </div>
                                                                                            `);
                        $('#errorDetailsModal').modal('show');
                    },
                    success: function (response) {
                        if (response.success) {
                            const errorTypeName = getErrorTypeName(errorType);
                            $('#errorDetailsModalLabel').html(`
                                                                                                    <i class="bi bi-exclamation-triangle-fill"></i> ${errorTypeName} (${response.count} registros)
                                                                                                `);
                            renderErrorDetails(response.data);
                        } else {
                            $('#errorDetailsModalLabel').html(`
                                                                                                    <i class="bi bi-exclamation-triangle-fill"></i> Error
                                                                                                `);
                            $('#errorDetailsContent').html(`
                                                                                                    <div class="alert alert-danger">
                                                                                                        <i class="bi bi-exclamation-triangle"></i> ${response.message || 'Error al cargar detalles'}
                                                                                                    </div>
                                                                                                `);
                        }
                    },
                    error: function (xhr) {
                        const errorMessage = xhr.responseJSON?.message || xhr.statusText;
                        $('#errorDetailsModalLabel').html(`
                                                                                                <i class="bi bi-exclamation-triangle-fill"></i> Error
                                                                                            `);
                        $('#errorDetailsContent').html(`
                                                                                                <div class="alert alert-danger">
                                                                                                    <i class="bi bi-exclamation-triangle"></i> Error: ${errorMessage}
                                                                                                </div>
                                                                                            `);
                    }
                });
            }

            // Función para renderizar detalles de error en el modal
            function renderErrorDetails(errorDetails) {
                if (errorDetails.length === 0) {
                    $('#errorDetailsContent').html(`
                                                                                            <div class="alert alert-info">
                                                                                                <i class="bi bi-info-circle"></i> No se encontraron registros con este tipo de error.
                                                                                            </div>
                                                                                        `);
                    return;
                }

                let html = '<div class="accordion" id="errorDetailsAccordion">';

                const groupedBySensor = {};
                errorDetails.forEach(detail => {
                    const sensorKey = `sensor-${detail.sensor_id}`;
                    if (!groupedBySensor[sensorKey]) {
                        groupedBySensor[sensorKey] = [];
                    }
                    groupedBySensor[sensorKey].push(detail);
                });

                Object.entries(groupedBySensor).forEach(([sensorKey, details]) => {
                    const sensorDetail = details[0];
                    const sensorName = sensorDetail.sensor_name;
                    const sensorIdentifier = sensorDetail.sensor_identifier || '';
                    const groupName = sensorDetail.group_name;
                    const sensorMeta = sensorDetail.sensor_metadata && typeof sensorDetail.sensor_metadata === 'object'
                        ? sensorDetail.sensor_metadata
                        : {};

                    // Badges de campos dinámicos (ej: Lote, Propietario, Manzana, etc.)
                    const metaEntries = Object.entries(sensorMeta).filter(([k, v]) => v !== null && String(v).trim() !== '');
                    const headerMetaBadges = metaEntries.map(([k, v]) => {
                        const label = k.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                        return `<span class="badge bg-info-subtle text-dark border border-info-subtle ms-1"><i class="bi bi-tag-fill text-info me-1" style="font-size:0.65rem;"></i>${escapeHtml(label)}: <strong>${escapeHtml(String(v))}</strong></span>`;
                    }).join('');
                    const rowMetaBadges = metaEntries.map(([k, v]) => {
                        const label = k.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                        return `<span class="badge bg-light text-dark border me-1 mb-1" style="font-size:0.7rem;">${escapeHtml(label)}: <strong>${escapeHtml(String(v))}</strong></span>`;
                    }).join('');

                    html += `
                                                                                            <div class="accordion-item">
                                                                                                <h2 class="accordion-header" id="heading-${sensorKey}">
                                                                                                    <button class="accordion-button collapsed d-flex flex-wrap align-items-center gap-1" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-${sensorKey}" aria-expanded="false" aria-controls="collapse-${sensorKey}">
                                                                                                        <strong>${escapeHtml(sensorName)}</strong>
                                                                                                        ${sensorIdentifier ? `<span class="badge bg-dark text-white ms-1"><i class="bi bi-key-fill text-warning me-1"></i>${escapeHtml(sensorIdentifier)}</span>` : ''}
                                                                                                        ${headerMetaBadges}
                                                                                                        <span class="text-muted small ms-1">&bull; Grupo: ${escapeHtml(groupName)}</span>
                                                                                                        <span class="badge bg-warning text-dark ms-auto me-2">${details.length} registro(s)</span>
                                                                                                    </button>
                                                                                                </h2>
                                                                                                <div id="collapse-${sensorKey}" class="accordion-collapse collapse" aria-labelledby="heading-${sensorKey}" data-bs-parent="#errorDetailsAccordion">
                                                                                                    <div class="accordion-body">
                                                                                                        <div class="table-responsive">
                                                                                                            <table class="table table-bordered table-sm align-middle">
                                                                                                                <thead>
                                                                                                                    <tr>
                                                                                                                        <th>#</th>
                                                                                                                        <th>Medidor / Lote</th>
                                                                                                                        <th>Medición Actual</th>
                                                                                                                        <th>Medición Anterior</th>
                                                                                                                        <th>Diferencia</th>
                                                                                                                        <th>Días</th>
                                                                                                                        <th>Diagnóstico</th>
                                                                                                                        <th class="text-center">Acciones</th>
                                                                                                                    </tr>
                                                                                                                </thead>
                                                                                                                <tbody>
                                                                                        `;

                    details.forEach((detail, index) => {
                        const currentDate = new Date(detail.current_measurement.date).toLocaleString('es-ES');
                        const previousDate = detail.previous_measurement ?
                            new Date(detail.previous_measurement.date).toLocaleString('es-ES') : 'N/A';
                        const consumption = detail.current_measurement.consumption !== null ?
                            Number(detail.current_measurement.consumption) : null;
                        const consumptionClass = consumption !== null && consumption < 0 ? 'text-danger fw-bold' : '';
                        const rawDiff = detail.difference && detail.difference.value !== null && detail.difference.value !== undefined
                            ? Number(detail.difference.value) : null;
                        const difference = rawDiff !== null && !isNaN(rawDiff)
                            ? (typeof window.formatNumberLatin === 'function' ? window.formatNumberLatin(rawDiff, 2) : rawDiff.toFixed(2))
                            : 'N/A';
                        const daysDifference = detail.difference && detail.difference.days !== null && detail.difference.days !== undefined
                            ? Math.abs(Math.round(Number(detail.difference.days))) : 'N/A';

                        const nextDate = detail.next_measurement ?
                            new Date(detail.next_measurement.date).toLocaleString('es-ES') : '';

                        html += `
                                                                                                <tr>
                                                                                                    <td>${detail.record_number}</td>
                                                                                                    <td style="min-width: 150px;">
                                                                                                        <div class="fw-bold text-dark">${escapeHtml(sensorName)}</div>
                                                                                                        ${sensorIdentifier ? `<div class="small text-muted mb-1"><i class="bi bi-key-fill text-warning me-1"></i><code>${escapeHtml(sensorIdentifier)}</code></div>` : ''}
                                                                                                        ${rowMetaBadges ? `<div class="d-flex flex-wrap mt-1">${rowMetaBadges}</div>` : ''}
                                                                                                    </td>
                                                                                                    <td>
                                                                                                        <strong>ID:</strong> #${detail.current_measurement.id}<br>
                                                                                                        <strong>Valor:</strong> ${detail.current_measurement.value}<br>
                                                                                                        <strong>Fecha:</strong> ${currentDate}
                                                                                                        ${detail.current_measurement.is_reset ? '<br><span class="badge bg-info mt-1"><i class="bi bi-arrow-repeat"></i> Cambio Medidor</span>' : ''}
                                                                                                        ${detail.current_measurement.photo ? `<br><button type="button" class="btn btn-outline-info btn-sm py-0 px-1 mt-1 btn-view-photo-modal" data-photo-path="${detail.current_measurement.photo}" data-id="${detail.current_measurement.id}" title="Chequear foto del medidor"><i class="bi bi-camera me-1"></i> Ver Foto</button>` : ''}
                                                                                                    </td>
                                                                                                    <td>
                                                                                                        ${detail.previous_measurement ?
                                `<strong>ID:</strong> #${detail.previous_measurement.id}<br>
                                                                                                            <strong>Valor:</strong> ${detail.previous_measurement.value}<br>
                                                                                                            <strong>Fecha:</strong> ${previousDate}
                                                                                                            ${detail.previous_measurement.photo ? `<br><button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1 mt-1 btn-view-photo-modal" data-photo-path="${detail.previous_measurement.photo}" data-id="${detail.previous_measurement.id}" title="Ver foto previa"><i class="bi bi-camera me-1"></i> Foto Previa</button>` : ''}` : '<span class="text-muted fst-italic">Primera medición</span>'}
                                                                                                    </td>
                                                                                                    <td class="${consumptionClass}">${difference}</td>
                                                                                                    <td>${daysDifference !== 'N/A' ? daysDifference + ' días' : '—'}</td>
                                                                                                    <td><small>${detail.error_message}</small></td>
                                                                                                    <td class="text-nowrap text-center">
                                                                                                        <div class="d-inline-flex flex-column gap-1">
                                                                                                            ${detail.error_type === 'negative_consumption' ? `
                                                                                                                <button class="btn btn-warning btn-sm py-1 px-2 fw-semibold btn-mark-reset"
                                                                                                                    data-id="${detail.current_measurement.id}"
                                                                                                                    data-sensor="${escapeHtml(sensorName)}"
                                                                                                                    data-value="${detail.current_measurement.value}"
                                                                                                                    data-date="${currentDate}"
                                                                                                                    title="Registrar reemplazo físico de medidor / reseteo">
                                                                                                                    <i class="bi bi-arrow-repeat me-1"></i> Cambio Medidor
                                                                                                                </button>
                                                                                                            ` : ''}
                                                                                                            <button class="btn btn-outline-primary btn-sm py-1 px-2 btn-quick-edit"
                                                                                                                data-id="${detail.current_measurement.id}"
                                                                                                                data-value="${detail.current_measurement.value}"
                                                                                                                data-date="${detail.current_measurement.date}"
                                                                                                                data-photo="${detail.current_measurement.photo || ''}"
                                                                                                                data-prev-val="${detail.previous_measurement ? detail.previous_measurement.value : ''}"
                                                                                                                data-prev-date="${previousDate !== 'N/A' ? previousDate : ''}"
                                                                                                                data-next-val="${detail.next_measurement && detail.next_measurement.value !== null ? detail.next_measurement.value : ''}"
                                                                                                                data-next-date="${nextDate}"
                                                                                                                title="Corregir valor o fecha por error de tipeo">
                                                                                                                <i class="bi bi-pencil me-1"></i> Corregir
                                                                                                            </button>
                                                                                                            <button class="btn btn-outline-danger btn-sm py-1 px-2 btn-quick-delete"
                                                                                                                data-id="${detail.current_measurement.id}"
                                                                                                                title="Eliminar esta medición">
                                                                                                                <i class="bi bi-trash"></i>
                                                                                                            </button>
                                                                                                        </div>
                                                                                                    </td>
                                                                                                </tr>
                                                                                            `;
                    });

                    html += `
                                                                                                                </tbody>
                                                                                                            </table>
                                                                                                        </div>
                                                                                                    </div>
                                                                                                </div>
                                                                                            </div>
                                                                                        `;
                });

                html += '</div>';
                $('#errorDetailsContent').html(html);
            }

            // Función para obtener el nombre del tipo de error
            function getErrorTypeName(errorType) {
                const names = {
                    'negative_consumption': 'Consumos Negativos',
                    'inconsistent_date': 'Fechas Inconsistentes',
                    'first_measurement': 'Primera Medición'
                };
                return names[errorType] || errorType;
            }

            // Función para determinar el estado de una medición
            function getMeasurementStatus(measurement) {
                if (measurement.error_type) {
                    return measurement.error_type;
                }

                if (!measurement.previous_measurement) {
                    return 'first_measurement';
                }

                if (measurement.consumption < 0) {
                    return 'negative_consumption';
                }

                if (new Date(measurement.measured_at) < new Date(measurement.previous_measurement.measured_at)) {
                    return 'inconsistent_date';
                }

                return 'valid';
            }

            // Función para obtener el badge de estado
            function getStatusBadge(status) {
                const statusConfig = {
                    'valid': { class: 'bg-success', text: 'Válida', icon: 'bi-check-circle' },
                    'negative_consumption': { class: 'bg-danger', text: 'Consumo Negativo', icon: 'bi-graph-down' },
                    'inconsistent_date': { class: 'bg-warning text-dark', text: 'Fecha Inconsistente', icon: 'bi-calendar-date' },
                    'first_measurement': { class: 'bg-info', text: 'Primera Medición', icon: 'bi-clock-history' }
                };

                const config = statusConfig[status] || { class: 'bg-secondary', text: 'Desconocido', icon: 'bi-question-circle' };
                return `<span class="badge ${config.class}"><i class="bi ${config.icon}"></i> ${config.text}</span>`;
            }

            // Función para ver detalles del error de una medición específica
            function viewErrorDetails(measurementId) {
                $.ajax({
                    url: `/api/measurements/${measurementId}/errors`,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    },
                    beforeSend: function () {
                        $('#errorDetailsContent').html(`
                                                                                                <div class="text-center">
                                                                                                    <div class="spinner-border text-primary" role="status">
                                                                                                        <span class="visually-hidden">Cargando...</span>
                                                                                                    </div>
                                                                                                    <p class="mt-2">Cargando detalles del error...</p>
                                                                                                </div>
                                                                                            `);
                        $('#errorDetailsModal').modal('show');
                    },
                    success: function (response) {
                        if (response.success) {
                            const errors = response.data.errors || [];
                            const warnings = response.data.warnings || [];
                            let html = '';

                            if (errors.length === 0 && warnings.length === 0) {
                                html = '<p>No se encontraron errores en esta medición.</p>';
                            } else {
                                if (errors.length > 0) {
                                    html += '<h5 class="text-danger"><i class="bi bi-x-circle-fill"></i> Errores</h5><ul class="list-group list-group-flush mb-3">';
                                    errors.forEach(error => {
                                        html += `
                                                                                                                <li class="list-group-item">
                                                                                                                    <strong>${error.type}:</strong> ${error.message}
                                                                                                                    ${error.suggestion ? `<br><small class="text-muted">${error.suggestion}</small>` : ''}
                                                                                                                </li>
                                                                                                            `;
                                    });
                                    html += '</ul>';
                                }

                                if (warnings.length > 0) {
                                    html += '<h5 class="text-warning"><i class="bi bi-exclamation-triangle-fill"></i> Advertencias</h5><ul class="list-group list-group-flush">';
                                    warnings.forEach(warning => {
                                        html += `
                                                                                                                <li class="list-group-item">
                                                                                                                    <strong>${warning.type}:</strong> ${warning.message}
                                                                                                                    ${warning.suggestion ? `<br><small class="text-muted">${warning.suggestion}</small>` : ''}
                                                                                                                </li>
                                                                                                            `;
                                    });
                                    html += '</ul>';
                                }
                            }

                            $('#errorDetailsContent').html(html);
                        } else {
                            $('#errorDetailsContent').html(`
                                                                                                    <div class="alert alert-danger">
                                                                                                        <i class="bi bi-exclamation-triangle"></i> ${response.message || 'Error al cargar detalles'}
                                                                                                    </div>
                                                                                                `);
                        }
                    },
                    error: function (xhr) {
                        const errorMessage = xhr.responseJSON?.message || xhr.statusText;
                        $('#errorDetailsContent').html(`
                                                                                                <div class="alert alert-danger">
                                                                                                    <i class="bi bi-exclamation-triangle"></i> Error: ${errorMessage}
                                                                                                </div>
                                                                                            `);
                    }
                });
            }

            // =========================================================
            // 📷 VISOR Y GESTOR CLARO DE FOTO DE MEDICIÓN
            // =========================================================
            let currentModalPhotoExists = false;

            function renderPhotoModalServerState(mId, photoPath, exists) {
                currentModalPhotoExists = !!exists;
                const cleanPath = (photoPath || '').trim();
                const baseName = cleanPath ? cleanPath.replace(/\\/g, '/').split('/').pop() : '';
                const hasDbName = baseName !== '' && !['sin foto', 'sin_foto', 'expirada'].includes(baseName.toLowerCase());

                if (hasDbName && exists) {
                    const cacheBusted = cleanPath + (cleanPath.includes('?') ? '&' : '?') + 't=' + Date.now();
                    $('#photoServerStatusBanner')
                        .removeClass('d-none')
                        .html(`
                            <div class="alert alert-success border-success-subtle py-2 px-3 small mb-0 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div>
                                    <i class="bi bi-check-circle-fill text-success me-1"></i>
                                    <strong>Foto almacenada en el servidor:</strong> <code>${escapeHtml(cleanPath)}</code>
                                </div>
                                <span class="badge bg-success">Archivo verificado</span>
                            </div>
                        `);
                    $('#modalPhoto').attr('src', cacheBusted).show();
                    $('#photoZoomToolbar').removeClass('d-none').addClass('d-flex');
                    $('#photoViewerViewport').removeClass('d-none').addClass('d-flex');
                    if (typeof resetPhotoZoomState === 'function') {
                        resetPhotoZoomState();
                    }
                    $('#renamePhysicalSwitchWrap').removeClass('d-none');
                } else if (hasDbName && !exists) {
                    $('#photoServerStatusBanner')
                        .removeClass('d-none')
                        .html(`
                            <div class="alert alert-warning border-warning py-2 px-3 small mb-0">
                                <div class="fw-bold text-dark mb-1">
                                    <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> Archivo NO encontrado en el servidor
                                </div>
                                <div>
                                    La medición <strong>#${escapeHtml(String(mId))}</strong> tiene registrado el nombre <code>${escapeHtml(baseName)}</code> en la base de datos, pero <strong>todavía no existe ninguna imagen</strong> con ese nombre en <code>/measurements/</code>.
                                </div>
                                <div class="text-muted mt-1">
                                    Elegí abajo si querés <strong>subir la foto desde tu PC</strong> (Opción 1) o <strong>apuntar la BD a un archivo que ya esté en el servidor</strong> (Opción 2).
                                </div>
                            </div>
                        `);
                    $('#modalPhoto').attr('src', '').hide();
                    $('#photoZoomToolbar').removeClass('d-flex').addClass('d-none');
                    $('#photoViewerViewport').removeClass('d-flex').addClass('d-none');
                    $('#renamePhysicalSwitchWrap').addClass('d-none');
                } else {
                    $('#photoServerStatusBanner')
                        .removeClass('d-none')
                        .html(`
                            <div class="alert alert-secondary border py-2 px-3 small mb-0">
                                <i class="bi bi-camera me-1"></i>
                                La medición <strong>#${escapeHtml(String(mId))}</strong> aún no tiene ninguna foto asociada.
                            </div>
                        `);
                    $('#modalPhoto').attr('src', '').hide();
                    $('#photoZoomToolbar').removeClass('d-flex').addClass('d-none');
                    $('#photoViewerViewport').removeClass('d-flex').addClass('d-none');
                    $('#renamePhysicalSwitchWrap').addClass('d-none');
                }

                // Ajustar opciones de nombrado al subir desde PC
                if (hasDbName) {
                    $('#radioKeepDbNameWrap').removeClass('d-none');
                    $('#radioKeepDbNameCode').text(baseName);
                    $('#radioManualKeepDbName').prop('checked', true);
                } else {
                    $('#radioKeepDbNameWrap').addClass('d-none');
                    $('#radioManualKeepUploadedName').prop('checked', true);
                }
            }

            function openMeasurementPhotoModal(mId, photoPath, photoExists, showManageControls = true) {
                const cleanPath = (photoPath || '').trim();
                const baseName = cleanPath ? cleanPath.replace(/\\/g, '/').split('/').pop() : '';
                const hasDbName = baseName !== '' && !['sin foto', 'sin_foto', 'expirada'].includes(baseName.toLowerCase());

                $('#uploadPhotoMeasurementsId').val(mId);
                $('#editDbPhotoNameInput').val(hasDbName ? baseName : '');
                $('#newPhotoInput').val('');
                $('#localUploadPreviewBox').addClass('d-none');
                $('#localUploadPreviewImg').attr('src', '');
                $('#serverNameCheckPreview').addClass('d-none').empty();
                $('#chkRenamePhysicalFile').prop('checked', false);
                $('#dbPhotoNameResult').hide().empty();
                $('#uploadResult').hide().empty();

                $('#photoModalLabel').text(`Evidencia Fotográfica — Medición #${mId}`);
                renderPhotoModalServerState(mId, cleanPath, photoExists);

                if (showManageControls) {
                    $('#photoUploadContainer').show();
                    // Activar siempre Opción 1 (Subir desde PC) al abrir
                    const tab1 = document.getElementById('tabUploadPhotoBtn');
                    if (tab1 && window.bootstrap && bootstrap.Tab) {
                        bootstrap.Tab.getOrCreateInstance(tab1).show();
                    }
                } else {
                    $('#photoUploadContainer').hide();
                }

                $('#photoModal').modal('show');
            }

            // Si el navegador detecta que la imagen no existe al cargarla, nunca mostrar ícono roto
            $('#modalPhoto').on('error', function () {
                const src = $(this).attr('src');
                if (!src) return;
                const mId = $('#uploadPhotoMeasurementsId').val();
                const cleanPath = src.split('?')[0];
                renderPhotoModalServerState(mId, cleanPath, false);
            });

            // Vista previa local inmediata al elegir una foto de la PC
            $('#newPhotoInput').on('change', function () {
                const file = this.files && this.files[0] ? this.files[0] : null;
                if (!file) {
                    $('#localUploadPreviewBox').addClass('d-none');
                    $('#localUploadPreviewImg').attr('src', '');
                    return;
                }
                const sizeKb = (file.size / 1024).toFixed(1);
                $('#localUploadPreviewName').text(file.name);
                $('#localUploadPreviewMeta').text(`Archivo local (${sizeKb} KB) · Lista para subir y vincular`);

                const reader = new FileReader();
                reader.onload = function (ev) {
                    $('#localUploadPreviewImg').attr('src', ev.target.result);
                    $('#localUploadPreviewBox').removeClass('d-none');
                };
                reader.readAsDataURL(file);
            });

            // Verificar en tiempo real si el nombre de archivo existe en el servidor (con vista previa real)
            function checkServerPhotoNamePreview() {
                const rawName = ($('#editDbPhotoNameInput').val() || '').trim();
                if (!rawName) {
                    $('#serverNameCheckPreview')
                        .removeClass('d-none')
                        .html('<div class="alert alert-secondary py-2 px-2 small mb-0">Escribí un nombre de archivo (ej: <code>52_22-01-2026.png</code>) para comprobar si ya existe en el servidor.</div>');
                    return;
                }

                $('#serverNameCheckPreview')
                    .removeClass('d-none')
                    .html('<div class="small text-muted py-1"><span class="spinner-border spinner-border-sm me-1"></span> Verificando en el servidor...</div>');

                $.ajax({
                    url: '/api/measurements/check-photo-file',
                    type: 'GET',
                    data: { filename: rawName },
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    },
                    success: function (res) {
                        if (res && res.exists && res.url) {
                            $('#editDbPhotoNameInput').val(res.filename);
                            $('#serverNameCheckPreview').html(`
                                <div class="p-2 bg-white border border-success rounded-3 d-flex align-items-center gap-3">
                                    <img src="${escapeHtml(res.url)}?t=${Date.now()}" alt="Preview servidor" class="rounded border" style="width: 72px; height: 72px; object-fit: cover;">
                                    <div class="small">
                                        <div class="fw-bold text-success"><i class="bi bi-check-circle-fill me-1"></i> Archivo encontrado en el servidor</div>
                                        <div><code>${escapeHtml(res.url)}</code> (${res.size_kb} KB)</div>
                                        <div class="text-muted">Confirmá con la miniatura y presioná <strong>Guardar en BD</strong> para empatar esta medición.</div>
                                    </div>
                                </div>
                            `);
                        } else {
                            $('#serverNameCheckPreview').html(`
                                <div class="alert alert-warning py-2 px-3 small mb-0">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                    <strong>No se encontró</strong> <code>${escapeHtml(rawName)}</code> en la carpeta <code>/measurements/</code> del servidor.
                                    Si la foto está en tu computadora, usá la <strong>Opción 1 (Subir imagen desde mi PC)</strong>.
                                </div>
                            `);
                        }
                    },
                    error: function () {
                        $('#serverNameCheckPreview').html('<div class="alert alert-danger py-1 px-2 small mb-0">No se pudo verificar el archivo en el servidor.</div>');
                    }
                });
            }

            $('#btnCheckServerPhotoName').click(function () {
                checkServerPhotoNamePreview();
            });

            function buildFilterHiddenNoticeIfApplicable(mId) {
                const activePhotoFilter = $('#photoFilter').val();
                const activeIdentFilter = ($('#identifierFilter').val() || '').trim();
                const activeCustomField = $('#customFieldSelect').val() || '';
                if (activePhotoFilter === 'without_photo' || activeIdentFilter !== '' || activeCustomField === 'col:foto') {
                    return `<div class="mt-1 text-muted" style="font-size: 0.76rem;"><i class="bi bi-info-circle me-1"></i>Nota: la medición <strong>#${escapeHtml(String(mId))}</strong> sigue intacta en la BD (si deja de verse en el listado actual es solo porque tenés un filtro activo de foto o búsqueda).</div>`;
                }
                return '';
            }

            // Guardar nombre de archivo de foto editado manualmente en BD (+ renombrado físico opcional)
            $('#btnSaveDbPhotoName').click(function () {
                const measurementId = $('#uploadPhotoMeasurementsId').val();
                const newName = ($('#editDbPhotoNameInput').val() || '').trim();
                const renamePhysical = ($('#renamePhysicalSwitchWrap').is(':visible') && $('#chkRenamePhysicalFile').is(':checked')) ? 1 : 0;

                if (!measurementId) return;

                const btn = $(this);
                const origHtml = btn.html();
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

                $.ajax({
                    url: `/api/measurements/${measurementId}`,
                    type: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    },
                    data: {
                        'data': { 'foto': newName !== '' ? newName : 'Sin Foto' },
                        'rename_physical_file': renamePhysical,
                        'force': 1
                    },
                    success: function (response) {
                        if (response.success) {
                            const updatedFoto = response.data?.data?.foto || 'Sin Foto';
                            const exists = !!response.physical_file_exists && updatedFoto !== 'Sin Foto';
                            renderPhotoModalServerState(measurementId, updatedFoto !== 'Sin Foto' ? updatedFoto : '', exists);
                            const existsBadge = updatedFoto === 'Sin Foto'
                                ? '<span class="badge bg-secondary">Sin foto asignada</span>'
                                : (exists
                                    ? '<span class="badge bg-success">Archivo físico encontrado y vinculado</span>'
                                    : '<span class="badge bg-warning text-dark">Guardado en BD (falta subir archivo físico con ese nombre)</span>');
                            const filterNote = buildFilterHiddenNoticeIfApplicable(measurementId);
                            $('#dbPhotoNameResult')
                                .html(`<div class="alert alert-success py-2 px-3 mb-0">✅ ${escapeHtml(response.message)} ${existsBadge}${filterNote}</div>`)
                                .show();
                            loadMeasurements();
                        } else {
                            $('#dbPhotoNameResult').html(`<div class="alert alert-danger py-1 px-2 mb-0">❌ ${escapeHtml(response.message || 'Error')}</div>`).show();
                        }
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || 'Error al actualizar el nombre de la foto.';
                        $('#dbPhotoNameResult').html(`<div class="alert alert-danger py-1 px-2 mb-0">❌ ${escapeHtml(msg)}</div>`).show();
                    },
                    complete: function () {
                        btn.prop('disabled', false).html(origHtml);
                    }
                });
            });

            // Lógica para subir foto manual desde PC
            $('#submitNewPhotoBtn').click(function () {
                const measurementId = $('#uploadPhotoMeasurementsId').val();
                const fileInput = $('#newPhotoInput')[0];

                if (!fileInput.files || fileInput.files.length === 0) {
                    $('#uploadResult').html('<div class="alert alert-warning py-2 px-3 mb-0">Por favor, seleccioná una imagen de tu PC primero.</div>').show();
                    return;
                }

                const file = fileInput.files[0];
                const namingMode = $('input[name="manualUploadNamingMode"]:checked').val() || 'keep_uploaded_name';
                const formData = new FormData();
                formData.append('foto', file);
                formData.append('naming_mode', namingMode);

                const btnText = $(this).html();
                $(this).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Subiendo...').prop('disabled', true);

                $.ajax({
                    url: `/api/measurements/${measurementId}/update-photo`,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    },
                    success: function (response) {
                        if (response.success) {
                            const finalPath = response.photo_path || '';
                            const finalFile = response.filename || '';
                            $('#editDbPhotoNameInput').val(finalFile);
                            $('#newPhotoInput').val('');
                            $('#localUploadPreviewBox').addClass('d-none');
                            renderPhotoModalServerState(measurementId, finalPath, true);
                            const filterNote = buildFilterHiddenNoticeIfApplicable(measurementId);
                            $('#uploadResult')
                                .html(`<div class="alert alert-success py-2 px-3 mb-0">✅ ${escapeHtml(response.message || 'Foto guardada y vinculada.')}${filterNote}</div>`)
                                .show();
                            loadMeasurements();
                        } else {
                            $('#uploadResult').html(`<div class="alert alert-danger py-2 px-3 mb-0">❌ Error: ${escapeHtml(response.message || 'No se pudo subir')}</div>`).show();
                        }
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || 'Ocurrió un error al subir la imagen. Verificá el formato y tamaño.';
                        $('#uploadResult').html(`<div class="alert alert-danger py-2 px-3 mb-0">❌ ${escapeHtml(msg)}</div>`).show();
                    },
                    complete: function () {
                        $('#submitNewPhotoBtn').html(btnText).prop('disabled', false);
                    }
                });
            });

            // Función para eliminar una medición
            function deleteMeasurement(measurementId) {
                $.ajax({
                    url: `/api/measurements/${measurementId}`,
                    type: 'DELETE',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    },
                    success: function (response) {
                        if (response.success) {
                            loadMeasurements();
                        } else {
                            alert('Error: ' + (response.message || 'No se pudo eliminar la medición'));
                        }
                    },
                    error: function (xhr) {
                        const errorMessage = xhr.responseJSON?.message || xhr.statusText;
                        alert('Error: ' + errorMessage);
                    }
                });
            }

            // Función para renderizar paginación
            function renderPagination(meta) {
                if (!meta || !meta.last_page) {
                    $('#pagination').html('');
                    $('#paginationInfo').html('');
                    return;
                }

                const from = meta.from || 0;
                const to = meta.to || 0;
                const total = meta.total || 0;
                $('#paginationInfo').html(`Mostrando ${from} a ${to} de ${total} mediciones`);

                let paginationHtml = '';

                if (currentPage > 1) {
                    paginationHtml += `
                                                                                            <li class="page-item">
                                                                                                <a class="page-link" href="#" data-page="${currentPage - 1}" aria-label="Anterior">
                                                                                                    <span aria-hidden="true">&laquo;</span>
                                                                                                </a>
                                                                                            </li>
                                                                                        `;
                } else {
                    paginationHtml += `
                                                                                            <li class="page-item disabled">
                                                                                                <span class="page-link" aria-hidden="true">&laquo;</span>
                                                                                            </li>
                                                                                        `;
                }

                const maxPages = 5;
                let startPage = Math.max(1, currentPage - Math.floor(maxPages / 2));
                let endPage = Math.min(meta.last_page, startPage + maxPages - 1);

                if (endPage - startPage + 1 < maxPages) {
                    startPage = Math.max(1, endPage - maxPages + 1);
                }

                for (let i = startPage; i <= endPage; i++) {
                    if (i === currentPage) {
                        paginationHtml += `
                                                                                                <li class="page-item active">
                                                                                                    <span class="page-link">${i}</span>
                                                                                                </li>
                                                                                            `;
                    } else {
                        paginationHtml += `
                                                                                                <li class="page-item">
                                                                                                    <a class="page-link" href="#" data-page="${i}">${i}</a>
                                                                                                </li>
                                                                                            `;
                    }
                }

                if (currentPage < meta.last_page) {
                    paginationHtml += `
                                                                                            <li class="page-item">
                                                                                                <a class="page-link" href="#" data-page="${currentPage + 1}" aria-label="Siguiente">
                                                                                                    <span aria-hidden="true">&raquo;</span>
                                                                                                </a>
                                                                                            </li>
                                                                                        `;
                } else {
                    paginationHtml += `
                                                                                            <li class="page-item disabled">
                                                                                                <span class="page-link" aria-hidden="true">&raquo;</span>
                                                                                            </li>
                                                                                        `;
                }

                $('#pagination').html(paginationHtml);
                $('#pagination a').click(function (e) {
                    e.preventDefault();
                    currentPage = parseInt($(this).data('page'));
                    loadMeasurements();
                });

            }

            // Eventos para filtros desplegables
            $('#sensorFilter, #groupFilter, #templateFilter, #errorFilter, #photoFilter, #consumptionFilter').change(function () {
                updateSemanticQueryTranslation();
                currentPage = 1;
                loadMeasurements();
            });

            // Eventos en tiempo real para interpretación semántica en lenguaje natural
            $('#identifierFilter, #customValuesInput, #dateFrom, #dateTo').on('input change', function () {
                updateSemanticQueryTranslation();
            });

            $('#identifierFilter').keypress(function (e) {
                if (e.which === 13) {
                    $('#applyFilters').click();
                }
            });

            $('#toggleCommunityFilterBtn').click(function () {
                filterOnlyCommunity = !filterOnlyCommunity;
                if (filterOnlyCommunity) {
                    $(this).removeClass('btn-outline-success').addClass('btn-success');
                    $(this).html('<i class="bi bi-tree-fill"></i> Áreas Comunes (Activo)');
                } else {
                    $(this).removeClass('btn-success').addClass('btn-outline-success');
                    $(this).html('<i class="bi bi-tree-fill"></i> Áreas Comunes');
                }
                updateSemanticQueryTranslation();
                currentPage = 1;
                loadMeasurements();
            });

            $('#applyFilters').click(function () {
                currentPage = 1;
                loadMeasurements();
            });

            $('#searchInput').keypress(function (e) {
                if (e.which === 13) {
                    $('#applyFilters').click();
                }
            });

            $('#btnToggleAdvancedHelp').click(function () {
                $('#advancedHelpText').toggleClass('d-none');
            });

            $('#btnClearIdentifier').click(function () {
                $('#identifierFilter').val('');
                updateSemanticQueryTranslation();
                currentPage = 1;
                loadMeasurements();
            });

            $('#btnClearCustomValues').click(function () {
                $('#customValuesInput').val('');
                updateSemanticQueryTranslation();
                currentPage = 1;
                loadMeasurements();
            });

            $('#customValuesInput').keypress(function (e) {
                if (e.which === 13) {
                    $('#applyFilters').click();
                }
            });

            $('#customFieldSelect, #customOperatorSelect').change(function () {
                updateSemanticQueryTranslation();
                if ($('#customValuesInput').val()) {
                    currentPage = 1;
                    loadMeasurements();
                }
            });

            $('#resetFilters').click(function () {
                $('#sensorFilter').val('');
                $('#identifierFilter').val('');
                $('#groupFilter').val('');
                $('#templateFilter').val('');
                $('#errorFilter').val('');
                $('#photoFilter').val('');
                $('#consumptionFilter').val('');
                $('#dateFrom').val('');
                $('#dateTo').val('');
                $('#searchInput').val('');
                $('#customFieldSelect').val('');
                $('#customOperatorSelect').val('or');
                $('#customValuesInput').val('');
                $('#activeAdvancedFiltersBadge').addClass('d-none');

                filterOnlyCommunity = false;
                $('#toggleCommunityFilterBtn').removeClass('btn-success').addClass('btn-outline-success').html('<i class="bi bi-tree-fill"></i> Áreas Comunes');

                updateSemanticQueryTranslation();

                currentPage = 1;
                loadMeasurements();
            });

            // Evento para mostrar/ocultar tarjetas de auditoría
            $('#toggleErrors').click(function () {
                showErrors = !showErrors;
                if (showErrors) {
                    $('#toggleErrorsText').text('Ocultar Auditoría');
                    $('#errorStatsContainer').removeClass('d-none');
                    if (errorStats) {
                        updateErrorStats(errorStats);
                    }
                } else {
                    $('#toggleErrorsText').text('Auditoría');
                    $('#errorStatsContainer').addClass('d-none');
                }
            });

            // ==========================================
            // LÓGICA DE ELIMINACIÓN MASIVA
            // ==========================================

            // Función para actualizar visibilidad de la barra y el banner de "todos los filtrados"
            function updateBulkActionsVisibility() {
                const checkedCount = $('.measurement-checkbox:checked').length;
                const totalCount = $('.measurement-checkbox').length;

                if (totalCount > 0 && checkedCount === totalCount) {
                    $('#selectAllMeasurements').prop('checked', true);
                    $('#selectAllMeasurements').prop('indeterminate', false);
                } else if (checkedCount > 0) {
                    selectAllFilteredMode = false;
                    $('#selectAllMeasurements').prop('checked', false);
                    $('#selectAllMeasurements').prop('indeterminate', true);
                } else {
                    selectAllFilteredMode = false;
                    $('#selectAllMeasurements').prop('checked', false);
                    $('#selectAllMeasurements').prop('indeterminate', false);
                }

                // Mostrar banner de selección total filtrada si marcó toda la página y hay más registros filtrados
                if (totalCount > 0 && checkedCount === totalCount && totalFilteredRecords > totalCount) {
                    if (selectAllFilteredMode) {
                        $('#selectAllFilteredText').html(
                            `<i class="bi bi-check-circle-fill text-success me-1"></i> Están seleccionados <strong>TODOS los ${totalFilteredRecords.toLocaleString('es-ES')} registros filtrados</strong> en todas las páginas.`
                        );
                        $('#btnToggleSelectAllFiltered')
                            .removeClass('btn-warning text-dark')
                            .addClass('btn-outline-secondary')
                            .text(`Seleccionar solo los ${totalCount} de esta página`);
                    } else {
                        $('#selectAllFilteredText').html(
                            `<i class="bi bi-info-circle-fill text-warning me-1"></i> Se seleccionaron los <strong>${totalCount}</strong> registros visibles en esta página.`
                        );
                        $('#btnToggleSelectAllFiltered')
                            .removeClass('btn-outline-secondary')
                            .addClass('btn-warning text-dark')
                            .html(`<i class="bi bi-check2-all me-1"></i> Seleccionar los ${totalFilteredRecords.toLocaleString('es-ES')} registros filtrados`);
                    }
                    $('#selectAllFilteredBanner').removeClass('d-none').addClass('d-flex');
                } else {
                    $('#selectAllFilteredBanner').removeClass('d-flex').addClass('d-none');
                }

                if (checkedCount > 0) {
                    const countLabel = selectAllFilteredMode ? totalFilteredRecords.toLocaleString('es-ES') : String(checkedCount);
                    if (selectAllFilteredMode) {
                        $('#selectedCount').html(`<span class="text-danger">${countLabel} seleccionados (todos los filtrados)</span>`);
                    } else {
                        $('#selectedCount').text(`${checkedCount} seleccionado${checkedCount !== 1 ? 's' : ''}`);
                    }
                    $('#exportSelectedCountBadge').text(countLabel).removeClass('bg-secondary').addClass('bg-success');
                    $('#deleteSelectedMenuCountBadge').text(countLabel).removeClass('bg-secondary').addClass('bg-danger');
                    $('#btnExportExcelSelected').prop('disabled', false);
                    $('#btnBulkDeleteFromMenu').prop('disabled', false);
                    $('#bulkActionsBar').fadeIn(200);
                } else {
                    $('#exportSelectedCountBadge').text('0').removeClass('bg-success').addClass('bg-secondary');
                    $('#deleteSelectedMenuCountBadge').text('0').removeClass('bg-danger').addClass('bg-secondary');
                    $('#btnExportExcelSelected').prop('disabled', true);
                    $('#btnBulkDeleteFromMenu').prop('disabled', true);
                    $('#bulkActionsBar').fadeOut(200);
                }
            }

            // Alternar entre "solo esta página" y "todos los registros filtrados"
            $('#btnToggleSelectAllFiltered').on('click', function () {
                selectAllFilteredMode = !selectAllFilteredMode;
                updateBulkActionsVisibility();
            });

            // Seleccionar/Deseleccionar todos
            $('#selectAllMeasurements').on('change', function () {
                const isChecked = $(this).prop('checked');
                selectAllFilteredMode = false;
                $('.measurement-checkbox').prop('checked', isChecked);
                updateBulkActionsVisibility();
            });

            // Cambio en checkbox individual (delegado a body porque se generan dinámicamente)
            $('#measurementsTableBody').on('change', '.measurement-checkbox', function () {
                selectAllFilteredMode = false;
                updateBulkActionsVisibility();
            });

            // Botón ocultar acciones
            $('#btnHideBulkActions').click(function () {
                selectAllFilteredMode = false;
                $('.measurement-checkbox').prop('checked', false);
                updateBulkActionsVisibility();
            });

            // Botón eliminar selección (soporta selección de página O todos los registros filtrados)
            $('#btnBulkDelete').click(function () {
                const selectedIds = [];
                $('.measurement-checkbox:checked').each(function () {
                    selectedIds.push($(this).val());
                });

                if (!selectAllFilteredMode && selectedIds.length === 0) return;

                const countToDelete = selectAllFilteredMode ? totalFilteredRecords : selectedIds.length;
                const confirmMsg = selectAllFilteredMode
                    ? `⚠️ ATENCIÓN: Está a punto de eliminar TODOS los ${countToDelete.toLocaleString('es-ES')} registros que coinciden con el filtro actual.\n\nEsta acción no se puede deshacer. ¿Desea continuar?`
                    : `¿Está seguro que desea eliminar ${countToDelete} medición(es) seleccionada(s)?\nEsta acción no se puede deshacer.`;

                if (confirm(confirmMsg)) {
                    const btn = $(this);
                    const originalHtml = btn.html();
                    btn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Eliminando...').prop('disabled', true);

                    const payload = selectAllFilteredMode
                        ? { delete_all_filtered: true, filters: lastFilterParams }
                        : { measurement_ids: selectedIds };

                    $.ajax({
                        url: '/api/measurements/bulk-delete',
                        type: 'POST',
                        data: JSON.stringify(payload),
                        contentType: 'application/json',
                        headers: {
                            'Authorization': 'Bearer ' + localStorage.getItem('token'),
                            'Accept': 'application/json'
                        },
                        success: function (response) {
                            btn.html(originalHtml).prop('disabled', false);
                            if (response.success) {
                                selectAllFilteredMode = false;
                                alert(response.message);
                                currentPage = 1;
                                loadMeasurements();
                                $('#bulkActionsBar').fadeOut();
                            } else {
                                alert('Error: ' + (response.message || 'No se pudieron eliminar las mediciones'));
                            }
                        },
                        error: function (xhr) {
                            const errorMessage = xhr.responseJSON?.message || xhr.statusText;
                            alert('Error: ' + errorMessage);
                            btn.html(originalHtml).prop('disabled', false);
                        }
                    });
                }
            });

            // Lógica de ordenamiento
            $('.sortable').click(function () {
                const field = $(this).data('field');

                if (currentSortField === field) {
                    currentSortDirection = currentSortDirection === 'asc' ? 'desc' : 'asc';
                } else {
                    currentSortField = field;
                    currentSortDirection = 'asc';
                }

                // Actualizar iconos
                $('.sortable').each(function () {
                    $(this).find('i').removeClass('bi-arrow-up bi-arrow-down').addClass('bi-arrow-down-up text-muted');
                });

                const $icon = $(this).find('i');
                $icon.removeClass('bi-arrow-down-up text-muted')
                    .addClass(currentSortDirection === 'asc' ? 'bi-arrow-up text-primary' : 'bi-arrow-down text-primary');

                loadMeasurements();
            });

            // =========================================================
            // 🔍 CONTROL INTERACTIVO DE ZOOM, PANEO, ROTACIÓN Y CONTRASTE EN FOTOS
            // =========================================================
            let photoZoom = 1;
            let photoPanX = 0;
            let photoPanY = 0;
            let photoRotate = 0;
            let photoEnhanced = false;
            let isDraggingPhoto = false;
            let dragStartX = 0;
            let dragStartY = 0;

            const viewportEl = document.getElementById('photoViewerViewport');
            const photoEl = document.getElementById('modalPhoto');
            const zoomSliderEl = document.getElementById('photoZoomSlider');
            const zoomResetBtn = document.getElementById('btnZoomReset');
            const enhanceBtn = document.getElementById('btnEnhancePhoto');

            function applyPhotoTransform() {
                if (!photoEl) return;
                if (photoZoom <= 1) {
                    photoPanX = 0;
                    photoPanY = 0;
                }
                photoEl.style.transform = `translate(${photoPanX}px, ${photoPanY}px) scale(${photoZoom}) rotate(${photoRotate}deg)`;
                photoEl.style.filter = photoEnhanced ? 'contrast(1.4) brightness(1.08) saturate(1.15)' : 'none';
                if (zoomResetBtn) {
                    zoomResetBtn.innerText = Math.round(photoZoom * 100) + '%';
                }
                if (zoomSliderEl) {
                    zoomSliderEl.value = photoZoom;
                }
                if (viewportEl) {
                    viewportEl.style.cursor = isDraggingPhoto ? 'grabbing' : (photoZoom > 1 ? 'grab' : 'zoom-in');
                }
            }

            window.resetPhotoZoomState = function () {
                photoZoom = 1;
                photoPanX = 0;
                photoPanY = 0;
                photoRotate = 0;
                photoEnhanced = false;
                if (enhanceBtn) {
                    enhanceBtn.classList.remove('btn-warning', 'fw-bold');
                    enhanceBtn.classList.add('btn-outline-dark');
                }
                applyPhotoTransform();
            };

            function setPhotoZoomLevel(newZoom) {
                photoZoom = Math.min(5, Math.max(1, parseFloat(newZoom.toFixed(2))));
                applyPhotoTransform();
            }

            $('#btnZoomIn').click(function () {
                setPhotoZoomLevel(photoZoom + 0.35);
            });

            $('#btnZoomOut').click(function () {
                setPhotoZoomLevel(photoZoom - 0.35);
            });

            $('#btnZoomReset').click(function () {
                window.resetPhotoZoomState();
            });

            $('#photoZoomSlider').on('input', function () {
                setPhotoZoomLevel(parseFloat(this.value) || 1);
            });

            $('#btnRotateLeft').click(function () {
                photoRotate = (photoRotate - 90) % 360;
                applyPhotoTransform();
            });

            $('#btnRotateRight').click(function () {
                photoRotate = (photoRotate + 90) % 360;
                applyPhotoTransform();
            });

            $('#btnEnhancePhoto').click(function () {
                photoEnhanced = !photoEnhanced;
                $(this).toggleClass('btn-outline-dark', !photoEnhanced)
                       .toggleClass('btn-warning fw-bold', photoEnhanced);
                applyPhotoTransform();
            });

            if (viewportEl) {
                // Zoom con rueda del mouse
                viewportEl.addEventListener('wheel', function (e) {
                    e.preventDefault();
                    const delta = e.deltaY < 0 ? 0.25 : -0.25;
                    setPhotoZoomLevel(photoZoom + delta);
                }, { passive: false });

                // Doble clic para alternar rápido entre 100% y 250%
                viewportEl.addEventListener('dblclick', function (e) {
                    e.preventDefault();
                    if (photoZoom > 1.1) {
                        photoZoom = 1;
                        photoPanX = 0;
                        photoPanY = 0;
                    } else {
                        photoZoom = 2.5;
                    }
                    applyPhotoTransform();
                });

                // Arrastrar con el mouse (Pan)
                viewportEl.addEventListener('mousedown', function (e) {
                    if (photoZoom <= 1) return;
                    isDraggingPhoto = true;
                    dragStartX = e.clientX - photoPanX;
                    dragStartY = e.clientY - photoPanY;
                    if (photoEl) photoEl.style.transition = 'none';
                    applyPhotoTransform();
                });

                window.addEventListener('mousemove', function (e) {
                    if (!isDraggingPhoto) return;
                    photoPanX = e.clientX - dragStartX;
                    photoPanY = e.clientY - dragStartY;
                    applyPhotoTransform();
                });

                window.addEventListener('mouseup', function () {
                    if (!isDraggingPhoto) return;
                    isDraggingPhoto = false;
                    if (photoEl) photoEl.style.transition = 'transform 0.08s ease-out';
                    applyPhotoTransform();
                });

                // Soporte táctil para arrastrar en tablets/celulares
                viewportEl.addEventListener('touchstart', function (e) {
                    if (photoZoom <= 1 || e.touches.length !== 1) return;
                    isDraggingPhoto = true;
                    dragStartX = e.touches[0].clientX - photoPanX;
                    dragStartY = e.touches[0].clientY - photoPanY;
                    if (photoEl) photoEl.style.transition = 'none';
                }, { passive: true });

                viewportEl.addEventListener('touchmove', function (e) {
                    if (!isDraggingPhoto || e.touches.length !== 1) return;
                    e.preventDefault();
                    photoPanX = e.touches[0].clientX - dragStartX;
                    photoPanY = e.touches[0].clientY - dragStartY;
                    applyPhotoTransform();
                }, { passive: false });

                viewportEl.addEventListener('touchend', function () {
                    if (!isDraggingPhoto) return;
                    isDraggingPhoto = false;
                    if (photoEl) photoEl.style.transition = 'transform 0.08s ease-out';
                });
            }

            // =========================================================
            // 📊 EXPORTAR A EXCEL / CSV (MEDICIONES Y CONSUMOS)
            // =========================================================
            function buildCurrentExportFilterParams() {
                const params = {
                    group_id: $('#groupFilter').val() || '',
                    template_id: $('#templateFilter').val() || '',
                    sensor_id: $('#sensorFilter').val() || '',
                    identifier: $('#identifierFilter').val() || '',
                    date_from: $('#dateFrom').val() || '',
                    date_to: $('#dateTo').val() || '',
                    error_type: $('#errorFilter').val() || currentErrorType || '',
                    has_photo: $('#photoFilter').val() || '',
                    consumption_type: $('#consumptionFilter').val() || '',
                    is_community: filterOnlyCommunity ? 'true' : '',
                    search: $('#searchInput').val() || '',
                    custom_field: $('#customFieldSelect').val() || '',
                    custom_operator: $('#customOperatorSelect').val() || 'or',
                    custom_values: $('#customValuesInput').val() || '',
                    sort_field: currentSortField,
                    sort_direction: currentSortDirection
                };
                Object.keys(params).forEach(k => {
                    if (!params[k]) delete params[k];
                });
                return params;
            }

            function triggerExportAllFiltered() {
                const params = buildCurrentExportFilterParams();
                window.location.href = '/mediciones/export?' + new URLSearchParams(params).toString();
            }

            function triggerExportSelectedOnly() {
                if (selectAllFilteredMode) {
                    const exportParams = Object.assign({}, lastFilterParams, {
                        sort_field: currentSortField,
                        sort_direction: currentSortDirection
                    });
                    Object.keys(exportParams).forEach(k => {
                        if (!exportParams[k]) delete exportParams[k];
                    });
                    window.location.href = '/mediciones/export?' + new URLSearchParams(exportParams).toString();
                    return;
                }

                const selectedIds = [];
                $('.measurement-checkbox:checked').each(function () {
                    selectedIds.push($(this).val());
                });

                if (selectedIds.length === 0) {
                    alert('Por favor seleccioná al menos una medición marcando sus casillas en la tabla.');
                    return;
                }

                const params = {
                    ids: selectedIds.join(','),
                    sort_field: currentSortField,
                    sort_direction: currentSortDirection
                };
                window.location.href = '/mediciones/export?' + new URLSearchParams(params).toString();
            }

            $('#btnExportExcelAllFiltered').click(function () {
                triggerExportAllFiltered();
            });

            $('#btnExportExcelSelected, #btnBulkExportExcel').click(function () {
                triggerExportSelectedOnly();
            });

            $('#btnBulkDeleteFromMenu').click(function () {
                $('#btnBulkDelete').click();
            });

            $('#btnRefreshMeasurementsMenu, #btnRefreshMeasurementsSmall').click(function () {
                loadMeasurements();
            });

            // =========================================================
            // 🔄 AUDITORÍA: CAMBIO DE MEDIDOR, CORRECCIÓN Y ELIMINACIÓN
            // =========================================================
            $(document).on('click', '.btn-mark-reset', function () {
                const id = $(this).data('id');
                const sensor = $(this).data('sensor');
                const val = $(this).data('value');
                const date = $(this).data('date');

                $('#resetModalMeasurementId').val(id);
                $('#resetModalDisplayId').text('#' + id);
                $('#resetModalDisplaySensor').text(sensor);
                $('#resetModalDisplayValue').text(val);
                $('#resetModalDisplayDate').text(date);

                $('#confirmResetModal').modal('show');
            });

            $('#btnConfirmReset').click(function () {
                const id = $('#resetModalMeasurementId').val();
                if (!id) return;

                const btn = $(this);
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Guardando...');

                $.ajax({
                    url: `/mediciones/${id}/mark-reset`,
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json'
                    },
                    data: {
                        is_reset: 1,
                        reset_type: 'simple'
                    },
                    success: function (resp) {
                        btn.prop('disabled', false).html('<i class="bi bi-check-circle me-1"></i> Confirmar Cambio de Medidor');
                        $('#confirmResetModal').modal('hide');
                        showErrorDetailsModal(currentErrorType);
                        loadMeasurements();
                    },
                    error: function (xhr) {
                        btn.prop('disabled', false).html('<i class="bi bi-check-circle me-1"></i> Confirmar Cambio de Medidor');
                        alert(xhr.responseJSON?.message || 'Error al registrar cambio de medidor.');
                    }
                });
            });

            // Visualizador directo de fotos desde el modal de auditoría
            $(document).on('click', '.btn-view-photo-modal', function (e) {
                e.stopPropagation();
                const photoPath = $(this).data('photo-path');
                const mId = $(this).data('id');
                if (!photoPath) return;
                openMeasurementPhotoModal(mId, photoPath, true, false);
            });

            // Inspeccionar foto desde el modal de edición rápida
            $(document).on('click', '.btn-inspect-quick-photo', function () {
                const photoPath = $('#btnQuickEditOpenPhoto').data('photo-path');
                const mId = $('#btnQuickEditOpenPhoto').data('id');
                if (!photoPath) return;
                openMeasurementPhotoModal(mId, photoPath, true, false);
            });

            $(document).on('click', '.btn-quick-edit', function () {
                const id = $(this).data('id');
                const val = $(this).data('value');
                const rawDate = $(this).data('date');
                const photo = $(this).data('photo');
                const prevVal = $(this).data('prev-val');
                const prevDate = $(this).data('prev-date');
                const nextVal = $(this).data('next-val');
                const nextDate = $(this).data('next-date');

                $('#quickEditMeasurementId').val(id);
                $('#quickEditDisplayId').val('#' + id);
                $('#quickEditValue').val(val);

                let dateVal = '';
                if (rawDate) {
                    const d = new Date(rawDate);
                    if (!isNaN(d.getTime())) {
                        const pad = num => String(num).padStart(2, '0');
                        dateVal = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
                    }
                }
                $('#quickEditDate').val(dateVal);

                // Configurar foto de evidencia
                if (photo) {
                    $('#quickEditPhotoThumb').attr('src', photo);
                    $('#btnQuickEditOpenPhoto').data('photo-path', photo).data('id', id);
                    $('#quickEditPhotoContainer').removeClass('d-none');
                    $('#quickEditNoPhotoNotice').addClass('d-none');
                } else {
                    $('#quickEditPhotoContainer').addClass('d-none');
                    $('#quickEditNoPhotoNotice').removeClass('d-none');
                }

                // Configurar contexto secuencial
                $('#quickEditPrevInfo').text(prevVal !== '' ? `${prevVal} (${prevDate})` : 'Ninguna (Primera medición)');
                $('#quickEditNextInfo').text(nextVal !== '' ? `${nextVal} (${nextDate})` : 'Ninguna (Última medición)');

                let safeRangeMsg = '';
                if (prevVal !== '' && nextVal !== '') {
                    safeRangeMsg = `<i class="bi bi-shield-check me-1"></i> Rango recomendado sin generar consumos negativos: entre <strong>${prevVal}</strong> y <strong>${nextVal}</strong>`;
                } else if (prevVal !== '') {
                    safeRangeMsg = `<i class="bi bi-shield-check me-1"></i> Mínimo recomendado sin consumo negativo: &ge; <strong>${prevVal}</strong>`;
                } else if (nextVal !== '') {
                    safeRangeMsg = `<i class="bi bi-shield-check me-1"></i> Máximo recomendado: &le; <strong>${nextVal}</strong>`;
                }
                $('#quickEditSafeRangeNotice').html(safeRangeMsg);

                $('#quickEditAlert').addClass('d-none').text('');
                $('#quickEditMeasurementModal').modal('show');
            });

            $('#btnSaveQuickEdit').click(function () {
                const id = $('#quickEditMeasurementId').val();
                const val = $('#quickEditValue').val();
                const date = $('#quickEditDate').val();
                const force = $('#quickEditForce').is(':checked');
                const syncPhotoDate = $('#quickEditSyncPhotoDate').is(':checked');

                if (val === '' || !date) {
                    $('#quickEditAlert').removeClass('d-none').text('Por favor complete la lectura y la fecha.');
                    return;
                }

                const btn = $(this);
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Guardando...');

                $.ajax({
                    url: `/api/measurements/${id}`,
                    type: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    },
                    data: {
                        'data': { 'valor': parseFloat(val) },
                        'measured_at': date,
                        'force': force ? 1 : 0,
                        'sync_photo_date_name': syncPhotoDate ? 1 : 0
                    },
                    success: function (resp) {
                        btn.prop('disabled', false).html('<i class="bi bi-check-lg me-1"></i> Guardar Corrección');
                        $('#quickEditMeasurementModal').modal('hide');
                        showErrorDetailsModal(currentErrorType);
                        loadMeasurements();
                    },
                    error: function (xhr) {
                        btn.prop('disabled', false).html('<i class="bi bi-check-lg me-1"></i> Guardar Corrección');
                        const msg = xhr.responseJSON?.message || 'Error al actualizar la medición.';
                        $('#quickEditAlert').removeClass('d-none').text(msg);
                    }
                });
            });

            $(document).on('click', '.btn-quick-delete', function () {
                const id = $(this).data('id');
                if (!confirm(`¿Estás seguro de que deseas eliminar permanentemente la medición #${id}?`)) {
                    return;
                }

                $.ajax({
                    url: `/api/measurements/${id}`,
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    },
                    success: function (resp) {
                        showErrorDetailsModal(currentErrorType);
                        loadMeasurements();
                    },
                    error: function (xhr) {
                        alert(xhr.responseJSON?.message || 'Error al eliminar la medición.');
                    }
                });
            });

            // =========================================================
            // 📦 ASISTENTE DE CARGA MASIVA DE FOTOS (ZIP / MULTI-ARCHIVO)
            // =========================================================
            let selectedBulkFiles = [];
            let currentBulkPhotoItems = [];
            let currentBulkPhotoFilter = 'all';

            function resetBulkPhotoSubmitButton(enable = false) {
                $('#btnSubmitBulkPhotos')
                    .prop('disabled', !enable)
                    .removeClass('btn-success')
                    .addClass('btn-primary')
                    .html('<i class="bi bi-cloud-arrow-up me-1"></i> Subir y Guardar Fotos');
                $('#btnRetryBulkPhotos').addClass('d-none');
                $('#bulkPhotoFooterHint').html('<i class="bi bi-info-circle me-1"></i> Al presionar <strong>Subir y Guardar Fotos</strong>, los archivos se validan y se guardan en el servidor en un solo paso.');
            }

            $('#btnBulkUploadPhotos').click(function () {
                selectedBulkFiles = [];
                currentBulkPhotoItems = [];
                currentBulkPhotoFilter = 'all';
                $('#bulkPhotoInput').val('');
                $('#selectedFilesSummary').addClass('d-none').empty();
                $('#bulkUploadProgressContainer').addClass('d-none');
                $('#bulkUploadProgressBar').css('width', '0%');
                $('#bulkUploadPercent').text('0%');
                $('#bulkUploadResults').addClass('d-none');
                $('#bulkPhotoAuditSection').addClass('d-none');
                $('#bulkPhotoSearchInput').val('');
                resetBulkPhotoSubmitButton(false);
                $('#bulkUploadPhotosModal').modal('show');
            });

            const dropZone = document.getElementById('bulkDropZone');
            if (dropZone) {
                ['dragenter', 'dragover'].forEach(eventName => {
                    dropZone.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        dropZone.classList.add('bg-primary-subtle', 'border-primary');
                    }, false);
                });

                ['dragleave', 'drop'].forEach(eventName => {
                    dropZone.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        dropZone.classList.remove('bg-primary-subtle', 'border-primary');
                    }, false);
                });

                dropZone.addEventListener('drop', (e) => {
                    const dt = e.dataTransfer;
                    if (dt && dt.files && dt.files.length > 0) {
                        handleSelectedBulkFiles(dt.files);
                    }
                }, false);
            }

            $('#bulkPhotoInput').on('change', function () {
                if (this.files && this.files.length > 0) {
                    handleSelectedBulkFiles(this.files);
                }
            });

            function handleSelectedBulkFiles(files) {
                selectedBulkFiles = Array.from(files);
                if (selectedBulkFiles.length === 0) {
                    $('#btnSubmitBulkPhotos').prop('disabled', true);
                    return;
                }

                const isZip = selectedBulkFiles.length === 1 && selectedBulkFiles[0].name.toLowerCase().endsWith('.zip');
                let summaryText = '';
                if (isZip) {
                    const sizeMb = (selectedBulkFiles[0].size / (1024 * 1024)).toFixed(2);
                    summaryText = `<i class="bi bi-file-earmark-zip-fill me-1"></i> Archivo ZIP listo: <strong>${escapeHtml(selectedBulkFiles[0].name)}</strong> (${sizeMb} MB)`;
                } else {
                    summaryText = `<i class="bi bi-images me-1"></i> <strong>${selectedBulkFiles.length}</strong> fotos seleccionadas para carga.`;
                }

                $('#selectedFilesSummary').removeClass('d-none').html(summaryText);
                resetBulkPhotoSubmitButton(true);
                $('#bulkUploadResults').addClass('d-none');
            }

            function renderBulkPhotoAuditTable() {
                const search = ($('#bulkPhotoSearchInput').val() || '').toLowerCase().trim();
                let filtered = currentBulkPhotoItems;

                if (currentBulkPhotoFilter === 'linked') {
                    filtered = filtered.filter(item => item.status === 'linked');
                } else if (currentBulkPhotoFilter === 'issues') {
                    filtered = filtered.filter(item => item.status !== 'linked');
                }

                if (search) {
                    filtered = filtered.filter(item => {
                        return (item.file && item.file.toLowerCase().includes(search)) ||
                               (item.reason && item.reason.toLowerCase().includes(search)) ||
                               (item.sensor && item.sensor.toLowerCase().includes(search)) ||
                               (item.identifier && item.identifier.toLowerCase().includes(search)) ||
                               (item.group && item.group.toLowerCase().includes(search));
                    });
                }

                const totalFiltered = filtered.length;
                const limit = 250;
                const toShow = filtered.slice(0, limit);

                if (toShow.length === 0) {
                    $('#bulkPhotoAuditTableBody').html(`
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">
                                <i class="bi bi-info-circle me-1"></i> No se encontraron archivos con los criterios seleccionados.
                            </td>
                        </tr>
                    `);
                    $('#bulkPhotoTableFooter').text('0 archivos mostrados');
                    return;
                }

                let html = '';
                toShow.forEach((item) => {
                    const itemIdx = currentBulkPhotoItems.indexOf(item);
                    let badgeClass = 'bg-secondary';
                    if (item.status === 'linked') {
                        badgeClass = 'bg-success';
                    } else if (item.status === 'expired') {
                        badgeClass = 'bg-warning text-dark';
                    } else if (item.status === 'invalid_format') {
                        badgeClass = 'bg-danger';
                    }

                    const sensorInfo = item.sensor && item.sensor !== '-' ? `${escapeHtml(item.sensor)} <small class="text-muted">(${escapeHtml(item.identifier || '')})</small>` : '<span class="text-muted">-</span>';
                    const dateInfo = item.date && item.date !== '-' ? escapeHtml(item.date) : '<span class="text-muted">-</span>';
                    const actionCell = (item.status === 'no_match')
                        ? `<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 text-nowrap btn-open-link-unmatched" data-item-index="${itemIdx}" title="Vincular a una medición y renombrar el archivo físico en el servidor">
                               <i class="bi bi-link-45deg"></i> Vincular / Renombrar
                           </button>`
                        : (item.status === 'linked' ? '<span class="text-success small"><i class="bi bi-check-lg"></i></span>' : '<span class="text-muted small">-</span>');

                    html += `
                        <tr>
                            <td class="fw-semibold text-break" style="max-width: 170px;">
                                <i class="bi bi-file-earmark-image me-1 text-primary"></i>${escapeHtml(item.file)}
                            </td>
                            <td>
                                <span class="badge ${badgeClass}" style="font-size: 0.72rem;">${escapeHtml(item.status_label || item.status)}</span>
                            </td>
                            <td class="text-break" style="max-width: 240px;">
                                ${escapeHtml(item.reason || '')}
                            </td>
                            <td>
                                ${sensorInfo}
                            </td>
                            <td>
                                ${dateInfo}
                            </td>
                            <td class="text-center">
                                ${actionCell}
                            </td>
                        </tr>
                    `;
                });

                $('#bulkPhotoAuditTableBody').html(html);

                if (totalFiltered > limit) {
                    $('#bulkPhotoTableFooter').html(`Mostrando primeros <strong>${limit}</strong> de <strong>${totalFiltered}</strong> registros filtrados en pantalla.`);
                } else {
                    $('#bulkPhotoTableFooter').html(`Mostrando <strong>${totalFiltered}</strong> registros.`);
                }
            }

            function downloadBulkPhotoReport() {
                if (!currentBulkPhotoItems || currentBulkPhotoItems.length === 0) {
                    alert('No hay registros de fotos procesadas para descargar.');
                    return;
                }

                const headers = ['Nombre_Archivo', 'Estado', 'Motivo_Diagnostico', 'Medidor_Sensor', 'Identificador', 'Grupo', 'Fecha_Medicion', 'ID_Medicion'];
                const escapeCsv = (str) => {
                    if (str === null || str === undefined) return '""';
                    const s = String(str).replace(/"/g, '""');
                    return `"${s}"`;
                };

                let csv = '\uFEFF'; // BOM UTF-8 para apertura directa en Microsoft Excel
                csv += headers.map(escapeCsv).join(';') + '\r\n';

                currentBulkPhotoItems.forEach(item => {
                    const row = [
                        item.file || '',
                        item.status_label || item.status || '',
                        item.reason || '',
                        item.sensor || '',
                        item.identifier || '',
                        item.group || '',
                        item.date || '',
                        item.measurement_id || ''
                    ];
                    csv += row.map(escapeCsv).join(';') + '\r\n';
                });

                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                const now = new Date();
                const pad = (n) => String(n).padStart(2, '0');
                const timestamp = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`;
                a.href = url;
                a.download = `informe_procesamiento_fotos_${timestamp}.csv`;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            }

            $('#btnToggleBulkPhotoAudit').click(function () {
                $('#bulkPhotoAuditSection').toggleClass('d-none');
            });

            $('#bulkPhotoFilterTabs button').click(function () {
                $('#bulkPhotoFilterTabs button').removeClass('active btn-primary btn-success btn-danger').addClass('btn-outline-secondary');
                $(this).removeClass('btn-outline-secondary').addClass('active');

                const filter = $(this).data('filter');
                if (filter === 'all') {
                    $(this).addClass('btn-primary');
                } else if (filter === 'linked') {
                    $(this).addClass('btn-success');
                } else if (filter === 'issues') {
                    $(this).addClass('btn-danger');
                }

                currentBulkPhotoFilter = filter;
                renderBulkPhotoAuditTable();
            });

            $('#bulkPhotoSearchInput').on('input', function () {
                renderBulkPhotoAuditTable();
            });

            $('#btnDownloadBulkPhotoReport').click(function () {
                downloadBulkPhotoReport();
            });

            async function runBulkPhotosUpload() {
                if (selectedBulkFiles.length === 0) return;

                const isZip = selectedBulkFiles.length === 1 && selectedBulkFiles[0].name.toLowerCase().endsWith('.zip');
                const BATCH_SIZE = 15; // Evita que PHP max_file_uploads (20-100 en cPanel/Wiroos) o post_max_size trunque archivos

                $('#btnSubmitBulkPhotos')
                    .prop('disabled', true)
                    .removeClass('btn-success')
                    .addClass('btn-primary')
                    .html('<span class="spinner-border spinner-border-sm me-1"></span> Subiendo y guardando...');
                $('#btnRetryBulkPhotos').addClass('d-none');
                $('#bulkUploadProgressContainer').removeClass('d-none');
                $('#bulkUploadResults').addClass('d-none');
                $('#bulkUploadProgressBar').css('width', '5%');
                $('#bulkUploadPercent').text('5%');

                // Acumulador unificado para todos los lotes
                const combined = {
                    total_evaluated: 0,
                    linked_count: 0,
                    rejected_older_than_year: 0,
                    skipped_no_match: 0,
                    items: []
                };

                const uploadBatch = (formData, onProgress) => {
                    return new Promise((resolve, reject) => {
                        const reqHeaders = { 'Accept': 'application/json' };
                        const token = localStorage.getItem('token');
                        if (token) reqHeaders['Authorization'] = 'Bearer ' + token;

                        $.ajax({
                            url: '/api/measurements/bulk-upload-photos',
                            type: 'POST',
                            data: formData,
                            processData: false,
                            contentType: false,
                            headers: reqHeaders,
                            xhr: function () {
                                const xhr = new window.XMLHttpRequest();
                                xhr.upload.addEventListener('progress', function (evt) {
                                    if (evt.lengthComputable && typeof onProgress === 'function') {
                                        onProgress(evt.loaded / evt.total);
                                    }
                                }, false);
                                return xhr;
                            },
                            success: function (res) {
                                if (res && res.success && res.summary) {
                                    resolve(res.summary);
                                } else {
                                    reject(new Error((res && res.message) ? res.message : 'Error en la subida.'));
                                }
                            },
                            error: function (xhr) {
                                reject(new Error(xhr.responseJSON?.message || `Error HTTP ${xhr.status} al procesar el lote de fotos.`));
                            }
                        });
                    });
                };

                try {
                    if (isZip) {
                        $('#bulkUploadStatusText').text('Subiendo y guardando fotos del archivo ZIP en el servidor...');
                        const formData = new FormData();
                        formData.append('zip_file', selectedBulkFiles[0]);
                        const s = await uploadBatch(formData, (ratio) => {
                            const pct = Math.max(5, Math.round(ratio * 90));
                            $('#bulkUploadProgressBar').css('width', pct + '%');
                            $('#bulkUploadPercent').text(pct + '%');
                        });
                        combined.total_evaluated += Number(s.total_evaluated || 0);
                        combined.linked_count += Number(s.linked_count || 0);
                        combined.rejected_older_than_year += Number(s.rejected_older_than_year || 0);
                        combined.skipped_no_match += Number(s.skipped_no_match || 0);
                        if (Array.isArray(s.items)) combined.items.push(...s.items);
                    } else {
                        const totalFiles = selectedBulkFiles.length;
                        const totalBatches = Math.ceil(totalFiles / BATCH_SIZE);

                        for (let b = 0; b < totalBatches; b++) {
                            const start = b * BATCH_SIZE;
                            const end = Math.min(start + BATCH_SIZE, totalFiles);
                            const batchFiles = selectedBulkFiles.slice(start, end);

                            $('#bulkUploadStatusText').text(
                                totalBatches > 1
                                    ? `Subiendo y guardando lote ${b + 1} de ${totalBatches} (${end} de ${totalFiles} fotos)...`
                                    : `Subiendo y guardando ${totalFiles} fotos en el servidor...`
                            );

                            const formData = new FormData();
                            batchFiles.forEach(file => {
                                formData.append('photos[]', file);
                            });

                            const s = await uploadBatch(formData, (ratio) => {
                                const overall = Math.round(((b + ratio * 0.9) / totalBatches) * 98);
                                const pct = Math.max(5, Math.min(99, overall));
                                $('#bulkUploadProgressBar').css('width', pct + '%');
                                $('#bulkUploadPercent').text(pct + '%');
                            });

                            combined.total_evaluated += Number(s.total_evaluated || 0);
                            combined.linked_count += Number(s.linked_count || 0);
                            combined.rejected_older_than_year += Number(s.rejected_older_than_year || 0);
                            combined.skipped_no_match += Number(s.skipped_no_match || 0);
                            if (Array.isArray(s.items)) {
                                combined.items.push(...s.items);
                            }

                            const afterBatchPct = Math.round(((b + 1) / totalBatches) * 100);
                            $('#bulkUploadProgressBar').css('width', afterBatchPct + '%');
                            $('#bulkUploadPercent').text(afterBatchPct + '%');
                        }
                    }

                    $('#bulkUploadStatusText').text('¡Fotos subidas y guardadas en el servidor!');
                    $('#bulkUploadProgressBar').css('width', '100%');
                    $('#bulkUploadPercent').text('100%');

                    $('#statTotalEvaluated').text(combined.total_evaluated);
                    $('#statLinkedCount').text(combined.linked_count);
                    $('#statRejectedOlder').text(combined.rejected_older_than_year);
                    $('#statSkippedNoMatch').text(combined.skipped_no_match);

                    currentBulkPhotoItems = combined.items;
                    currentBulkPhotoFilter = 'all';
                    $('#bulkPhotoFilterTabs button').removeClass('active btn-primary btn-success btn-danger').addClass('btn-outline-secondary');
                    $('#bulkPhotoFilterTabs button[data-filter="all"]').removeClass('btn-outline-secondary').addClass('active btn-primary');

                    $('#bulkPhotoAuditCount').text(currentBulkPhotoItems.length);
                    $('#bulkUploadTimestamp').text(new Date().toLocaleTimeString());

                    const linkedCount = currentBulkPhotoItems.filter(x => x.status === 'linked').length;
                    const issuesCount = currentBulkPhotoItems.filter(x => x.status !== 'linked').length;
                    $('#tabCountAll').text(currentBulkPhotoItems.length);
                    $('#tabCountLinked').text(linkedCount);
                    $('#tabCountIssues').text(issuesCount);

                    renderBulkPhotoAuditTable();
                    $('#bulkUploadResults').removeClass('d-none');

                    // Bloquear botón principal tras finalizar para dejar 100% claro que ya se subieron y evitar cargas repetidas inútiles
                    $('#btnSubmitBulkPhotos')
                        .prop('disabled', true)
                        .removeClass('btn-primary')
                        .addClass('btn-success')
                        .html('<i class="bi bi-check-circle-fill me-1"></i> Fotos ya guardadas');
                    $('#btnRetryBulkPhotos').removeClass('d-none');
                    $('#bulkPhotoFooterHint').html('<i class="bi bi-check-circle-fill text-success me-1"></i> <strong>Listo:</strong> ya puedes cerrar esta ventana o seleccionar archivos nuevos para otra carga.');

                    // Recargar la tabla para mostrar las nuevas fotos inmediatamente
                    loadMeasurements();
                } catch (err) {
                    $('#bulkUploadProgressContainer').addClass('d-none');
                    resetBulkPhotoSubmitButton(true);
                    alert(err.message || 'Error al procesar el lote de fotos en el servidor.');
                }
            }

            $('#btnSubmitBulkPhotos').click(function () {
                runBulkPhotosUpload();
            });

            $('#btnRetryBulkPhotos').click(function () {
                if (confirm('Las fotos vinculadas de este lote YA fueron guardadas en el servidor. Solo conviene repetir la carga si acabás de corregir nombres de foto en la BD.\n\n¿Deseas volver a subir este mismo lote de todos modos?')) {
                    runBulkPhotosUpload();
                }
            });

            // =========================================================
            // 🔗 VINCULAR / RENOMBRAR FOTO NO COINCIDENTE A UNA MEDICIÓN
            // =========================================================
            let activeUnmatchedItemIndex = null;
            let selectedUnmatchedTargetMeasurement = null;

            function searchUnmatchedTargetMeasurements(queryText) {
                const params = {
                    per_page: 15,
                    sort_field: 'measured_at',
                    sort_direction: 'desc'
                };
                const currentGroup = $('#groupFilter').val();
                if (currentGroup) params.group_id = currentGroup;
                if (queryText) params.search = queryText;

                $('#linkUnmatchedResultsBody').html('<tr><td colspan="6" class="text-center py-3"><span class="spinner-border spinner-border-sm me-1"></span> Buscando mediciones...</td></tr>');
                $('#btnConfirmLinkUnmatchedPhoto').prop('disabled', true);
                selectedUnmatchedTargetMeasurement = null;

                $.ajax({
                    url: '/api/measurements',
                    type: 'GET',
                    data: params,
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    },
                    success: function (res) {
                        const rows = (res && res.success && Array.isArray(res.data)) ? res.data : [];
                        if (rows.length === 0) {
                            $('#linkUnmatchedResultsBody').html('<tr><td colspan="6" class="text-center text-muted py-3">No se encontraron mediciones con ese criterio.</td></tr>');
                            return;
                        }

                        let html = '';
                        rows.forEach(m => {
                            const sName = m.sensor?.name || ('Sensor #' + m.sensor_id);
                            const sIdent = m.sensor?.identifier || '';
                            const gName = m.sensor?.group?.name || '';
                            const dStr = m.measured_at ? new Date(m.measured_at).toLocaleDateString('es-ES') : '-';
                            const valStr = m.data?.valor ?? '-';
                            const dbFoto = m.data?.foto || 'Sin Foto';
                            const dbBase = dbFoto !== 'Sin Foto' ? String(dbFoto).replace(/\\/g, '/').split('/').pop() : 'Sin Foto';

                            html += `
                                <tr class="unmatched-target-row" style="cursor:pointer;" data-mid="${m.id}"
                                    data-sensor="${escapeHtml(sName)}" data-ident="${escapeHtml(sIdent)}"
                                    data-group="${escapeHtml(gName)}" data-date="${escapeHtml(dStr)}" data-dbfoto="${escapeHtml(dbBase)}">
                                    <td class="text-center">
                                        <input type="radio" class="form-check-input unmatched-target-radio" name="unmatchedTargetMeasurement" value="${m.id}">
                                    </td>
                                    <td class="fw-bold">#${m.id}</td>
                                    <td>
                                        <div class="fw-semibold">${escapeHtml(sName)}</div>
                                        <small class="text-muted">${escapeHtml(sIdent)}${gName ? ' · ' + escapeHtml(gName) : ''}</small>
                                    </td>
                                    <td class="text-nowrap">${escapeHtml(dStr)}</td>
                                    <td>${escapeHtml(String(valStr))}</td>
                                    <td><code class="small">${escapeHtml(dbBase)}</code></td>
                                </tr>
                            `;
                        });
                        $('#linkUnmatchedResultsBody').html(html);
                    },
                    error: function () {
                        $('#linkUnmatchedResultsBody').html('<tr><td colspan="6" class="text-center text-danger py-3">Error al buscar mediciones.</td></tr>');
                    }
                });
            }

            $(document).on('click', '.btn-open-link-unmatched', function () {
                const idx = parseInt($(this).data('item-index'), 10);
                const item = currentBulkPhotoItems[idx];
                if (!item) return;

                activeUnmatchedItemIndex = idx;
                selectedUnmatchedTargetMeasurement = null;
                $('#linkUnmatchedFilename').text(item.file);
                $('#linkModeKeepDb').prop('checked', true);
                $('#linkUnmatchedFeedback').addClass('d-none').empty();
                $('#btnConfirmLinkUnmatchedPhoto').prop('disabled', true);

                // Sugerir búsqueda inicial a partir del prefijo numérico/código del nombre del archivo
                const nameBase = String(item.file || '').replace(/\.[^.]+$/, '');
                const firstToken = nameBase.split(/[_\-\s]+/)[0] || '';
                $('#linkUnmatchedSearchInput').val(firstToken);
                $('#linkUnmatchedPhotoModal').modal('show');
                searchUnmatchedTargetMeasurements(firstToken);
            });

            $('#btnSearchUnmatchedTarget').click(function () {
                searchUnmatchedTargetMeasurements(($('#linkUnmatchedSearchInput').val() || '').trim());
            });

            $('#linkUnmatchedSearchInput').on('keypress', function (e) {
                if (e.which === 13) {
                    e.preventDefault();
                    searchUnmatchedTargetMeasurements(($(this).val() || '').trim());
                }
            });

            $(document).on('click', '.unmatched-target-row', function () {
                $(this).find('.unmatched-target-radio').prop('checked', true).trigger('change');
            });

            $(document).on('change', '.unmatched-target-radio', function () {
                const $row = $(this).closest('tr');
                selectedUnmatchedTargetMeasurement = {
                    id: $row.data('mid'),
                    sensor: $row.data('sensor'),
                    ident: $row.data('ident'),
                    group: $row.data('group'),
                    date: $row.data('date'),
                    dbFoto: $row.data('dbfoto')
                };
                const targetNameHint = (selectedUnmatchedTargetMeasurement.dbFoto && selectedUnmatchedTargetMeasurement.dbFoto !== 'Sin Foto')
                    ? `La imagen se guardará físicamente en el servidor como <code>${escapeHtml(selectedUnmatchedTargetMeasurement.dbFoto)}</code> para coincidir con la BD.`
                    : `Esta medición tiene "Sin Foto" en BD: se conservará el nombre subido y se vinculará en la BD.`;
                $('#linkModeKeepDbHint').html(targetNameHint);
                $('#btnConfirmLinkUnmatchedPhoto').prop('disabled', false);
            });

            $('#btnConfirmLinkUnmatchedPhoto').click(function () {
                if (activeUnmatchedItemIndex === null || !selectedUnmatchedTargetMeasurement) return;
                const item = currentBulkPhotoItems[activeUnmatchedItemIndex];
                if (!item) return;

                const namingMode = $('input[name="linkNamingMode"]:checked').val() || 'keep_db_name';
                const formData = new FormData();
                formData.append('naming_mode', namingMode);

                // Usar el archivo temporal guardado en servidor o, como respaldo, el File en memoria
                if (item.temp_photo_file) {
                    formData.append('temp_photo_file', item.temp_photo_file);
                } else {
                    const localMatch = selectedBulkFiles.find(f => f.name === item.file);
                    if (!localMatch) {
                        $('#linkUnmatchedFeedback').removeClass('d-none').html('<div class="alert alert-danger py-2 small mb-0">No se encontró el archivo para subir. Vuelve a seleccionarlo.</div>');
                        return;
                    }
                    formData.append('foto', localMatch);
                }

                const btn = $(this);
                const origHtml = btn.html();
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Guardando...');
                $('#linkUnmatchedFeedback').addClass('d-none').empty();

                $.ajax({
                    url: `/api/measurements/${selectedUnmatchedTargetMeasurement.id}/update-photo`,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    },
                    success: function (res) {
                        if (res && res.success) {
                            // Actualizar estado del ítem en la tabla de auditoría en vivo
                            item.status = 'linked';
                            item.status_label = 'Vinculada (Renombrada)';
                            item.reason = res.message || `Vinculada a medición #${selectedUnmatchedTargetMeasurement.id}`;
                            item.sensor = selectedUnmatchedTargetMeasurement.sensor || '-';
                            item.identifier = selectedUnmatchedTargetMeasurement.ident || '-';
                            item.group = selectedUnmatchedTargetMeasurement.group || '-';
                            item.date = selectedUnmatchedTargetMeasurement.date || '-';
                            item.measurement_id = selectedUnmatchedTargetMeasurement.id;
                            item.temp_photo_file = null;

                            const linkedCount = currentBulkPhotoItems.filter(x => x.status === 'linked').length;
                            const noMatchCount = currentBulkPhotoItems.filter(x => x.status === 'no_match').length;
                            const issuesCount = currentBulkPhotoItems.filter(x => x.status !== 'linked').length;

                            $('#statLinkedCount').text(linkedCount);
                            $('#statSkippedNoMatch').text(noMatchCount);
                            $('#tabCountLinked').text(linkedCount);
                            $('#tabCountIssues').text(issuesCount);

                            renderBulkPhotoAuditTable();
                            loadMeasurements();
                            $('#linkUnmatchedPhotoModal').modal('hide');
                        } else {
                            $('#linkUnmatchedFeedback').removeClass('d-none').html(`<div class="alert alert-danger py-2 small mb-0">❌ ${escapeHtml(res?.message || 'Error al vincular')}</div>`);
                        }
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || 'Error al vincular la imagen en el servidor.';
                        $('#linkUnmatchedFeedback').removeClass('d-none').html(`<div class="alert alert-danger py-2 small mb-0">❌ ${escapeHtml(msg)}</div>`);
                    },
                    complete: function () {
                        btn.prop('disabled', false).html(origHtml);
                    }
                });
            });

            // =========================================================
            // 📡 RADAR GLOBAL DE ANOMALÍAS
            // =========================================================
            $('#btnOpenGlobalRadar').click(function () {
                if (!$('#radarStartDate').val()) {
                    const now = new Date();
                    const startStr = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().substring(0, 10);
                    $('#radarStartDate').val(startStr);
                }
                if (!$('#radarEndDate').val()) {
                    const now = new Date();
                    const endStr = new Date(now.getFullYear(), now.getMonth() + 1, 0).toISOString().substring(0, 10);
                    $('#radarEndDate').val(endStr);
                }
                $('#radarResults').addClass('d-none');
                $('#radarLoading').addClass('d-none');
                $('#globalRadarModal').modal('show');
            });

            $('#btnScanGlobal').click(function () {
                const start = $('#radarStartDate').val();
                const end = $('#radarEndDate').val();
                const threshold = $('#radarThreshold').val() || 50;
                const stagnation = $('#radarStagnation').val() || 15;

                if (!start || !end) {
                    alert('Selecciona cotas de inicio y fin.');
                    return;
                }

                $('#radarResults').addClass('d-none');
                $('#radarLoading').removeClass('d-none');

                $.ajax({
                    url: '/api/consumptions/global-anomalies',
                    type: 'POST',
                    data: {
                        start_date: start,
                        end_date: end,
                        anomaly_threshold: threshold,
                        stagnation_days: stagnation
                    },
                    success: function (res) {
                        $('#radarLoading').addClass('d-none');
                        if (res.success && res.data) {
                            $('#radarCount').text(res.data.length);
                            const tbody = $('#radarTableBody');
                            tbody.empty();

                            if (res.data.length === 0) {
                                tbody.append('<tr><td colspan="3" class="text-center text-success py-3"><i class="bi bi-check-circle-fill"></i> Todos los sistemas bajo límites nominales. Cero anomalías temporales encontradas.</td></tr>');
                            } else {
                                res.data.forEach(function (item) {
                                    let tagsHtml = '';
                                    if (item.acceleration_count > 0) {
                                        tagsHtml += '<span class="badge bg-danger shadow-sm me-1 mt-1"><i class="bi bi-graph-up-arrow"></i> ' + item.acceleration_count + ' picos</span>';
                                    }
                                    if (item.stagnation_count > 0) {
                                        tagsHtml += '<span class="badge bg-secondary shadow-sm me-1 mt-1"><i class="bi bi-hourglass-bottom"></i> ' + item.stagnation_count + ' estancados</span>';
                                    }

                                    tbody.append(
                                        '<tr>' +
                                        '   <td><strong>' + escapeHtml(item.sensor_name) + '</strong><br><code class="small">' + escapeHtml(item.sensor_identifier) + '</code></td>' +
                                        '   <td>' + tagsHtml + '</td>' +
                                        '   <td>' +
                                        '       <button class="btn btn-sm btn-primary zoomSensorBtn" data-sensor-id="' + item.sensor_id + '" data-sensor-name="' + escapeHtml(item.sensor_name) + '"><i class="bi bi-bar-chart-fill"></i> Zoom</button>' +
                                        '   </td>' +
                                        '</tr>'
                                    );
                                });
                            }
                            $('#radarResults').removeClass('d-none');
                            $('#radarSearch').val('');
                        } else {
                            alert(res.message || 'Error en radar.');
                        }
                    },
                    error: function (xhr) {
                        $('#radarLoading').addClass('d-none');
                        alert(xhr.responseJSON?.message || 'Error escaneando anomalías masivas.');
                    }
                });
            });

            $(document).on('click', '.zoomSensorBtn', function () {
                const sId = $(this).data('sensor-id');
                const sName = $(this).data('sensor-name');
                const start = $('#radarStartDate').val();
                const end = $('#radarEndDate').val();
                $('#globalRadarModal').modal('hide');
                setTimeout(() => {
                    openAnalyticsModal(sId, sName, true, start, end);
                }, 400);
            });

            $('#radarSearch').on('keyup', function () {
                const value = $(this).val().toLowerCase();
                $('#radarTableBody tr').filter(function () {
                    if ($(this).find('.bi-check-circle-fill').length > 0) return;
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // =========================================================
            // 📈 ANÁLISIS AVANZADO Y GRÁFICO POR SENSOR
            // =========================================================
            let evolutionChartInstance = null;

            $(document).on('click', '.analyzeSensorBtn', function (e) {
                e.preventDefault();
                const sensorId = $(this).data('sensor-id');
                const sensorName = $(this).data('sensor-name');
                openAnalyticsModal(sensorId, sensorName, true);
            });

            function openAnalyticsModal(sensorId, sensorName, autoCalc = false, inheritStartDate = null, inheritEndDate = null) {
                $('#analyzeSensorId').val(sensorId);
                $('#analyzeSensorName').text(sensorName);

                if (inheritStartDate) {
                    $('#analyzeStartDate').val(inheritStartDate);
                } else if (!$('#analyzeStartDate').val()) {
                    const now = new Date();
                    const startStr = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().substring(0, 10);
                    $('#analyzeStartDate').val(startStr);
                }

                if (inheritEndDate) {
                    $('#analyzeEndDate').val(inheritEndDate);
                } else if (!$('#analyzeEndDate').val()) {
                    const now = new Date();
                    const endStr = new Date(now.getFullYear(), now.getMonth() + 1, 0).toISOString().substring(0, 10);
                    $('#analyzeEndDate').val(endStr);
                }

                $('#analyzeResults').addClass('d-none');
                $('#analyzeLoading').addClass('d-none');
                $('#metaAvailableDates').addClass('d-none');
                $('#metaLoadingStatus').removeClass('d-none');

                $('#analyzeSensorModal').modal('show');

                $.ajax({
                    url: '/api/consumptions/sensor-meta/' + sensorId,
                    type: 'GET',
                    success: function (res) {
                        $('#metaLoadingStatus').addClass('d-none');
                        if (res.success && res.data && res.data.first_date && res.data.last_date) {
                            $('#metaFirstDate').text(new Date(res.data.first_date).toLocaleDateString());
                            $('#metaLastDate').text(new Date(res.data.last_date).toLocaleDateString());
                            $('#metaAvailableDates').removeClass('d-none');
                        }
                    },
                    error: function () {
                        $('#metaLoadingStatus').addClass('d-none');
                    },
                    complete: function () {
                        if (autoCalc) {
                            $('#btnCalculateRange').click();
                        }
                    }
                });
            }

            $('#btnCalculateRange').click(function () {
                const sensorId = $('#analyzeSensorId').val();
                const start = $('#analyzeStartDate').val();
                const end = $('#analyzeEndDate').val();
                const threshold = $('#analyzeThreshold').val() || 50;
                const stagnation = $('#analyzeStagnation').val() || 15;

                if (!start || !end) {
                    alert('Por favor selecciona ambas fechas.');
                    return;
                }

                $('#analyzeResults').addClass('d-none');
                $('#analyzeLoading').removeClass('d-none');

                $.ajax({
                    url: '/api/consumptions/calculate-range',
                    type: 'POST',
                    data: {
                        sensor_id: sensorId,
                        start_date: start,
                        end_date: end,
                        anomaly_threshold: threshold,
                        stagnation_days: stagnation
                    },
                    success: function (res) {
                        $('#analyzeLoading').addClass('d-none');
                        if (res.success && res.data) {
                            const d = res.data;

                            $('#resTotalDelta').text(d.total_consumption + ' ' + d.unit);
                            $('#resCommunityContribution').text('+' + (d.community_contribution || 0).toFixed(2) + ' ' + d.unit);
                            if (d.financial_cost !== null && d.financial_cost !== undefined) {
                                $('#resFinalBilledTotal').text(d.currency + ' $' + Number(d.financial_cost).toLocaleString('es-ES', { minimumFractionDigits: 2 }));
                                $('#resFinalBilledTotal').removeClass('text-dark').addClass('text-success');
                            } else {
                                $('#resFinalBilledTotal').text((d.final_billed_total || d.total_consumption).toFixed(2) + ' ' + d.unit);
                                $('#resFinalBilledTotal').removeClass('text-success').addClass('text-dark');
                            }
                            $('#resDailyAvg').text(d.daily_average + ' ' + d.unit);
                            $('#resDaysBetween').text(parseFloat(d.days_between).toFixed(0));
                            $('#resMeasurementsCount').text(d.measurements_count);

                            renderEvolutionChart(d.chart_data, d.unit);
                            $('#analyzeResults').removeClass('d-none');
                        } else {
                            alert(res.message || 'Error en cálculo.');
                        }
                    },
                    error: function (xhr) {
                        $('#analyzeLoading').addClass('d-none');
                        alert(xhr.responseJSON?.message || 'No hay mediciones suficientes para analizar en este rango.');
                    }
                });
            });

            function renderEvolutionChart(chartData, unit) {
                const canvas = document.getElementById('evolutionChart');
                if (!canvas) return;
                const ctx = canvas.getContext('2d');

                if (evolutionChartInstance) {
                    evolutionChartInstance.destroy();
                }

                if (!chartData || chartData.length === 0) return;

                const labels = chartData.map(c => c.date);
                const dataValues = chartData.map(c => c.value);
                const pointColors = chartData.map(c => c.anomaly ? 'rgba(220, 53, 69, 1)' : 'rgba(13, 110, 253, 1)');
                const pointRadius = chartData.map(c => c.anomaly ? 6 : 3);

                evolutionChartInstance = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Consumo registrado',
                            data: dataValues,
                            borderColor: 'rgba(13, 110, 253, 0.4)',
                            backgroundColor: 'rgba(13, 110, 253, 0.05)',
                            borderWidth: 2,
                            pointBackgroundColor: pointColors,
                            pointBorderColor: pointColors,
                            pointRadius: pointRadius,
                            pointHoverRadius: 8,
                            fill: true,
                            tension: 0.1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: {
                                beginAtZero: false,
                                title: { display: true, text: unit || 'unidades', font: { size: 10 } },
                                ticks: { font: { size: 10 } }
                            },
                            x: {
                                ticks: { font: { size: 9 }, maxRotation: 45, minRotation: 45 }
                            }
                        }
                    }
                });
            }

            // =============================================
            // ENVÍO DE LIQUIDACIÓN / INFORME POR WHATSAPP
            // =============================================
            let currentWaSensorId = null;
            let currentWaOriginalPhone = '';

            $(document).on('click', '.sendWhatsAppBtn', function() {
                const btn = $(this);
                currentWaSensorId = btn.data('sensor-id');
                const sensorName = btn.data('sensor-name') || 'Medidor';
                const sensorIdentifier = btn.data('sensor-identifier') || '';
                const groupName = btn.data('group-name') || '';
                const value = btn.data('value') || '';
                const consumption = btn.data('consumption') || '';
                const unit = btn.data('unit') || '';
                const cost = btn.data('cost') || '';
                const currency = btn.data('currency') || 'ARS';
                const date = btn.data('date') || '';
                const token = btn.data('token') || '';

                let meta = {};
                try {
                    const rawMeta = btn.attr('data-meta');
                    if (rawMeta) meta = JSON.parse(rawMeta);
                } catch(e) {}

                // Buscar campo de teléfono en los metadatos del sensor
                const phoneKeys = ['telefono', 'celular', 'whatsapp', 'tel', 'phone', 'movil', 'contacto'];
                let foundPhone = '';
                for (let k of Object.keys(meta)) {
                    if (phoneKeys.includes(k.toLowerCase()) && meta[k]) {
                        foundPhone = String(meta[k]).trim();
                        break;
                    }
                }

                currentWaOriginalPhone = foundPhone;
                $('#waPhoneNumber').val(foundPhone);
                $('#waSensorTitle').text(`${sensorName} ${sensorIdentifier ? '(' + sensorIdentifier + ')' : ''}`);
                $('#waSensorSubtitle').text(`Grupo: ${groupName} • Fecha: ${date}`);

                if (foundPhone) {
                    $('#waPhoneStatusNotice').html(`<span class="text-success"><i class="bi bi-check-circle me-1"></i> Teléfono recuperado de la ficha del medidor.</span>`);
                } else {
                    $('#waPhoneStatusNotice').html(`<span class="text-muted"><i class="bi bi-info-circle me-1"></i> Este medidor no tenía teléfono registrado aún. Al ingresarlo se guardará automáticamente en su ficha.</span>`);
                }

                // Generar URL pública del visor para que el vecino audite su toma y foto
                let visorUrl = '';
                if (token) {
                    visorUrl = `${window.location.origin}/visor/${token}`;
                } else {
                    visorUrl = `${window.location.origin}/mediciones`;
                }

                // Plantilla de mensaje cordial, clara y profesional
                let msg = `Hola! Te compartimos la liquidación de consumo registrada en tu medidor:\n\n`;
                msg += `📍 *Lote / Medidor:* ${sensorName} ${sensorIdentifier ? '(' + sensorIdentifier + ')' : ''}\n`;
                if (groupName) msg += `🏢 *Grupo / Barrio:* ${groupName}\n`;
                msg += `📅 *Fecha de Toma:* ${date}\n`;
                msg += `🔢 *Lectura Actual:* ${value}\n`;
                if (consumption) msg += `💧 *Consumo del Período:* ${consumption} ${unit}\n`;
                if (cost) msg += `💵 *Importe:* $${Number(cost).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${currency}\n`;
                msg += `\n📸 *Comprobante Digital y Fotografía:* Puedes auditar la foto física del visor y tu historial aquí:\n${visorUrl}\n\n`;
                msg += `Saludos cordiales,\nAdministración.`;

                $('#waMessageText').val(msg);
                $('#whatsappSendModal').modal('show');
            });

            $('#btnConfirmSendWhatsApp').click(function() {
                const phoneInput = $('#waPhoneNumber').val().trim();
                const messageText = $('#waMessageText').val().trim();

                if (!phoneInput) {
                    alert('Por favor ingresa un número de teléfono con código de área (ej: 5491122334455).');
                    $('#waPhoneNumber').focus();
                    return;
                }

                if (!messageText) {
                    alert('El mensaje no puede estar vacío.');
                    return;
                }

                // Limpiar teléfono (solo números)
                let cleanPhone = phoneInput.replace(/[^0-9]/g, '');
                // Si en Argentina ingresan 1122334455 sin 549, prefijar 549 si tiene 10 dígitos
                if (cleanPhone.length === 10 && cleanPhone.startsWith('11')) {
                    cleanPhone = '549' + cleanPhone;
                } else if (cleanPhone.length === 10 && !cleanPhone.startsWith('54')) {
                    cleanPhone = '549' + cleanPhone;
                }

                // Si el teléfono es nuevo o cambió, guardarlo asincrónicamente en la ficha del sensor
                if (cleanPhone !== currentWaOriginalPhone && currentWaSensorId) {
                    const token = localStorage.getItem('token');
                    $.ajax({
                        url: `/api/sensors/extra-fields/sensors/${currentWaSensorId}/phone`,
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + token,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        },
                        data: JSON.stringify({
                            phone: cleanPhone,
                            field_key: 'telefono'
                        }),
                        success: function(resp) {
                            console.log('Teléfono guardado en ficha del sensor:', resp);
                        }
                    });
                }

                // Abrir enlace oficial Click-to-Chat de WhatsApp (Web o App nativa)
                const waUrl = `https://wa.me/${cleanPhone}?text=${encodeURIComponent(messageText)}`;
                window.open(waUrl, '_blank');
                $('#whatsappSendModal').modal('hide');
            });

            // =========================================================================
            // 🔖 GESTOR DE MEMORIAS DE FILTROS + BOTÓN "REPETIR ÚLTIMO FILTRO"
            // =========================================================================
            const FILTER_STORAGE_KEY = 'medflow_measurements_filter_memories_u{{ auth()->id() }}';
            let savedFilterPresets = [];
            let lastSavedFilter = null;
            let lastSavedFilterHash = null;

            function getAuthHeadersJson() {
                const headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
                const token = localStorage.getItem('token');
                if (token) headers['Authorization'] = 'Bearer ' + token;
                return headers;
            }

            function captureCurrentFilters() {
                return {
                    sensor_id: $('#sensorFilter').val() || '',
                    identifier: ($('#identifierFilter').val() || '').trim(),
                    group_id: $('#groupFilter').val() || '',
                    template_id: $('#templateFilter').val() || '',
                    error_type: $('#errorFilter').val() || '',
                    has_photo: $('#photoFilter').val() || '',
                    consumption_type: $('#consumptionFilter').val() || '',
                    date_from: $('#dateFrom').val() || '',
                    date_to: $('#dateTo').val() || '',
                    search: ($('#searchInput').val() || '').trim(),
                    custom_field: $('#customFieldSelect').val() || '',
                    custom_operator: $('#customOperatorSelect').val() || 'or',
                    custom_values: ($('#customValuesInput').val() || '').trim(),
                    is_community: !!filterOnlyCommunity,
                    sort_field: currentSortField || 'measured_at',
                    sort_direction: currentSortDirection || 'desc',
                };
            }

            function hasAnyActiveFilter(f) {
                if (!f || typeof f !== 'object') return false;
                return !!(
                    f.sensor_id ||
                    f.identifier ||
                    f.group_id ||
                    f.template_id ||
                    f.error_type ||
                    f.has_photo ||
                    f.consumption_type ||
                    f.date_from ||
                    f.date_to ||
                    f.search ||
                    f.custom_values ||
                    f.is_community
                );
            }

            function getCurrentSemanticSummaryPlain() {
                return ($('#semanticQueryText').text() || '').replace(/\s+/g, ' ').trim();
            }

            function buildSuggestedPresetName(f) {
                const parts = [];
                if (f.group_id) {
                    const txt = $('#groupFilter option[value="' + f.group_id + '"]').text().trim();
                    if (txt) parts.push(txt);
                }
                if (f.template_id) {
                    const txt = $('#templateFilter option[value="' + f.template_id + '"]').text().trim();
                    if (txt) parts.push(txt);
                }
                if (f.is_community) parts.push('Áreas Comunes');
                if (f.error_type) {
                    const txt = $('#errorFilter option[value="' + f.error_type + '"]').text().trim();
                    if (txt) parts.push(txt);
                }
                if (f.has_photo) {
                    const txt = $('#photoFilter option[value="' + f.has_photo + '"]').text().trim();
                    if (txt) parts.push(txt);
                }
                if (f.consumption_type) {
                    const txt = $('#consumptionFilter option[value="' + f.consumption_type + '"]').text().trim();
                    if (txt) parts.push(txt);
                }
                if (f.custom_values) {
                    const fld = f.custom_field
                        ? ($('#customFieldSelect option[value="' + f.custom_field + '"]').text().trim() || f.custom_field.replace(/^(meta:|data:|col:)/, ''))
                        : 'Campo';
                    parts.push(`${fld}: ${f.custom_values}`);
                }
                if (f.identifier) parts.push(`ID/Medidor: ${f.identifier}`);
                if (f.date_from || f.date_to) {
                    parts.push(`${f.date_from || '...'} a ${f.date_to || '...'}`);
                }
                return parts.length > 0 ? parts.slice(0, 3).join(' · ').substring(0, 110) : 'Mi filtro guardado';
            }

            function syncLocalFilterStorage() {
                try {
                    localStorage.setItem(FILTER_STORAGE_KEY, JSON.stringify({
                        presets: savedFilterPresets,
                        last_filter: lastSavedFilter
                    }));
                } catch (_) {}
            }

            function hydrateLocalFilterStorage() {
                try {
                    const raw = localStorage.getItem(FILTER_STORAGE_KEY);
                    if (!raw) return;
                    const parsed = JSON.parse(raw);
                    if (parsed && Array.isArray(parsed.presets)) savedFilterPresets = parsed.presets;
                    if (parsed && parsed.last_filter && parsed.last_filter.filters) {
                        lastSavedFilter = parsed.last_filter;
                        lastSavedFilterHash = JSON.stringify(lastSavedFilter.filters);
                    }
                } catch (_) {}
            }

            function updateRepeatLastFilterButton() {
                const $btn = $('#btnRepeatLastFilter');
                if (lastSavedFilter && lastSavedFilter.filters && hasAnyActiveFilter(lastSavedFilter.filters)) {
                    $btn.prop('disabled', false);
                    const tip = lastSavedFilter.summary
                        ? `Repetir último filtro: ${lastSavedFilter.summary}`
                        : 'Volver a aplicar el último filtro utilizado';
                    $btn.attr('title', tip);
                } else {
                    $btn.prop('disabled', true);
                    $btn.attr('title', 'Aún no hay un último filtro guardado para repetir');
                }
            }

            function renderFilterMemoriesUI() {
                const count = savedFilterPresets.length;
                $('#filterMemoriesCountBadge').text(count);
                $('#filterMemoriesModalCount').text(count);
                updateRepeatLastFilterButton();

                // 1. Dropdown rápido en cabecera del panel
                const $quickList = $('#filterMemoriesQuickList');
                if (count === 0) {
                    $quickList.html('<div class="text-muted small text-center py-2 px-2">Aún no tenés memorias guardadas.<br><span class="text-primary">Usá "Guardar filtro" para crear una.</span></div>');
                } else {
                    let quickHtml = '';
                    savedFilterPresets.forEach(p => {
                        const pinIcon = p.pinned ? '<i class="bi bi-star-fill text-warning me-1"></i>' : '<i class="bi bi-bookmark text-primary me-1"></i>';
                        const summaryLine = p.summary || p.note || 'Filtro personalizado';
                        quickHtml += `
                            <div class="d-flex align-items-center justify-content-between gap-1 px-2 py-1 rounded hover-bg-light filter-memory-quick-row" style="border-bottom: 1px solid #f1f5f9;">
                                <button type="button" class="btn btn-link btn-sm text-start text-decoration-none p-0 flex-grow-1 text-truncate btn-apply-filter-memory"
                                    data-preset-id="${escapeHtml(p.id)}"
                                    title="${escapeHtml(summaryLine)}">
                                    <div class="fw-semibold text-dark text-truncate" style="font-size: 0.8rem;">${pinIcon}${escapeHtml(p.name)}</div>
                                    <div class="text-muted text-truncate" style="font-size: 0.7rem;">${escapeHtml(summaryLine)}</div>
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 border-0 btn-delete-filter-memory"
                                    data-preset-id="${escapeHtml(p.id)}" title="Eliminar memoria">
                                    <i class="bi bi-trash" style="font-size: 0.75rem;"></i>
                                </button>
                            </div>
                        `;
                    });
                    $quickList.html(quickHtml);
                }

                // 2. Lista completa dentro del Modal Gestor
                const query = ($('#filterMemoriesSearchInput').val() || '').toLowerCase().trim();
                const filtered = savedFilterPresets.filter(p => {
                    if (!query) return true;
                    return (p.name || '').toLowerCase().includes(query)
                        || (p.note || '').toLowerCase().includes(query)
                        || (p.summary || '').toLowerCase().includes(query);
                });

                const $modalList = $('#filterMemoriesModalList');
                if (filtered.length === 0) {
                    $modalList.html(`<div class="text-center text-muted small py-4 border rounded bg-white">${count === 0 ? 'No tenés memorias de filtros guardadas todavía.' : 'Ninguna memoria coincide con tu búsqueda.'}</div>`);
                    return;
                }

                let modalHtml = '';
                filtered.forEach(p => {
                    const starClass = p.pinned ? 'btn-warning text-dark' : 'btn-outline-secondary';
                    const starTitle = p.pinned ? 'Quitar de favoritas' : 'Fijar como favorita';
                    const noteHtml = p.note ? `<div class="small text-secondary"><i class="bi bi-sticky me-1"></i>${escapeHtml(p.note)}</div>` : '';
                    const summaryHtml = p.summary ? `<div class="small text-muted mt-1" style="font-size: 0.76rem; line-height: 1.35;">${escapeHtml(p.summary)}</div>` : '';

                    modalHtml += `
                        <div class="card border shadow-sm">
                            <div class="card-body p-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="flex-grow-1" style="min-width: 220px;">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold text-dark">${p.pinned ? '<i class="bi bi-star-fill text-warning me-1"></i>' : ''}${escapeHtml(p.name)}</span>
                                    </div>
                                    ${noteHtml}
                                    ${summaryHtml}
                                </div>
                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                    <button type="button" class="btn btn-sm btn-primary btn-apply-filter-memory" data-preset-id="${escapeHtml(p.id)}" title="Aplicar esta memoria ahora">
                                        <i class="bi bi-play-fill"></i> Aplicar
                                    </button>
                                    <button type="button" class="btn btn-sm ${starClass} btn-pin-filter-memory" data-preset-id="${escapeHtml(p.id)}" title="${starTitle}">
                                        <i class="bi bi-star${p.pinned ? '-fill' : ''}"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-info btn-overwrite-filter-memory" data-preset-id="${escapeHtml(p.id)}" title="Actualizar esta memoria con el filtro actual del panel">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-rename-filter-memory" data-preset-id="${escapeHtml(p.id)}" title="Renombrar esta memoria">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete-filter-memory" data-preset-id="${escapeHtml(p.id)}" title="Eliminar memoria">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                $modalList.html(modalHtml);
            }

            function loadFilterPresetsFromServer() {
                $.ajax({
                    url: '/api/measurements/filter-presets',
                    type: 'GET',
                    headers: getAuthHeadersJson(),
                    success: function (res) {
                        if (res && res.success) {
                            savedFilterPresets = Array.isArray(res.presets) ? res.presets : [];
                            if (res.last_filter && res.last_filter.filters) {
                                lastSavedFilter = res.last_filter;
                                lastSavedFilterHash = JSON.stringify(lastSavedFilter.filters);
                            }
                            syncLocalFilterStorage();
                            renderFilterMemoriesUI();
                        }
                    }
                });
            }

            function recordLastAppliedFilterIfActive() {
                const snap = captureCurrentFilters();
                if (!hasAnyActiveFilter(snap)) return;

                const hash = JSON.stringify(snap);
                if (hash === lastSavedFilterHash) return;

                const summary = getCurrentSemanticSummaryPlain();
                lastSavedFilterHash = hash;
                lastSavedFilter = {
                    filters: snap,
                    summary: summary,
                    saved_at: new Date().toISOString()
                };
                syncLocalFilterStorage();
                updateRepeatLastFilterButton();

                $.ajax({
                    url: '/api/measurements/filter-presets/last',
                    type: 'POST',
                    headers: getAuthHeadersJson(),
                    data: JSON.stringify({ filters: snap, summary: summary }),
                    success: function (res) {
                        if (res && res.success && res.last_filter) {
                            lastSavedFilter = res.last_filter;
                            syncLocalFilterStorage();
                            updateRepeatLastFilterButton();
                        }
                    }
                });
            }

            function applyFilterSnapshot(f) {
                if (!f || typeof f !== 'object') return;

                $('#sensorFilter').val(f.sensor_id || '');
                $('#identifierFilter').val(f.identifier || '');
                $('#groupFilter').val(f.group_id || '');
                $('#templateFilter').val(f.template_id || '');
                $('#errorFilter').val(f.error_type || '');
                $('#photoFilter').val(f.has_photo || '');
                $('#consumptionFilter').val(f.consumption_type || '');
                $('#dateFrom').val(f.date_from || '');
                $('#dateTo').val(f.date_to || '');
                if ($('#searchInput').length) {
                    $('#searchInput').val(f.search || '');
                }

                // Asegurar que la opción de Campo / Columna exista antes de asignarla (se sincronizará tras la respuesta)
                const desiredCustomField = f.custom_field || '';
                if (desiredCustomField && $('#customFieldSelect option[value="' + desiredCustomField.replace(/"/g, '\\"') + '"]').length === 0) {
                    const fallbackLabel = desiredCustomField.replace(/^(meta:|data:|col:)/, '').replace(/_/g, ' ');
                    $('#customFieldSelect').append(`<option value="${escapeHtml(desiredCustomField)}">${escapeHtml(fallbackLabel)}</option>`);
                }
                $('#customFieldSelect').val(desiredCustomField);
                $('#customOperatorSelect').val(f.custom_operator || 'or');
                $('#customValuesInput').val(f.custom_values || '');

                filterOnlyCommunity = !!f.is_community;
                if (filterOnlyCommunity) {
                    $('#toggleCommunityFilterBtn').removeClass('btn-outline-success').addClass('btn-success').html('<i class="bi bi-tree-fill"></i> Áreas Comunes (Activo)');
                } else {
                    $('#toggleCommunityFilterBtn').removeClass('btn-success').addClass('btn-outline-success').html('<i class="bi bi-tree-fill"></i> Áreas Comunes');
                }

                if (f.sort_field) currentSortField = f.sort_field;
                if (f.sort_direction) currentSortDirection = f.sort_direction;

                updateSemanticQueryTranslation();
                currentPage = 1;
                loadMeasurements();
            }

            function openFilterMemoriesModal(focusSave = false) {
                const snap = captureCurrentFilters();
                const summary = getCurrentSemanticSummaryPlain();
                $('#filterMemoryFeedback').addClass('d-none').empty();

                if (hasAnyActiveFilter(snap)) {
                    $('#filterMemoryCurrentPreview').html(`<strong class="text-primary">Filtro activo:</strong> ${escapeHtml(summary)}`);
                    $('#filterMemoryNameInput').val(buildSuggestedPresetName(snap));
                } else {
                    $('#filterMemoryCurrentPreview').html('<span class="text-muted">Actualmente no hay filtros activos en el panel. Seleccioná algún criterio primero para guardarlo.</span>');
                    $('#filterMemoryNameInput').val('');
                }
                $('#filterMemoryNoteInput').val('');
                $('#filterMemoryPinnedInput').prop('checked', false);

                renderFilterMemoriesUI();
                $('#filterMemoriesModal').modal('show');
                if (focusSave) {
                    setTimeout(() => {
                        $('#filterMemoryNameInput').focus().select();
                    }, 250);
                }
            }

            function saveFilterPresetRequest(payload, onSuccess) {
                $.ajax({
                    url: '/api/measurements/filter-presets',
                    type: 'POST',
                    headers: getAuthHeadersJson(),
                    data: JSON.stringify(payload),
                    success: function (res) {
                        if (res && res.success) {
                            savedFilterPresets = Array.isArray(res.presets) ? res.presets : savedFilterPresets;
                            syncLocalFilterStorage();
                            renderFilterMemoriesUI();
                            if (typeof onSuccess === 'function') onSuccess(res);
                        } else {
                            alert(res?.message || 'No se pudo guardar la memoria de filtro.');
                        }
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || 'Error al guardar la memoria de filtro.';
                        $('#filterMemoryFeedback').removeClass('d-none').html(`<div class="alert alert-danger py-1 px-2 small mb-0">${escapeHtml(msg)}</div>`);
                    }
                });
            }

            $('#btnQuickSaveFilterMemory, #btnSaveCurrentFromMenu').click(function () {
                openFilterMemoriesModal(true);
            });

            $('#btnOpenFilterMemoriesManagerFromMenu').click(function () {
                openFilterMemoriesModal(false);
            });

            $('#btnRepeatLastFilter').click(function () {
                if (!lastSavedFilter || !lastSavedFilter.filters || !hasAnyActiveFilter(lastSavedFilter.filters)) {
                    return;
                }
                applyFilterSnapshot(lastSavedFilter.filters);
            });

            $('#filterMemoriesSearchInput').on('input', function () {
                renderFilterMemoriesUI();
            });

            $('#btnSaveFilterMemorySubmit').click(function () {
                const snap = captureCurrentFilters();
                const name = ($('#filterMemoryNameInput').val() || '').trim();
                const note = ($('#filterMemoryNoteInput').val() || '').trim();
                const pinned = $('#filterMemoryPinnedInput').is(':checked');

                if (!hasAnyActiveFilter(snap)) {
                    $('#filterMemoryFeedback').removeClass('d-none').html('<div class="alert alert-warning py-1 px-2 small mb-0">Aplicá o seleccioná al menos un filtro en el panel antes de guardarlo en memoria.</div>');
                    return;
                }
                if (!name) {
                    $('#filterMemoryFeedback').removeClass('d-none').html('<div class="alert alert-warning py-1 px-2 small mb-0">Ingresá un nombre para identificar esta memoria de filtro.</div>');
                    $('#filterMemoryNameInput').focus();
                    return;
                }

                const $btn = $(this);
                $btn.prop('disabled', true);
                saveFilterPresetRequest({
                    name: name,
                    note: note,
                    pinned: pinned,
                    filters: snap,
                    summary: getCurrentSemanticSummaryPlain()
                }, function () {
                    $btn.prop('disabled', false);
                    $('#filterMemoryNameInput').val('');
                    $('#filterMemoryNoteInput').val('');
                    $('#filterMemoryPinnedInput').prop('checked', false);
                    $('#filterMemoryFeedback').removeClass('d-none').html('<div class="alert alert-success py-1 px-2 small mb-0"><i class="bi bi-check-circle me-1"></i> Memoria guardada correctamente.</div>');
                });
                setTimeout(() => $btn.prop('disabled', false), 1500);
            });

            $(document).on('click', '.btn-apply-filter-memory', function () {
                const id = $(this).data('preset-id');
                const preset = savedFilterPresets.find(p => p.id === id);
                if (!preset || !preset.filters) return;
                applyFilterSnapshot(preset.filters);
                $('#filterMemoriesModal').modal('hide');
            });

            $(document).on('click', '.btn-pin-filter-memory', function () {
                const id = $(this).data('preset-id');
                const preset = savedFilterPresets.find(p => p.id === id);
                if (!preset) return;
                saveFilterPresetRequest({
                    id: preset.id,
                    name: preset.name,
                    note: preset.note || '',
                    pinned: !preset.pinned,
                    filters: preset.filters,
                    summary: preset.summary || ''
                });
            });

            $(document).on('click', '.btn-overwrite-filter-memory', function () {
                const id = $(this).data('preset-id');
                const preset = savedFilterPresets.find(p => p.id === id);
                if (!preset) return;
                const snap = captureCurrentFilters();
                if (!hasAnyActiveFilter(snap)) {
                    alert('Seleccioná al menos un filtro activo en el panel antes de actualizar esta memoria.');
                    return;
                }
                if (!confirm(`¿Reemplazar los criterios de "${preset.name}" por el filtro actualmente seleccionado en el panel?`)) {
                    return;
                }
                saveFilterPresetRequest({
                    id: preset.id,
                    name: preset.name,
                    note: preset.note || '',
                    pinned: !!preset.pinned,
                    filters: snap,
                    summary: getCurrentSemanticSummaryPlain()
                }, function () {
                    $('#filterMemoryFeedback').removeClass('d-none').html(`<div class="alert alert-success py-1 px-2 small mb-0"><i class="bi bi-check-circle me-1"></i> Memoria "${escapeHtml(preset.name)}" actualizada con el filtro actual.</div>`);
                });
            });

            $(document).on('click', '.btn-rename-filter-memory', function () {
                const id = $(this).data('preset-id');
                const preset = savedFilterPresets.find(p => p.id === id);
                if (!preset) return;
                const newName = prompt('Nuevo nombre para esta memoria de filtro:', preset.name);
                if (!newName || !newName.trim() || newName.trim() === preset.name) return;
                saveFilterPresetRequest({
                    id: preset.id,
                    name: newName.trim().substring(0, 120),
                    note: preset.note || '',
                    pinned: !!preset.pinned,
                    filters: preset.filters,
                    summary: preset.summary || ''
                });
            });

            $(document).on('click', '.btn-delete-filter-memory', function (e) {
                e.stopPropagation();
                const id = $(this).data('preset-id');
                const preset = savedFilterPresets.find(p => p.id === id);
                if (!preset) return;
                if (!confirm(`¿Eliminar la memoria de filtro "${preset.name}"?`)) return;

                $.ajax({
                    url: `/api/measurements/filter-presets/${encodeURIComponent(id)}`,
                    type: 'DELETE',
                    headers: getAuthHeadersJson(),
                    success: function (res) {
                        if (res && res.success) {
                            savedFilterPresets = Array.isArray(res.presets) ? res.presets : savedFilterPresets.filter(p => p.id !== id);
                            syncLocalFilterStorage();
                            renderFilterMemoriesUI();
                        }
                    },
                    error: function () {
                        alert('Error al eliminar la memoria de filtro.');
                    }
                });
            });

            // Hidratar inmediatamente desde localStorage y sincronizar con el servidor
            hydrateLocalFilterStorage();
            renderFilterMemoriesUI();
            loadFilterPresetsFromServer();

            // Leer parámetros de la URL para filtros o apertura automática de auditoría
            const urlParams = new URLSearchParams(window.location.search);
            const urlGroupId = urlParams.get('group_id');
            const urlErrorType = urlParams.get('error_type');
            const openAudit = urlParams.get('open_audit');

            if (urlGroupId) {
                $('#groupFilter').val(urlGroupId);
            }

            if (urlErrorType) {
                $('#errorFilter').val(urlErrorType);
                currentErrorType = urlErrorType;
                loadMeasurements();
                // Abrir el modal de auditoría para este tipo específico
                setTimeout(() => {
                    showErrorDetailsModal(urlErrorType);
                }, 500);
            } else if (openAudit === '1') {
                loadMeasurements();
                setTimeout(() => {
                    $('#auditDetailsModal').modal('show');
                }, 500);
            } else {
                // Cargar mediciones al inicio de forma habitual
                loadMeasurements();
            }
        });
    </script>
@endpush