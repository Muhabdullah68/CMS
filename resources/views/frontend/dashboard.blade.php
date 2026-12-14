@extends('frontend.layouts.app')

@section('title', 'Dashboard UI')

@push('styles')
    <link rel="preload" as="image" href="{{ asset('assests/Background.jpg') }}" fetchpriority="high">
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" integrity="sha384-HtMZLkYo+pR5/u7zCzXxMJP6QoNnQJt1qkHM0EaOPvGDIzaVZbmYr/TlvUZ/sKAg" crossorigin="anonymous" fetchpriority="high" />
    <style>
        .header-bg,
        div.header-bg,
        .relative.bg-cover.bg-center.header-bg {
            min-height: 350px !important;
            height: auto !important;
            max-height: none !important;
        }

        /* ApexCharts Tooltip Text Color White */
        .apexcharts-tooltip,
        .apexcharts-tooltip *,
        .apexcharts-tooltip-title,
        .apexcharts-tooltip-text,
        .apexcharts-tooltip-text-y-value,
        .apexcharts-tooltip-text-y-label,
        .apexcharts-tooltip-text-value {
            color: #ffffff !important;
            fill: #ffffff !important;
        }
        .apexcharts-tooltip.apexcharts-theme-dark,
        .apexcharts-tooltip.apexcharts-theme-light,
        .apexcharts-tooltip {
            background: #0f172a !important;
            border: 1px solid #334155 !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5) !important;
        }

        /* Browser compatibility handled in app layout */
        html,
        body {
            position: relative;
        }

        /* Matte finish for right stats boxes */
        .w-96.grid>div {
            position: relative;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15), 0 2px 8px rgba(0, 0, 0, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            filter: saturate(0.9) brightness(0.95);
            transition: all 0.3s ease;
        }

        .w-96.grid>div::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.08);
            border-radius: inherit;
            pointer-events: none;
            z-index: 1;
        }

        .w-96.grid>div::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.03) 0%, rgba(0, 0, 0, 0.02) 100%);
            border-radius: inherit;
            pointer-events: none;
            z-index: 1;
        }

        .w-96.grid>div>* {
            position: relative;
            z-index: 2;
        }

        .w-96.grid>div:hover {
            opacity: 0.95;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2), 0 4px 12px rgba(0, 0, 0, 0.15), inset 0 1px 0 rgba(255, 255, 255, 0.15) !important;
            transform: translateY(-2px);
            filter: saturate(0.95) brightness(0.98);
        }

        /* Reduce gradient intensity for matte look */
        .w-96.grid>div[style*="linear-gradient"] {
            background-blend-mode: overlay !important;
        }

        /* Matte finish for Complaints by Status chart */
        .complaints-by-status-chart {
            position: relative;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12), 0 2px 8px rgba(0, 0, 0, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            filter: saturate(0.9) brightness(0.97);
            transition: all 0.3s ease;
        }

        .complaints-by-status-chart::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.06);
            border-radius: inherit;
            pointer-events: none;
            z-index: 1;
        }

        .complaints-by-status-chart::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.03) 0%, rgba(0, 0, 0, 0.02) 100%);
            border-radius: inherit;
            pointer-events: none;
            z-index: 1;
        }

        .complaints-by-status-chart>* {
            position: relative;
            z-index: 2;
        }

        .complaints-by-status-chart:hover {
            opacity: 0.96;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15), 0 4px 12px rgba(0, 0, 0, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.12) !important;
            transform: translateY(-1px);
            filter: saturate(0.93) brightness(0.99);
        }

        /* Matte finish for Monthly Complaints chart */
        .monthly-complaints-chart {
            position: relative;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12), 0 2px 8px rgba(0, 0, 0, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            filter: saturate(0.9) brightness(0.97);
            transition: all 0.3s ease;
        }

        .monthly-complaints-chart::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.06);
            border-radius: inherit;
            pointer-events: none;
            z-index: 1;
        }

        .monthly-complaints-chart::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.03) 0%, rgba(0, 0, 0, 0.02) 100%);
            border-radius: inherit;
            pointer-events: none;
            z-index: 1;
        }

        .monthly-complaints-chart>* {
            position: relative;
            z-index: 2;
        }

        .monthly-complaints-chart:hover {
            opacity: 0.96;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15), 0 4px 12px rgba(0, 0, 0, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.12) !important;
            transform: translateY(-1px);
            filter: saturate(0.93) brightness(0.99);
        }

        .stock {
            margin-left: 5%;
            margin-right: 5%;
        }

        /* Hide stock rows beyond 10 on screen, but show all in print */
        .no-print-row {
            display: none;
        }

        /* Responsive Dashboard Styles */
        @media (max-width: 1280px) {
            .dashboard-main-container {
                flex-direction: column-reverse !important;
            }
            .stats-boxes-section {
                width: 100% !important;
            }
            .graphs-section {
                width: 100% !important;
            }
        }

        /* Admin-style Modal Blur */
        body.modal-open-blur {
            overflow: hidden !important;
        }

        body.modal-open-blur::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 1040;
            pointer-events: none;
        }

        /* Ensure modal is above blur layer */
        #complaintModal {
            z-index: 1060 !important;
        }

        #complaintModal .relative {
            z-index: 1061 !important;
        }

        @media (max-width: 1024px) {
            .header-bg {
                height: auto !important;
                min-height: 400px !important;
                padding-top: 120px !important; /* Space for navbar */
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                position: relative !important;
                margin-top: 0 !important; /* Stick to top */
                background-attachment: scroll !important;
            }
            .navbar {
                background: transparent !important;
                box-shadow: none !important;
                position: absolute !important;
                top: 0 !important;
                width: 100% !important;
            }
            .filters-container {
                position: relative !important;
                top: 0 !important;
                left: 0 !important;
                margin: 20px auto !important;
                width: 95% !important;
                max-width: 100% !important;
                white-space: normal !important;
                flex-wrap: wrap !important;
                justify-content: center !important;
                padding: 0.75rem !important;
                height: auto !important;
                gap: 0.5rem !important;
                background: rgba(255, 255, 255, 0.15) !important;
                backdrop-filter: blur(10px) !important;
                border: 1px solid rgba(255, 255, 255, 0.2) !important;
                box-shadow: 0 4px 15px rgba(0,0,0,0.2) !important;
            }
            .filter-item {
                flex: 1 1 120px !important; /* Allow more aggressive shrinking */
                min-width: 0 !important; /* Let it shrink if needed */
            }
            .filter-select {
                width: 100% !important;
                max-width: 100% !important;
                font-size: 0.8rem !important;
            }
            .custom-date-container input {
                width: 110px !important; /* Smaller inputs */
                font-size: 0.75rem !important;
            }
            .filter-item label {
                font-size: 0.85rem !important;
            }
            .filter-select {
                width: 100% !important;
                max-width: 100% !important;
                font-size: 0.8rem !important;
                padding: 0.4rem !important;
            }
            .dashboard-content-wrapper {
                margin-top: 1rem !important;
                width: 98%;
                max-width: 100%;
            }
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                padding: 0.5rem !important; /* Reduced padding */
                width: 100%;
                gap: 0.5rem !important; /* Smaller gap */
            }
            .stats-boxes-section {
                padding: 1rem !important; /* Significantly reduced from 2rem 3rem */
            }
            .stat-card {
                padding: 0.75rem 0.5rem !important;
                min-height: 90px !important;
            }
            .stat-card span.text-3xl {
                font-size: 1.1rem !important;
            }
            .stat-card span.text-sm {
                font-size: 0.65rem !important;
            }
            .graphs-grid {
                grid-template-columns: 1fr !important;
            }
            /* Chart height adjustments */
            .h-60, .h-64 { height: 140px !important; }
            .h-96 { height: 180px !important; }
            .h-80 { height: 160px !important; }
            
            .graphs-section { padding: 0.5rem !important; }
            .graphs-section h2 { font-size: 0.9rem !important; margin-bottom: 0.25rem !important; }
            .mt-6 { margin-top: 1rem !important; }
            .gap-12 { gap: 1.5rem !important; }
        }

        @media (max-width: 768px) {
            .header-bg {
                padding-top: 150px !important;
            }
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
            .graphs-grid {
                grid-template-columns: 1fr !important;
            }
            .custom-date-container {
                flex-wrap: wrap !important;
            }
            .dashboard-content-wrapper {
                width: 100% !important;
                padding: 0 10px !important;
            }
            .filter-item {
                flex: 1 1 100% !important; /* Stack fully on small mobile */
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr !important;
            }
            .filters-container {
                gap: 1rem !important;
            }
        }

        @media print {
            .no-print-row {
                display: table-row !important;
            }
        }
    </style>
@endpush

@section('content')

    <!-- Header Background -->
    <div class="relative bg-cover bg-center header-bg"
        style="background-image: url('{{ asset('assests/Background.jpg') }}');">
        
        <div class="absolute inset-0 bg-blue-900 bg-opacity-40"></div>
        <!-- Filters -->
        <div class="absolute top-40 p-2 flex flex-nowrap items-end gap-1 filters-container"
            style="left:3%; width: auto; max-width: 95%; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(3px); border-radius: 4px; overflow: visible; z-index: 100;">
            <div style="flex: 0 1 170px; min-width: 120px;" class="filter-item">
                <label class="block text-white mb-1"
                    style="font-size: 0.95rem; font-weight: 700;">CMES</label>
                @php
                    $darkColors = ['#60a5fa', '#4ade80', '#fb923d', '#1e3a8a', '#1b9a87ff', '#f87171', '#818cf8', '#c084fc', '#94a3b8', '#fbbf24'];
                    $cmesColor = '';
                    $cmeColorMap = [];
                    if(isset($cmesList)) {
                        foreach($cmesList as $index => $cme) {
                            $cmeColorMap[$cme->id] = $darkColors[$index % count($darkColors)];
                        }
                    }
                    $selectedCmesIds = is_array(request('cmes_id')) ? request('cmes_id') : (request('cmes_id') ? [request('cmes_id')] : (isset($cmesId) ? (is_array($cmesId) ? $cmesId : [$cmesId]) : []));
                @endphp
                <div class="dropdown filter-dropdown-wrapper" style="width: 100%;">
                    <button class="btn btn-sm text-start filter-select" type="button" id="cmesDropdownBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="font-size: 0.85rem; height: 38px; line-height: 1.5; padding: 0.375rem 2.25rem 0.375rem 0.75rem; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; background-color: #ffffff; border: 1px solid #ced4da; width: 100%; border-radius: 4px; font-weight: bold; background-image: url('data:image/svg+xml,%3csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 16 16%27%3e%3cpath fill=%27none%27 stroke=%27%23343a40%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27 stroke-width=%272%27 d=%27M2 5l6 6 6-6%27/%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 0.75rem center; background-size: 16px 12px;">
                        Select CMES
                    </button>
                    <ul class="dropdown-menu p-2" aria-labelledby="cmesDropdownBtn" style="max-height: 250px; overflow-y: auto; font-size: 0.8rem; min-width: 200px; background-color: #ffffff; border: 1px solid #ced4da;">
                        @if(isset($cmesList) && $cmesList->count() > 0)
                            @foreach($cmesList as $index => $cme)
                                @php $color = $darkColors[$index % count($darkColors)]; @endphp
                                <li class="p-1">
                                    <div class="form-check">
                                        <input class="form-check-input cmes-checkbox" type="checkbox" value="{{ $cme->id }}" id="fe_cmes_cb_{{ $cme->id }}" name="cmes_id[]" data-color="{{ $color }}" {{ in_array($cme->id, $selectedCmesIds) ? 'checked' : '' }} onchange="handleFeCmesCheckboxChange(); updateFeDropdownButtonText('cmesDropdownBtn', 'cmes_id[]', 'Select CMES');">
                                        <label class="form-check-label w-100 cursor-pointer" for="fe_cmes_cb_{{ $cme->id }}" style="color: {{ $color }}; font-weight: 600;">{{ $cme->name }}</label>
                                    </div>
                                </li>
                            @endforeach
                        @endif
                    </ul>
                </div>
            </div>
            <div style="flex: 0 1 150px; min-width: 120px;" class="filter-item">
                <label class="block text-white mb-1"
                    style="font-size: 0.95rem; font-weight: 700;">GE</label>
                @php
                    $selectedCityIds = is_array(request('city_id')) ? request('city_id') : (request('city_id') ? [request('city_id')] : (isset($cityId) ? (is_array($cityId) ? $cityId : [$cityId]) : []));
                @endphp
                <div class="dropdown filter-dropdown-wrapper" style="width: 100%;">
                    <button class="btn btn-sm text-start filter-select" type="button" id="cityDropdownBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="font-size: 0.85rem; height: 38px; line-height: 1.5; padding: 0.375rem 2.25rem 0.375rem 0.75rem; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; background-color: #ffffff; border: 1px solid #ced4da; width: 100%; border-radius: 4px; font-weight: bold; background-image: url('data:image/svg+xml,%3csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 16 16%27%3e%3cpath fill=%27none%27 stroke=%27%23343a40%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27 stroke-width=%272%27 d=%27M2 5l6 6 6-6%27/%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 0.75rem center; background-size: 16px 12px;">
                        Select GE
                    </button>
                    <ul class="dropdown-menu p-2" id="cityDropdownList" aria-labelledby="cityDropdownBtn" style="max-height: 250px; overflow-y: auto; font-size: 0.8rem; min-width: 200px; background-color: #ffffff; border: 1px solid #ced4da;">
                        @foreach($geGroups as $ge)
                            @php
                                $cmeColor = $cmeColorMap[$ge->cme_id] ?? '#1f2937';
                            @endphp
                            <li class="p-1 city-item" data-cme-id="{{ $ge->cme_id }}">
                                <div class="form-check">
                                    <input class="form-check-input city-checkbox" type="checkbox" value="{{ $ge->id }}" id="fe_city_cb_{{ $ge->id }}" name="city_id[]" data-cme-id="{{ $ge->cme_id }}" {{ in_array($ge->id, $selectedCityIds) ? 'checked' : '' }} onchange="handleFeCityCheckboxChange(); updateFeDropdownButtonText('cityDropdownBtn', 'city_id[]', 'Select GE');">
                                    <label class="form-check-label w-100 cursor-pointer" for="fe_city_cb_{{ $ge->id }}" style="color: {{ $cmeColor }}; font-weight: 600;">{{ $ge->name }}</label>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div style="flex: 0 1 150px; min-width: 120px;" class="filter-item">
                <label class="block text-white mb-1" style="font-size: 0.95rem; font-weight: 700;">GE
                    Nodes</label>
                @php
                    $selectedSectorIds = is_array(request('sector_id')) ? request('sector_id') : (request('sector_id') ? [request('sector_id')] : (isset($sectorId) ? (is_array($sectorId) ? $sectorId : [$sectorId]) : []));
                @endphp
                <div class="dropdown filter-dropdown-wrapper" style="width: 100%;">
                    <button class="btn btn-sm text-start filter-select" type="button" id="sectorDropdownBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="font-size: 0.85rem; height: 38px; line-height: 1.5; padding: 0.375rem 2.25rem 0.375rem 0.75rem; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; background-color: #ffffff; border: 1px solid #ced4da; width: 100%; border-radius: 4px; font-weight: bold; background-image: url('data:image/svg+xml,%3csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 16 16%27%3e%3cpath fill=%27none%27 stroke=%27%23343a40%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27 stroke-width=%272%27 d=%27M2 5l6 6 6-6%27/%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 0.75rem center; background-size: 16px 12px;">
                        Select GE Nodes
                    </button>
                    <ul class="dropdown-menu p-2" id="sectorDropdownList" aria-labelledby="sectorDropdownBtn" style="max-height: 250px; overflow-y: auto; font-size: 0.8rem; min-width: 200px; background-color: #ffffff; border: 1px solid #ced4da;">
                        @foreach($geNodes as $node)
                            @php
                                $cmeColor = $cmeColorMap[$node->cme_id] ?? '#1f2937';
                            @endphp
                            <li class="p-1 sector-item" data-city-id="{{ $node->city_id }}" data-cme-id="{{ $node->cme_id }}">
                                <div class="form-check">
                                    <input class="form-check-input sector-checkbox" type="checkbox" value="{{ $node->id }}" id="fe_sector_cb_{{ $node->id }}" name="sector_id[]" data-city-id="{{ $node->city_id }}" data-cme-id="{{ $node->cme_id }}" {{ in_array($node->id, $selectedSectorIds) ? 'checked' : '' }} onchange="updateFeDropdownButtonText('sectorDropdownBtn', 'sector_id[]', 'Select GE Nodes');">
                                    <label class="form-check-label w-100 cursor-pointer" for="fe_sector_cb_{{ $node->id }}" style="color: {{ $cmeColor }}; font-weight: 600;">{{ $node->name }}</label>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div style="flex: 0 1 150px; min-width: 120px;" class="filter-item">
                <label class="block text-white mb-1"
                    style="font-size: 0.95rem; font-weight: 700;">Category</label>
                @php
                    $selectedCategories = is_array(request('category')) ? request('category') : (request('category') && request('category') !== 'all' ? [request('category')] : (isset($category) && $category && $category !== 'all' ? (is_array($category) ? $category : [$category]) : []));
                @endphp
                <div class="dropdown filter-dropdown-wrapper" style="width: 100%;">
                    <button class="btn btn-sm text-start filter-select" type="button" id="categoryDropdownBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="font-size: 0.85rem; height: 38px; line-height: 1.5; padding: 0.375rem 2.25rem 0.375rem 0.75rem; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; background-color: #ffffff; border: 1px solid #ced4da; width: 100%; border-radius: 4px; font-weight: bold; background-image: url('data:image/svg+xml,%3csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 16 16%27%3e%3cpath fill=%27none%27 stroke=%27%23343a40%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27 stroke-width=%272%27 d=%27M2 5l6 6 6-6%27/%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 0.75rem center; background-size: 16px 12px;">
                        Select Category
                    </button>
                    <ul class="dropdown-menu p-2" aria-labelledby="categoryDropdownBtn" style="max-height: 250px; overflow-y: auto; font-size: 0.8rem; min-width: 200px; background-color: #ffffff; border: 1px solid #ced4da;">
                        @foreach($categories as $cat)
                            <li class="p-1">
                                <div class="form-check">
                                    <input class="form-check-input category-checkbox" type="checkbox" value="{{ $cat->name }}" data-category-id="{{ $cat->id }}" id="fe_cat_cb_{{ Str::slug($cat->name) }}" name="category[]" {{ in_array($cat->name, $selectedCategories) ? 'checked' : '' }} onchange="handleFeCategoryCheckboxChange(); updateFeDropdownButtonText('categoryDropdownBtn', 'category[]', 'Select Category');">
                                    <label class="form-check-label w-100 cursor-pointer text-dark" for="fe_cat_cb_{{ Str::slug($cat->name) }}">{{ $cat->name }}</label>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div style="flex: 0 1 160px; min-width: 130px;" class="filter-item">
                <label class="block text-white mb-1"
                    style="font-size: 0.95rem; font-weight: 700;">Sub Category</label>
                @php
                    $selectedSubCatIds = is_array(request('sub_category_id')) ? request('sub_category_id') : (request('sub_category_id') ? [request('sub_category_id')] : (isset($subCategoryId) && $subCategoryId ? (is_array($subCategoryId) ? $subCategoryId : [$subCategoryId]) : []));
                @endphp
                <div class="dropdown filter-dropdown-wrapper" style="width: 100%;">
                    <button class="btn btn-sm text-start filter-select" type="button" id="subCategoryDropdownBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="font-size: 0.85rem; height: 38px; line-height: 1.5; padding: 0.375rem 2.25rem 0.375rem 0.75rem; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; background-color: #ffffff; border: 1px solid #ced4da; width: 100%; border-radius: 4px; font-weight: bold; background-image: url('data:image/svg+xml,%3csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 16 16%27%3e%3cpath fill=%27none%27 stroke=%27%23343a40%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27 stroke-width=%272%27 d=%27M2 5l6 6 6-6%27/%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 0.75rem center; background-size: 16px 12px;">
                        Select Sub Category
                    </button>
                    <ul class="dropdown-menu p-2" id="subCategoryDropdownList" aria-labelledby="subCategoryDropdownBtn" style="max-height: 250px; overflow-y: auto; font-size: 0.8rem; min-width: 200px; background-color: #ffffff; border: 1px solid #ced4da;">
                        @if(isset($subCategories) && $subCategories->count() > 0)
                            @foreach($subCategories as $subCat)
                                <li class="p-1 subcategory-item" data-category-id="{{ $subCat->category_id }}" data-category-name="{{ $subCat->category->name ?? '' }}">
                                    <div class="form-check">
                                        <input class="form-check-input subcategory-checkbox" type="checkbox" value="{{ $subCat->id }}" id="fe_subcat_cb_{{ $subCat->id }}" name="sub_category_id[]" data-category-id="{{ $subCat->category_id }}" {{ in_array($subCat->id, $selectedSubCatIds) ? 'checked' : '' }} onchange="updateFeDropdownButtonText('subCategoryDropdownBtn', 'sub_category_id[]', 'Select Sub Category');">
                                        <label class="form-check-label w-100 cursor-pointer text-dark" for="fe_subcat_cb_{{ $subCat->id }}">{{ $subCat->name }}</label>
                                    </div>
                                </li>
                            @endforeach
                        @endif
                        <li class="p-2 text-center text-muted no-subcat-msg" style="display: none; font-size: 0.8rem; font-style: italic;">
                            No Sub Category Available
                        </li>
                    </ul>
                </div>
            </div>
            <div style="flex: 0 1 150px; min-width: 120px;" class="filter-item">
                <label for="filterDateRange" class="block text-white mb-1" style="font-size: 0.95rem; font-weight: 700;">Date
                    Range</label>
                <select id="filterDateRange" name="date_range" class="p-1.5 border filter-select"
                    style="font-size: 0.85rem; width: 100%; border-radius: 4px; font-weight: bold; height: 38px;"
                    aria-label="Select Date Range" title="Select Date Range">
                    <option value="all_time" {{ (!$dateRange || $dateRange == 'all_time') ? 'selected' : '' }}>All Time</option>
                    <option value="yesterday" {{ $dateRange == 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                    <option value="today" {{ $dateRange == 'today' ? 'selected' : '' }}>Today</option>
                    <option value="this_week" {{ $dateRange == 'this_week' ? 'selected' : '' }}>This Week</option>
                    <option value="last_week" {{ $dateRange == 'last_week' ? 'selected' : '' }}>Last Week</option>
                    <option value="this_month" {{ $dateRange == 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ $dateRange == 'last_month' ? 'selected' : '' }}>Last Month</option>
                    <option value="last_6_months" {{ $dateRange == 'last_6_months' ? 'selected' : '' }}>Last 6 Months</option>
                    <option value="custom" {{ $dateRange == 'custom' ? 'selected' : '' }}>Custom Range</option>
                </select>
            </div>
            
            <div style="flex: 0 1 180px; min-width: 140px;" class="filter-item">
                <label for="trackComplaintId" class="block text-white mb-1" style="font-size: 0.95rem; font-weight: 700;">Complaint Status</label>
                <div class="flex items-center">
                    <input type="text" id="trackComplaintInput" 
                        class="p-1.5 border border-r-0 rounded-l focus:outline-none" 
                        style="font-size: 0.85rem; width: 100%; font-weight: bold; height: 38px;" 
                        placeholder="Enter CMP No.">
                    <button id="btnTrackComplaint" 
                        class="bg-blue-600 hover:bg-blue-700 text-white px-3 flex items-center justify-center border border-l-0 rounded-r" 
                        style="height: 38px;" title="Track Complaint">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                             <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Custom Date Range Inputs (Hidden by default) -->
            <div id="customDateRangeContainer" style="display: none;" class="flex items-end gap-1 filter-item custom-date-container">
                <div style="flex: 0 1 150px; min-width: 120px;">
                    <label for="startDate" class="block text-white mb-1" style="font-size: 0.95rem; font-weight: 700;">Start</label>
                    <input type="date" id="startDate" name="start_date" class="p-1.5 border" 
                        style="font-size: 0.85rem; width: 100%; border-radius: 4px; font-weight: bold; height: 38px;" 
                        value="{{ request('start_date') }}">
                </div>
                <div style="flex: 0 1 130px; min-width: 90px;">
                    <label for="endDate" class="block text-white mb-1" style="font-size: 0.95rem; font-weight: 700;">End</label>
                    <input type="date" id="endDate" name="end_date" class="p-1.5 border" 
                        style="font-size: 0.85rem; width: 100%; border-radius: 4px; font-weight: bold; height: 38px;" 
                        value="{{ request('end_date') }}">
                </div>
                <div style="flex: 0 0 50px;">
                    <label class="block text-white mb-1" style="font-size: 0.95rem; font-weight: 700; visibility: hidden;">&nbsp;</label>
                    <button id="applyCustomDate" 
                        class="px-2 border bg-blue-600 hover:bg-blue-700 text-white font-bold whitespace-nowrap flex items-center justify-center"
                        style="font-size: 0.9rem; width: 100%; border-radius: 4px; height: 38px;">GO</button>
                </div>
            </div>
            <div class="filter-item" style="flex: 0 0 70px; min-width: 0;">
                <label class="block text-white mb-1"
                    style="font-size: 0.90rem; font-weight: 700; visibility: hidden;">&nbsp;</label>
                <button id="applyFiltersBtn" onclick="applyFilters()"
                    class="px-2 border bg-blue-600 hover:bg-blue-700 text-white font-bold whitespace-nowrap flex items-center justify-center"
                    style="font-size: 0.9rem; width: 100%; border-radius: 4px; height: 38px;">Apply</button>
            </div>
            <div class="filter-item" style="flex: 0 0 70px; min-width: 0;">
                <label class="block text-white mb-1"
                    style="font-size: 0.90rem; font-weight: 700; visibility: hidden;">&nbsp;</label>
                <button id="resetFilters"
                    class="px-2 border bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold whitespace-nowrap flex items-center justify-center"
                    style="font-size: 0.9rem; width: 100%; border-radius: 4px; height: 38px;">Reset</button>
            </div>
        </div>
    </div>

    <!-- Main Content Container -->
    <div class="mx-auto mb-8 dashboard-content-wrapper" style="max-width:95%; margin-top: -5.5rem; position: relative; z-index: 10;">
        
        <!-- Password Renewal Alert -->
        @if(session('password_renewal_warning'))
            <div class="mb-6 bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded shadow-sm animate-pulse">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-yellow-500" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-yellow-700 font-bold">
                            {{ session('password_renewal_warning') }}
                            <a href="{{ route('frontend.profile') }}" class="underline hover:text-yellow-900 ml-1">Update Now</a>
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <div class="flex gap-6 dashboard-main-container">
            <!-- Left Graphs Section -->
            <div id="graphsSection" class="flex-1 min-w-0 space-y-6 graphs-section"
                style="background: white; padding: 1rem 1.5rem; border-radius: 12px;">
                <!-- Monthly Complaints and TVRR Complaints Row -->
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 graphs-grid overflow-hidden">
                    <!-- Monthly Complaints -->
                    <div class="bg-white rounded-xl shadow monthly-complaints-chart overflow-hidden"
                        style="position: relative; padding: 0.5rem; min-width: 0;">
                        <h2 class="text-xl font-semibold mb-2">Monthly Complaints</h2>
                        <div class="h-60 w-full">
                            <canvas id="monthlyComplaintsChart"></canvas>
                        </div>
                    </div>
                    <!-- Complaints by Status -->
                    <div class="bg-white rounded-xl shadow complaints-by-status-chart overflow-hidden"
                        style="position: relative; padding: 0.5rem; min-width: 0;">
                        <h2 class="text-xl font-semibold mb-2">Complaints by Status</h2>
                        <div class="h-64 w-full">
                            <canvas id="complaintsByStatusChart"></canvas>
                        </div>
                    </div>
                </div>
                <!-- Complaint Resolution Trend -->
                <div class="bg-white p-6 rounded-xl shadow">
                    <h2 class="text-xl font-semibold mb-2">Complaint Resolution Trend</h2>
                    <div class="h-96">
                        <canvas id="resolutionTrendChart"></canvas>
                    </div>
                </div>
            </div>
            <!-- Complaints Table Panel (hidden until a stat card is clicked) -->
            <div id="complaintsTableSection"
                class="flex-1 hidden flex-col space-y-4 bg-white rounded-xl shadow p-4"
                style="min-height: 400px;">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 id="complaintsTableTitle" class="text-xl font-semibold mb-1">Complaints</h2>
                        <p id="complaintsTableSubtitle" class="text-sm text-gray-500">Showing recent complaints</p>
                    </div>
                    <button id="closeComplaintsTable"
                        class="px-3 py-1.5 text-sm font-semibold text-gray-700 border border-gray-200 rounded hover:bg-gray-100">
                        Close & Show Graphs
                    </button>
                </div>
                <div class="overflow-x-auto border border-gray-100 rounded-lg">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">CMP-ID</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Registration</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Addressed</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">House</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Address</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Category</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700 text-center">Status</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700 text-center">View</th>
                            </tr>
                        </thead>
                        <tbody id="complaintsTableBody" class="divide-y divide-gray-100 bg-white">
                            <tr>
                                <td colspan="10" class="px-3 py-6 text-center text-gray-500">Select a status card to
                                    load complaints.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex items-center justify-between text-sm text-gray-600">
                    <div id="complaintsPaginationInfo" class="py-2">Showing 0–0 of 0</div>
                    <div id="complaintsPagination" class="flex items-center gap-1">
                        <button data-page="prev"
                            class="px-3 py-1 border rounded text-gray-700 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed">Prev</button>
                        <span id="complaintsPageDots" class="px-2">1</span>
                        <button data-page="next"
                            class="px-3 py-1 border rounded text-gray-700 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed">Next</button>
                    </div>
                </div>
            </div>
            <!-- Right Stats Boxes Section -->
            <div class="flex-none w-full lg:w-72 grid grid-cols-2 gap-3 stats-boxes-section stats-grid"
                style="background: white; padding: 2rem 1.5rem; border-radius: 12px; align-self: start;">
                @php
                    $resolutionRate = (float) ($stats['resolution_rate'] ?? 0);
                    $rateColor = $resolutionRate >= 85 ? '#00DC00' : '#B80000';
                    $balancedCount = (int) ($stats['balanced_count'] ?? max((int) ($stats['total_complaints'] ?? 0) - (int) ($stats['addressed'] ?? 0), 0));
                    // §13 (D) frontend-only integrity check: the client's 6-status sum
                    // excludes Unaddressed (status 0), but Total - Addressed contains it,
                    // so the badge could never read "Balanced". Include Unaddressed here
                    // only (the Balance card itself stays Total - Addressed).
                    $balancedSum = (int) ($stats['balanced_sum'] ?? 0) + (int) ($stats['unaddressed'] ?? 0);
                    $isBalanced = $balancedSum === $balancedCount;
                @endphp
                <!-- 1. Total Complaints -->
                <div class="stat-card text-white rounded-xl text-center font-bold flex flex-col items-center justify-start cursor-pointer"
                    data-status-key="all" data-title="Total Complaints" role="button"
                    style="background: #0000FF; min-height: 120px; padding: 1rem 0.75rem;">
                    <span id="stat-total-complaints" class="text-3xl mb-1 font-bold"
                        style="line-height: 1.2; font-weight: 700;">{{ $stats['total_complaints'] ?? 0 }}</span>
                    <span class="text-sm font-bold" style="line-height: 1.2; font-weight: 700;">Total Complaints</span>
                </div>
                <!-- 2. Addressed (right of Total) -->
                <div class="stat-card text-white rounded-xl text-center font-bold flex flex-col items-center justify-start cursor-pointer"
                    data-status-key="resolved" data-title="Addressed Complaints" role="button"
                    style="background: #00DC00; min-height: 120px; padding: 1rem 0.75rem;">
                    <span id="stat-addressed" class="text-3xl mb-1 font-bold"
                        style="line-height: 1.2; font-weight: 700;">{{ $stats['addressed'] ?? 0 }}</span>
                    <span class="text-sm font-bold" style="line-height: 1.2; font-weight: 700;">Addressed</span>
                </div>
                <!-- 3. Balance (below Total) = Total - Addressed -->
                <div class="stat-card text-white rounded-xl text-center font-bold flex flex-col items-center justify-start"
                    style="background: #FF0000; min-height: 120px; padding: 1rem 0.75rem;">
                    <span id="stat-balanced-count" class="text-3xl mb-1 font-bold"
                        style="line-height: 1.2; font-weight: 700;">{{ $balancedCount }}</span>
                    <span class="text-sm font-bold" style="line-height: 1.2; font-weight: 700;">Balance</span>
                </div>
                <!-- 4. Unassigned -->
                <div class="stat-card text-white rounded-xl text-center font-bold flex flex-col items-center justify-start cursor-pointer"
                    data-status-key="unassigned" data-title="Unassigned Complaints" role="button"
                    style="background: #8B7E4B; min-height: 120px; padding: 1rem 0.75rem;">
                    <span id="stat-unassigned" class="text-3xl mb-1 font-bold"
                        style="line-height: 1.2; font-weight: 700;">{{ $stats['unassigned'] ?? 0 }}</span>
                    <span class="text-sm font-bold" style="line-height: 1.2; font-weight: 700;">Unassigned</span>
                </div>
                <!-- 5. In Progress -->
                <div class="stat-card text-white rounded-xl text-center font-bold flex flex-col items-center justify-start cursor-pointer"
                    data-status-key="in_progress" data-title="In Progress Complaints" role="button"
                    style="background: #E06D06; min-height: 120px; padding: 1rem 0.75rem;">
                    <span id="stat-in-progress" class="text-3xl mb-1 font-bold"
                        style="line-height: 1.2; font-weight: 700;">{{ $stats['in_progress'] ?? 0 }}</span>
                    <span class="text-sm font-bold" style="line-height: 1.2; font-weight: 700;">In Progress</span>
                </div>
                <!-- 6. Maintenance Performa -->
                <div class="stat-card text-white rounded-xl text-center font-bold flex flex-col items-center justify-start cursor-pointer"
                    data-status-key="maintenance_performa" data-title="Maintenance Performa" role="button"
                    style="background: #A32C11; min-height: 120px; padding: 1rem 0.75rem;">
                    <span id="stat-maintenance-performa" class="text-3xl mb-1 font-bold"
                        style="line-height: 1.2; font-weight: 700;">{{ $stats['maintenance_performa'] ?? 0 }}</span>
                    <span class="text-sm font-bold" style="line-height: 1.2; font-weight: 700;">Maintenance Performa</span>
                </div>
                <!-- 7. Store N/A -->
                <div class="stat-card text-white rounded-xl text-center font-bold flex flex-col items-center justify-start cursor-pointer"
                    data-status-key="product_na" data-title="Store N/A" role="button"
                    style="background: #CC0000; min-height: 120px; padding: 1rem 0.75rem;">
                    <span id="stat-product" class="text-3xl mb-1 font-bold"
                        style="line-height: 1.2; font-weight: 700;">{{ $stats['product'] ?? 0 }}</span>
                    <span class="text-sm font-bold" style="line-height: 1.2; font-weight: 700;">Store N/A</span>
                </div>
                <!-- 8. Unauthorized -->
                <div class="stat-card text-white rounded-xl text-center font-bold flex flex-col items-center justify-start cursor-pointer"
                    data-status-key="un_authorized" data-title="Unauthorized" role="button"
                    style="background: #7030A0; min-height: 120px; padding: 1rem 0.75rem;">
                    <span id="stat-un-authorized" class="text-3xl mb-1 font-bold"
                        style="line-height: 1.2; font-weight: 700;">{{ $stats['un_authorized'] ?? 0 }}</span>
                    <span class="text-sm font-bold" style="line-height: 1.2; font-weight: 700;">Unauthorized</span>
                </div>
                <!-- 9. Door Lock -->
                <div class="stat-card text-white rounded-xl text-center font-bold flex flex-col items-center justify-start cursor-pointer"
                    data-status-key="door_lock" data-title="Door Lock" role="button"
                    style="background: #262626; min-height: 120px; padding: 1rem 0.75rem;">
                    <span id="stat-door-lock" class="text-3xl mb-1 font-bold"
                        style="line-height: 1.2; font-weight: 700;">{{ $stats['door_lock'] ?? 0 }}</span>
                    <span class="text-sm font-bold" style="line-height: 1.2; font-weight: 700;">Door Lock</span>
                </div>
                <!-- 10. Resolution Rate -->
                <div class="stat-resolution-card text-white rounded-xl text-center font-bold flex flex-col items-center justify-start"
                    style="background: {{ $rateColor }}; min-height: 120px; padding: 1rem 0.75rem;">
                    <span id="stat-resolution-rate" class="text-3xl mb-1 font-bold"
                        style="line-height: 1.2; font-weight: 700;">{{ number_format($resolutionRate, 1) }}%</span>
                    <span class="text-sm font-bold" style="line-height: 1.2; font-weight: 700;">Resolution Rate</span>
                </div>

                <!-- Balanced Check -->
                <div id="balanced-check" class="col-span-2 flex items-center justify-center gap-2 rounded-lg px-2 py-2"
                    style="background: {{ $isBalanced ? '#00DC00' : '#FF0000' }}; border: 1px solid {{ $isBalanced ? '#00DC00' : '#FF0000' }};">
                    <span id="balanced-label" class="text-xs font-bold" style="color: #FFFFFF;">
                        {{ $isBalanced ? 'Balanced' : 'Not balanced' }}
                    </span>
                    <span id="balanced-summary" class="text-xs" style="color: #FFFFFF;">
                        {{ $balancedSum }} / {{ $balancedCount }}
                    </span>
                </div>

            </div>
        </div>


        <!-- CME/GE Graphs: each report gets its own full-width row so dense
             x-axis labels stay readable at high zoom. -->
        <div class="mt-6 space-y-6">
            <!-- CMES Graph Wrapper -->
            <div id="cmeCardWrapper" class="transition-all duration-300 min-w-0 w-full">
                <!-- CMES Graph (Left) -->
                <div class="bg-white rounded-xl shadow monthly-complaints-chart" style="position: relative; padding: 1rem;">
                    <div class="flex justify-between items-center mb-4 flex-wrap gap-2 relative" style="z-index: 50;">
                        <div class="flex items-center gap-4">
                             <h2 class="text-xl font-semibold">
                                @if($isCmeUser)
                                    Report of GE
                                @elseif($isGeUser)
                                    Report of Node
                                @elseif($isNodeUser)
                                    Report of Node
                                @else
                                    Report of CMES
                                @endif
                            </h2>
                            <div class="flex bg-gray-100 p-1 rounded-lg">
                                <button onclick="toggleView('cme', 'graph')" id="cmeGraphBtn" class="px-3 py-1 text-sm font-bold rounded-md bg-white shadow text-blue-600 transition-all">Graph</button>
                                <button onclick="toggleView('cme', 'table')" id="cmeTableBtn" class="px-3 py-1 text-sm font-bold rounded-md text-gray-500 hover:text-gray-700 transition-all">Table</button>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <div id="cmeGraphFilterContainer">
                                <select id="cmeGraphFilter"
                                    class="p-1.5 border rounded text-sm font-bold text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="all_time" {{ ($cmeDateRange === 'all_time' || empty($cmeDateRange)) ? 'selected' : '' }}>All Time</option>
                                    <option value="last_15_days" {{ $cmeDateRange === 'last_15_days' ? 'selected' : '' }}>Last 15 Days</option>
                                    <option value="this_month" {{ $cmeDateRange === 'this_month' ? 'selected' : '' }}>This Month</option>
                                    <option value="last_3_months" {{ $cmeDateRange === 'last_3_months' ? 'selected' : '' }}>Last 3 Months</option>
                                    <option value="last_6_months" {{ $cmeDateRange === 'last_6_months' ? 'selected' : '' }}>Last 6 Months</option>
                                    <option value="this_year" {{ ($cmeDateRange === 'this_year' || $cmeDateRange === 'current_year') ? 'selected' : '' }}>This Year</option>
                                </select>
                            </div>

                            <!-- Download Button (Header) -->
                            <div id="cmeDownloadContainer" class="hidden no-print relative" style="z-index: 9999;">
                                <div class="relative inline-block text-left">
                                    <button onclick="toggleDropdown('monthlyReportDropdown')" type="button" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-1.5 px-3 rounded inline-flex items-center text-xs">
                                        Download
                                        <svg class="-mr-1 ml-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                     <div id="monthlyReportDropdown" class="origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-2xl bg-gray-200 ring-1 ring-black ring-opacity-20 focus:outline-none hidden" style="z-index: 9999;">
                                        <div class="py-1">
                                            <button onclick="exportTableToExcel('monthlyPerformanceTable', 'monthly_performance_report'); toggleDropdown('monthlyReportDropdown')" class="text-gray-700 group flex items-center px-4 py-2 text-sm hover:bg-gray-300 w-full text-left">
                                                <svg class="mr-3 h-5 w-5 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M13 8V2H7v6H2l8 8 8-8h-5zM0 18h20v2H0v-2z" />
                                                </svg>
                                                Excel
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="cmeGraphContainer" class="h-64 sm:h-72 lg:h-80 w-full transition-all min-w-0 overflow-x-auto">
                        <div id="cmeChartInner" class="h-full" style="min-width: 100%;">
                            <canvas id="cmeComplaintsChart"></canvas>
                        </div>
                    </div>

                    <div id="redZoneSection" class="mt-3 border-t border-gray-200 pt-3 {{ empty($redZoneItems) ? 'hidden' : '' }}">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full" style="background:#fee2e2;">
                                <span class="w-2 h-2 rounded-full" style="background:#dc2626;"></span>
                            </span>
                            <span class="text-sm font-bold text-gray-800">Red Zone (below threshold)</span>
                        </div>
                        <div id="redZoneList" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                            @foreach($redZoneItems as $item)
                                <div class="flex items-center justify-between rounded px-3 py-2" style="background:#fef2f2; border:1px solid #fecaca;">
                                    <span class="text-sm font-semibold text-gray-800">{{ $item['name'] }}</span>
                                    <span class="text-xs font-bold" style="color:#b91c1c;">
                                        {{ number_format((float) $item['rate'], 1) }}% / {{ number_format((float) $item['threshold'], 1) }}%
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    
                    <div id="cmeTableContainer" class="hidden transition-all overflow-x-auto min-h-80 pt-6">
                        <table id="monthlyPerformanceTable" class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th rowspan="2"
                                    class="px-4 py-1 text-left text-xs font-extrabold text-gray-900 uppercase tracking-wider border-r border-gray-200 sticky left-0 bg-gray-50 z-10">
                                    @php $firstCmeKey = array_key_first($monthlyTableData ?? []); @endphp
                                    {{ is_numeric($firstCmeKey) ? 'Year' : 'Month' }}</th>
                                @foreach($tableEntities as $entity)
                                    <th colspan="2"
                                        class="px-2 py-1 text-center text-xs font-extrabold text-gray-900 uppercase tracking-wider border-r border-gray-200">
                                        {{ $entity->name }}
                                    </th>
                                @endforeach
                            </tr>
                            <tr>
                                @foreach($tableEntities as $entity)
                                    <th
                                        class="px-2 py-1 text-center text-xs font-bold text-gray-900 uppercase tracking-wider border-r border-gray-200">
                                        Total</th>
                                    <th
                                        class="px-2 py-1 text-center text-xs font-bold text-gray-900 uppercase tracking-wider border-r border-gray-200">
                                        Addressed</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @php
                                $columnTotals = [];
                                foreach ($tableEntities as $entity) {
                                    $columnTotals[$entity->name]['total'] = 0;
                                    $columnTotals[$entity->name]['resolved'] = 0;
                                }
                            @endphp
                            @foreach($monthlyTableData as $month => $data)
                                <tr class="hover:bg-gray-50">
                                    <td
                                        class="px-4 py-1 whitespace-nowrap text-sm font-medium text-gray-900 border-r border-gray-200 sticky left-0 bg-white z-10">
                                        {{ $month }}
                                    </td>
                                    @foreach($tableEntities as $entity)
                                        @php
                                            $t = $data[$entity->name]['total'] ?? 0;
                                            $r = $data[$entity->name]['resolved'] ?? 0;
                                            $columnTotals[$entity->name]['total'] += $t;
                                            $columnTotals[$entity->name]['resolved'] += $r;
                                        @endphp
                                        <td
                                            class="px-2 py-1 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">
                                            {{ $t }}
                                        </td>
                                        <td
                                            class="px-2 py-1 whitespace-nowrap text-sm text-center text-green-600 font-medium border-r border-gray-200">
                                            {{ $r }}
                                            @if($t > 0)
                                                <span class="text-xs text-gray-500 font-normal">({{ round(($r / $t) * 100, 1) }}%)</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-100 font-bold">
                            <tr>
                                <td
                                    class="px-4 py-3 whitespace-nowrap text-sm text-gray-900 border-r border-gray-200 sticky left-0 bg-gray-100 z-10">
                                    Total</td>
                                @foreach($tableEntities as $entity)
                                    <td
                                        class="px-2 py-3 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">
                                        {{ $columnTotals[$entity->name]['total'] }}
                                    </td>
                                    <td
                                        class="px-2 py-3 whitespace-nowrap text-sm text-center text-green-600 border-r border-gray-200">
                                        {{ $columnTotals[$entity->name]['resolved'] }}
                                        @if($columnTotals[$entity->name]['total'] > 0)
                                            <span class="text-xs text-gray-500 font-normal">({{ round(($columnTotals[$entity->name]['resolved'] / $columnTotals[$entity->name]['total']) * 100, 1) }}%)</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                </div>
            </div>

            <!-- GE Graph Wrapper (twin of CMES) -->
            <div id="geCardWrapper" class="transition-all duration-300 min-w-0">
                <div class="bg-white rounded-xl shadow monthly-complaints-chart" style="position: relative; padding: 1rem;">
                    <div class="flex justify-between items-center mb-4 flex-wrap gap-2 relative" style="z-index: 50;">
                        <div class="flex items-center gap-4 flex-wrap">
                            <h2 class="text-xl font-semibold">Report of GE</h2>
                            <div class="flex bg-gray-100 p-1 rounded-lg">
                                <button onclick="toggleView('ge', 'graph')" id="geGraphBtn" class="px-3 py-1 text-sm font-bold rounded-md bg-white shadow text-blue-600 transition-all">Graph</button>
                                <button onclick="toggleView('ge', 'table')" id="geTableBtn" class="px-3 py-1 text-sm font-bold rounded-md text-gray-500 hover:text-gray-700 transition-all">Table</button>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <div id="geGraphFilterContainer">
                                <select id="geGraphFilter"
                                    class="p-1.5 border rounded text-sm font-bold text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="all_time" {{ ($cmeDateRange === 'all_time' || empty($cmeDateRange)) ? 'selected' : '' }}>All Time</option>
                                    <option value="last_15_days" {{ $cmeDateRange === 'last_15_days' ? 'selected' : '' }}>Last 15 Days</option>
                                    <option value="this_month" {{ $cmeDateRange === 'this_month' ? 'selected' : '' }}>This Month</option>
                                    <option value="last_3_months" {{ $cmeDateRange === 'last_3_months' ? 'selected' : '' }}>Last 3 Months</option>
                                    <option value="last_6_months" {{ $cmeDateRange === 'last_6_months' ? 'selected' : '' }}>Last 6 Months</option>
                                    <option value="this_year" {{ ($cmeDateRange === 'this_year' || $cmeDateRange === 'current_year') ? 'selected' : '' }}>This Year</option>
                                </select>
                            </div>

                            <!-- Download Button (Header) -->
                            <div id="geDownloadContainer" class="hidden no-print relative" style="z-index: 9999;">
                                <div class="relative inline-block text-left">
                                    <button onclick="toggleDropdown('geReportDropdown')" type="button" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-1.5 px-3 rounded inline-flex items-center text-xs">
                                        Download
                                        <svg class="-mr-1 ml-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                    <div id="geReportDropdown" class="origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-2xl bg-gray-200 ring-1 ring-black ring-opacity-20 focus:outline-none hidden" style="z-index: 9999;">
                                        <div class="py-1">
                                            <button onclick="exportTableToExcel('gePerformanceTable', 'ge_performance_report'); toggleDropdown('geReportDropdown')" class="text-gray-700 group flex items-center px-4 py-2 text-sm hover:bg-gray-300 w-full text-left">
                                                <svg class="mr-3 h-5 w-5 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M13 8V2H7v6H2l8 8 8-8h-5zM0 18h20v2H0v-2z" />
                                                </svg>
                                                Excel
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="geGraphContainer" class="h-64 sm:h-72 lg:h-80 w-full transition-all min-w-0 overflow-x-auto">
                        <div id="geChartInner" class="h-full" style="min-width: 100%;">
                            <canvas id="geComplaintsChart"></canvas>
                        </div>
                    </div>

                    <div id="geRedZoneSection" class="mt-3 border-t border-gray-200 pt-3 {{ empty($geRedZoneItems) ? 'hidden' : '' }}">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full" style="background:#fee2e2;">
                                <span class="w-2 h-2 rounded-full" style="background:#dc2626;"></span>
                            </span>
                            <span class="text-sm font-bold text-gray-800">Red Zone (below threshold)</span>
                        </div>
                        <div id="geRedZoneList" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                            @foreach(($geRedZoneItems ?? []) as $item)
                                <div class="flex items-center justify-between rounded px-3 py-2" style="background:#fef2f2; border:1px solid #fecaca;">
                                    <span class="text-sm font-semibold text-gray-800">{{ $item['name'] }}</span>
                                    <span class="text-xs font-bold" style="color:#b91c1c;">
                                        {{ number_format((float) $item['rate'], 1) }}% / {{ number_format((float) $item['threshold'], 1) }}%
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- §13 (C): GE summary table (frontend-only, built from the GE arrays).
                         Rendered inline so the Excel export can read its outerHTML. -->
                    <div id="geTableContainer" class="hidden transition-all overflow-x-auto min-h-80 pt-6">
                        <table id="gePerformanceTable" class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-1 text-left text-xs font-extrabold text-gray-900 uppercase tracking-wider border-r border-gray-200 sticky left-0 bg-gray-50 z-10">GE / AGE</th>
                                    <th class="px-2 py-1 text-center text-xs font-extrabold text-gray-900 uppercase tracking-wider border-r border-gray-200">Total</th>
                                    <th class="px-2 py-1 text-center text-xs font-extrabold text-gray-900 uppercase tracking-wider border-r border-gray-200">Addressed</th>
                                    <th class="px-2 py-1 text-center text-xs font-extrabold text-gray-900 uppercase tracking-wider border-r border-gray-200">%</th>
                                    <th class="px-2 py-1 text-center text-xs font-extrabold text-gray-900 uppercase tracking-wider border-r border-gray-200">Threshold</th>
                                    <th class="px-2 py-1 text-center text-xs font-extrabold text-gray-900 uppercase tracking-wider border-r border-gray-200">Status</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @php
                                    $geTableTotalSum = 0;
                                    $geTableResolvedSum = 0;
                                @endphp
                                @forelse(($geGraphLabels ?? []) as $gi => $geLabel)
                                    @php
                                        $geT = (int) ($geGraphData[$gi] ?? 0);
                                        $geR = (int) ($geResolvedData[$gi] ?? 0);
                                        $geThr = (float) ($geThresholds[$gi] ?? 85);
                                        $geRate = $geT > 0 ? round(($geR / $geT) * 100, 1) : 0.0;
                                        $geSt = $geStatus[$gi] ?? ($geT === 0 ? 'neutral' : ($geRate >= $geThr ? 'green' : 'red'));
                                        $geTableTotalSum += $geT;
                                        $geTableResolvedSum += $geR;
                                    @endphp
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-1 whitespace-nowrap text-sm font-medium text-gray-900 border-r border-gray-200 sticky left-0 bg-white z-10">{{ $geLabel }}</td>
                                        <td class="px-2 py-1 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">{{ $geT }}</td>
                                        <td class="px-2 py-1 whitespace-nowrap text-sm text-center text-green-600 font-medium border-r border-gray-200">{{ $geR }}</td>
                                        <td class="px-2 py-1 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">{{ $geT > 0 ? number_format($geRate, 1) . '%' : '-' }}</td>
                                        <td class="px-2 py-1 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">{{ number_format($geThr, 1) }}%</td>
                                        <td class="px-2 py-1 whitespace-nowrap text-sm text-center border-r border-gray-200" style="font-weight:700; color: {{ $geSt === 'green' ? '#15803d' : ($geSt === 'red' ? '#b91c1c' : '#6b7280') }};">
                                            {{ $geSt === 'green' ? 'On Track' : ($geSt === 'red' ? 'Red Zone' : 'No Data') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-3 text-sm text-center text-gray-500">No GE data available.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="bg-gray-100 font-bold">
                                <tr>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900 border-r border-gray-200 sticky left-0 bg-gray-100 z-10">Total</td>
                                    <td class="px-2 py-3 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">{{ $geTableTotalSum }}</td>
                                    <td class="px-2 py-3 whitespace-nowrap text-sm text-center text-green-600 border-r border-gray-200">{{ $geTableResolvedSum }}</td>
                                    <td class="px-2 py-3 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">{{ $geTableTotalSum > 0 ? number_format(($geTableResolvedSum / $geTableTotalSum) * 100, 1) . '%' : '-' }}</td>
                                    <td class="px-2 py-3 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">-</td>
                                    <td class="px-2 py-3 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">-</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Products Graph - Full Width Row -->
        <div class="mt-6">
            <div id="stockCardWrapper" class="transition-all duration-300">
                <!-- Top Products Graph (Right) -->
                <div class="bg-white rounded-xl shadow monthly-complaints-chart" style="position: relative; padding: 1rem;">
                    <div class="flex justify-between items-center mb-4 flex-wrap gap-2 relative" style="z-index: 50;">
                        <div class="flex items-center gap-4">
                            <div class="flex items-center gap-3">
                                <h2 class="text-xl font-semibold">Top 10 Most Issued Products</h2>
                                <a href="{{ route('frontend.stock.all') }}" id="viewAllProductsLink" class="text-blue-600 hover:text-blue-800 text-sm font-bold flex items-center gap-1">
                                    View All <i data-feather="external-link" style="width: 14px; height: 14px;"></i>
                                </a>
                            </div>
                             <div class="flex bg-gray-100 p-1 rounded-lg">
                                <button onclick="toggleView('stock', 'graph')" id="stockGraphBtn" class="px-3 py-1 text-sm font-bold rounded-md bg-white shadow text-blue-600 transition-all">Graph</button>
                                <button onclick="toggleView('stock', 'table')" id="stockTableBtn" class="px-3 py-1 text-sm font-bold rounded-md text-gray-500 hover:text-gray-700 transition-all">Table</button>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div id="stockGraphFilterContainer">
                                <select id="categoryGraphFilter"
                                    class="p-1.5 border rounded text-sm font-bold text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="all_time" {{ ($categoryDateRange ?? 'all_time') === 'all_time' ? 'selected' : '' }}>All Time</option>
                                    @foreach($years as $year)
                                        <option value="{{ $year }}" {{ ($categoryDateRange ?? '') == $year ? 'selected' : '' }}>{{ $year }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Download Button (Header) -->
                            <div id="stockDownloadContainer" class="hidden no-print relative" style="z-index: 9999;">
                                <div class="relative inline-block text-left">
                                    <button onclick="toggleDropdown('stockReportDropdown')" type="button" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-1.5 px-3 rounded inline-flex items-center text-xs">
                                        Download
                                        <svg class="-mr-1 ml-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                     <div id="stockReportDropdown" class="origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-2xl bg-gray-200 ring-1 ring-black ring-opacity-20 focus:outline-none hidden" style="z-index: 9999;">
                                        <div class="py-1">
                                            <button onclick="exportTableToExcel('stockConsumptionTable', 'stock_consumption_report'); toggleDropdown('stockReportDropdown')" class="text-gray-700 group flex items-center px-4 py-2 text-sm hover:bg-gray-300 w-full text-left">
                                                <svg class="mr-3 h-5 w-5 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M13 8V2H7v6H2l8 8 8-8h-5zM0 18h20v2H0v-2z" />
                                                </svg>
                                                Excel
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div id="stockGraphContainer" class="h-72 w-full transition-all">
                        <canvas id="categoryUsageChart"></canvas>
                    </div>

                    <div id="stockTableContainer" class="hidden transition-all overflow-x-auto min-h-80 pt-6">
                        @include('frontend.dashboard.partials.stock_table', ['monthLabels' => $stockMonthLabels ?? $monthLabels])
                    </div>
                </div>
            </div>
        </div>


        <!-- Graphs Row -->
        <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Employee Performance Graph (Top 10 Most Assigned) -->
            <div class="bg-white rounded-xl shadow" style="position: relative; padding: 1rem;">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold">Employee Performance (Top 10)</h2>
                </div>
                <div class="h-72 w-full">
                    <canvas id="employeePerformanceChart"></canvas>
                </div>
            </div>

            <!-- Least Assigned Employees Graph -->
            <div class="bg-white rounded-xl shadow" style="position: relative; padding: 1rem;">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold">Least Assigned Employees (Bottom 10)</h2>
                </div>
                <div class="h-72 w-full">
                    <canvas id="employeeLeastAssignedChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Stock Consumption Table -->
            </div>


        <!-- Footer placeholder (Handled by base layout) -->

            <!-- Complaint quick view modal -->
            <div id="complaintModal"
                class="fixed inset-0 z-[1060] hidden items-start justify-center px-4 pt-28 pb-8">
                
                <!-- Modal Overlay (optional if using body blur) -->
                <!-- <div class="absolute inset-0 bg-blue-200 bg-opacity-70"></div> -->

                <div class="relative w-full max-w-4xl bg-transparent shadow-none p-0" style="max-height: 80vh; overflow-y: auto;">
                    <!-- Header removed, relying on partial's header -->
                    <div id="modalBody" class="w-full p-0 block text-sm text-gray-700">
                        <!-- populated by JS -->
                    </div>
                </div>
            </div>


            <!-- ... footer handled by layout ... -->

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js" integrity="sha384-9MhbyIRcBVQiiC7FSd7T38oJNj2Zh+EfxS7/vjhBi4OOT78NlHSnzM31EZRWR1LZ" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js" integrity="sha384-y49Zu59jZHJL/PLKgZPv3k2WI9c0Yp3pWB76V8OBVCb0QBKS8l4Ff3YslzHVX76Y" crossorigin="anonymous"></script>
    <script>
    function toggleDropdown(id) {
        var dropdown = document.getElementById(id);
        if (dropdown.classList.contains('hidden')) {
            // Close all
            document.querySelectorAll('[id$="ReportDropdown"]').forEach(function(el) {
                el.classList.add('hidden');
            });
            dropdown.classList.remove('hidden');
        } else {
            dropdown.classList.add('hidden');
        }
    }

    function toggleView(section, viewType) {
        // section: 'cme' or 'stock'
        // viewType: 'graph' or 'table'
        
        const graphContainer = document.getElementById(section + 'GraphContainer');
        const tableContainer = document.getElementById(section + 'TableContainer');
        const graphBtn = document.getElementById(section + 'GraphBtn');
        const tableBtn = document.getElementById(section + 'TableBtn');
        const graphFilter = document.getElementById(section + 'GraphFilterContainer');
        const downloadContainer = document.getElementById(section + 'DownloadContainer');
        
        const activeWrapper = document.getElementById(section + 'CardWrapper');
        // CMES, GE and Products each live in their own full-width row, so
        // switching one between graph and table never affects the others.
        
        if (viewType === 'graph') {
            graphContainer.classList.remove('hidden');
            tableContainer.classList.add('hidden');
            if(graphFilter) graphFilter.classList.remove('hidden');
            if(downloadContainer) downloadContainer.classList.add('hidden');
            
            // Restore the full-width graph layout
            activeWrapper.classList.remove('lg:col-span-2');
            
            // Update buttons
            graphBtn.classList.remove('text-gray-500');
            graphBtn.classList.add('bg-white', 'shadow', 'text-blue-600');
            tableBtn.classList.remove('bg-white', 'shadow', 'text-blue-600');
            tableBtn.classList.add('text-gray-500');
        } else {
            graphContainer.classList.add('hidden');
            tableContainer.classList.remove('hidden');
            if(graphFilter) graphFilter.classList.add('hidden');
            if(downloadContainer) downloadContainer.classList.remove('hidden');
            
            // Table needs the full row width for its many columns.
            activeWrapper.classList.add('lg:col-span-2');
            
             // Update buttons
            tableBtn.classList.remove('text-gray-500');
            tableBtn.classList.add('bg-white', 'shadow', 'text-blue-600');
            graphBtn.classList.remove('bg-white', 'shadow', 'text-blue-600');
            graphBtn.classList.add('text-gray-500');
        }
    }

    // Widen the scrollable chart area based on the number of x-axis labels so
    // bars keep a readable width at high zoom. The container scrolls when the
    // computed width is larger than the viewport.
    window.applyComplaintChartWidth = function(innerId, labelCount) {
        const inner = document.getElementById(innerId);
        if (!inner) return;
        const minPx = Math.max(0, (Number(labelCount) || 0) * 42);
        inner.style.minWidth = minPx > 0 ? ('max(100%, ' + minPx + 'px)') : '100%';
    };

    // Close dropdowns on outside click
    window.addEventListener('click', function(e) {
        if (!e.target.closest('button[onclick^="toggleDropdown"]')) {
            document.querySelectorAll('[id$="ReportDropdown"]').forEach(function(el) {
                el.classList.add('hidden');
            });
        }
    });

    // Register the datalabels plugin
    Chart.register(ChartDataLabels);

    document.addEventListener('DOMContentLoaded', function() {
        // Chart data from backend
        const monthlyData = @json($monthlyComplaints ?? []);
        @php
            $defaultMonthLabels = [];
            for ($i = 11; $i >= 0; $i--) {
                $defaultMonthLabels[] = now()->subMonths($i)->format('M');
            }
            // Ensure we have 12 months of data
            $monthlyComplaintsData = $monthlyComplaints ?? [];
            $monthlyResolvedData = $resolvedVsEdData ?? [];

            // Pad arrays to ensure 12 months
            while (count($monthlyComplaintsData) < 12) {
                $monthlyComplaintsData[] = 0;
            }
            while (count($monthlyResolvedData) < 12) {
                $monthlyResolvedData[] = 0;
            }

            // Take only first 12 months
            $monthlyComplaintsData = array_slice($monthlyComplaintsData, 0, 12);
            $monthlyResolvedData = array_slice($monthlyResolvedData, 0, 12);

            // Ensure other arrays are also padded/sliced if they come from backend (though controller logic handles 12 months loop)
            // But for safety in blade if variables are missing:
            $performaData = $performaData ?? array_fill(0, 12, 0);
        @endphp
        const monthLabels = @json($monthLabels ?? $defaultMonthLabels);
        const monthlyComplaintsReceived = @json($monthlyComplaintsData);
        const monthlyComplaintsResolved = @json($monthlyResolvedData);
        let complaintsByStatus = @json($complaintsByStatus ?? []);
        const resolvedVsEdData = @json($resolvedVsEdData ?? []);
        const recentEdData = @json($recentEdData ?? []);
        const yearTdData = @json($yearTdData ?? []);
        const performaData = @json($performaData ?? []);
        let dashboardComplaints = @json($dashboardComplaints ?? []);
        let overdueComplaintsData = @json($overdueComplaints ?? []);
        // Server-side summary stats (used to show accurate totals even when complaints dataset is a sample)
        let serverStats = @json($stats ?? []);

        // DOM refs for interactive complaints table
        const graphsSection = document.getElementById('graphsSection');
        const complaintsTableSection = document.getElementById('complaintsTableSection');
        const complaintsTableBody = document.getElementById('complaintsTableBody');
        const complaintsTableTitle = document.getElementById('complaintsTableTitle');
        const complaintsTableSubtitle = document.getElementById('complaintsTableSubtitle');
        const closeComplaintsTableBtn = document.getElementById('closeComplaintsTable');
        const complaintsPagination = document.getElementById('complaintsPagination');
        const complaintsPaginationInfo = document.getElementById('complaintsPaginationInfo');
        const complaintsPageDots = document.getElementById('complaintsPageDots');
        const statCards = document.querySelectorAll('.stat-card');
        const complaintModal = document.getElementById('complaintModal');
        const modalBody = document.getElementById('modalBody');
        const modalTitle = document.getElementById('modalTitle');
        const modalClose = document.getElementById('closeComplaintModal');
        let activeStatusKey = null;
        let currentPage = 1;
        const pageSize = 15;

        // Expose functions globally for inline HTML events
        window.updateFeDropdownButtonText = updateFeDropdownButtonText;
        window.handleFeCmesCheckboxChange = handleFeCmesCheckboxChange;
        window.handleFeCityCheckboxChange = handleFeCityCheckboxChange;
        window.applyFilters = applyFilters;


        const statusBadgeColors = {
            unaddressed: '#f59e0b',            // Amber for unaddressed
            unassigned: '#334155',             // Slate for unassigned
            assigned: '#ec5454',
            in_progress: '#ec5454',
            resolved: '#64748b',
            maintenance_performa: '#7c3aed',   // Combined Work + Maint Performa
            work_performa: '#7c3aed',
            maint_performa: '#eab308',
            product_na: '#f97316',
            un_authorized: '#ec4899',
            door_lock: '#000000',
        };

        // Short labels to match the dashboard status cards
        const statusLabelOverrides = {
            unaddressed: 'Unaddressed',
            unassigned: 'Unassigned',
            assigned: 'In Progress',
            maintenance_performa: 'Maintenance Performa',
            work_performa: 'Maintenance Performa',
            maint_performa: 'Maintenance Performa',
            product_na: 'Store N/A',
            in_progress: 'In Progress',
            un_authorized: 'Unauthorized',
            door_lock: 'Door Lock',
        };

        function badgeTemplate(label, color) {
            return `<span class="inline-flex items-center justify-center text-xs font-semibold whitespace-nowrap"
                style="color:#fff; background:${color}; width: 120px; padding: 0.35rem 0.5rem; border-radius:5px; text-align:center;">${label}</span>`;
        }

        function formatNumberK(num) {
            if (num === undefined || num === null) return '0';
            const n = Number(num);
            if (n >= 1000) {
                return (n / 1000).toFixed(1) + 'k';
            }
            return n.toString();
        }

        function filterComplaintsByStatus(statusKey) {
            if (!statusKey || statusKey === 'all') {
                return dashboardComplaints;
            }
            if (statusKey === 'resolved') {
                return dashboardComplaints.filter(c => ['resolved', 'closed'].includes(c.status));
            }
            if (statusKey === 'overdue') {
                return overdueComplaintsData.length > 0 ? overdueComplaintsData : dashboardComplaints.filter(c => c.overdue);
            }
            return dashboardComplaints.filter(c => c.status === statusKey);
        }

        let isLoadingTable = false;

        function renderComplaintsTable(statusKey = 'all', titleText = 'Complaints', toggleView = true, requestedPage = 1) {
            if (!complaintsTableSection || !complaintsTableBody || isLoadingTable) return;

            activeStatusKey = statusKey || 'all';
            complaintsTableSection.dataset.activeStatus = activeStatusKey;
            complaintsTableSection.dataset.activeTitle = titleText;
            currentPage = requestedPage;
            complaintsTableTitle.textContent = titleText;

            if (toggleView) {
                complaintsTableSection.classList.remove('hidden');
                graphsSection?.classList.add('hidden');
                setTimeout(() => {
                    complaintsTableSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 50);
            }

            // Show loading state
            isLoadingTable = true;
            complaintsTableBody.innerHTML = `<tr><td colspan="10" class="px-3 py-12 text-center text-gray-500">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-t-2 border-b-2 border-blue-600 mb-2"></div>
                <p>Loading complaints...</p>
            </td></tr>`;

            // Prepare filters for AJAX request
            const params = new URLSearchParams(window.location.search);
            params.set('status', activeStatusKey);
            params.set('page', currentPage);
            params.set('ajax_table', '1');

            fetch('{{ route("frontend.dashboard") }}?' + params.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                }
            })
            .then(response => response.json())
            .then(data => {
                isLoadingTable = false;
                if (!data || !data.dashboardComplaints) {
                    complaintsTableBody.innerHTML = `<tr><td colspan="10" class="px-3 py-6 text-center text-gray-500">No complaints found.</td></tr>`;
                    updatePagination(0, 0, 0);
                    return;
                }

                const records = data.dashboardComplaints;
                const pagination = data.pagination || {};
                
                if (!records.length) {
                    complaintsTableBody.innerHTML = `<tr><td colspan="10" class="px-3 py-6 text-center text-gray-500">No complaints found for this status.</td></tr>`;
                    updatePagination(0, 0, 0);
                    return;
                }

                complaintsTableSubtitle.textContent = `Showing ${pagination.from || 0}–${pagination.to || 0} of ${pagination.total || 0} records`;
                
                const viewIcon = `<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>`;

                complaintsTableBody.innerHTML = records.map(row => {
                    const statusColor = statusBadgeColors[row.status] || '#4b5563';
                    const statusLabel = statusLabelOverrides[row.status] || row.status_label || row.status;
                    const statusBadge = badgeTemplate(statusLabel, statusColor);
                    const cmpValue = row.cmp ?? row.id;

                    const typeLabel = row.designation && row.designation !== 'N/A'
                        ? `${row.category} · ${row.designation}`
                        : row.category;

                    return `
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-2 font-semibold text-gray-700">CMP-${String(cmpValue ?? '').padStart(4, '0')}</td>
                            <td class="px-3 py-2 text-gray-700">${row.created_at ?? '-'}</td>
                            <td class="px-3 py-2 text-gray-700">${row.closed_at ?? '-'}</td>
                            <td class="px-3 py-2 text-gray-700">${row.house_no ?? 'N/A'}</td>
                            <td class="px-3 py-2 text-gray-700">${row.address ?? 'N/A'}</td>
                            <td class="px-3 py-2 text-gray-700">${typeLabel ?? 'N/A'}</td>
                            <td class="px-3 py-2 text-center">${statusBadge}</td>
                            <td class="px-3 py-2 text-center">
                                <button class="view-complaint-btn inline-flex items-center justify-center px-3 py-1 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded decoration-0"
                                    data-complaint-id="${row.id}">
                                    ${viewIcon}
                                    <span class="sr-only">View</span>
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');

                updatePagination(pagination.from, pagination.to, pagination.total, pagination.last_page);
                bindViewButtons();
            })
            .catch(error => {
                isLoadingTable = false;
                console.error('Error fetching complaints:', error);
                complaintsTableBody.innerHTML = `<tr><td colspan="10" class="px-3 py-6 text-center text-danger font-bold">Failed to load complaints.</td></tr>`;
            });
        }

        function updatePagination(start, end, total, totalPages = null) {
            if (!complaintsPagination || !complaintsPaginationInfo) return;

            const prevBtn = complaintsPagination.querySelector('button[data-page="prev"]');
            const nextBtn = complaintsPagination.querySelector('button[data-page="next"]');

            const safeStart = total === 0 ? 0 : start;
            const safeEnd = total === 0 ? 0 : end;
            complaintsPaginationInfo.textContent = `Showing ${safeStart}–${safeEnd} of ${total}`;

            if (prevBtn) {
                prevBtn.disabled = currentPage <= 1;
            }
            if (nextBtn) {
                nextBtn.disabled = totalPages ? currentPage >= totalPages : true;
            }

            if (complaintsPageDots && totalPages) {
                complaintsPageDots.textContent = `Page ${currentPage} of ${totalPages}`;
            }
        }

        function resetComplaintsPanel() {
            complaintsTableSection?.classList.add('hidden');
            graphsSection?.classList.remove('hidden');
            activeStatusKey = null;
        }

        function bindViewButtons() {
            const viewButtons = complaintsTableBody?.querySelectorAll('.view-complaint-btn') || [];
            viewButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                   const id = btn.dataset.complaintId;
                   openComplaintModal(id);
                });
            });
        }

        // Global close function
        window.closeComplaintModal = function() {
            const complaintModal = document.getElementById('complaintModal');
            const filtersContainer = document.querySelector('.filters-container');
            
            if (complaintModal) {
                complaintModal.classList.add('hidden');
                complaintModal.classList.remove('flex');
            }
            
            document.body.classList.remove('modal-open-blur');
            
            if (filtersContainer) {
                filtersContainer.classList.remove('hidden');
            }
        };

        function openComplaintModal(id) {
            if (!complaintModal || !modalBody) return;

            // 1. Show modal IMMEDIATELY with loading state
            modalBody.innerHTML = `
                <div class="p-12 text-center">
                    <div class="inline-block animate-spin rounded-full h-12 w-12 border-t-2 border-b-2 border-white mb-4"></div>
                    <p class="text-white text-lg font-medium">Loading details...</p>
                </div>
            `;
            
            document.body.classList.add('modal-open-blur');
            const filtersContainer = document.querySelector('.filters-container');
            if (filtersContainer) {
                filtersContainer.classList.add('hidden');
            }
            const header = document.getElementById('modalTitleHeader');
            if(header) header.style.display = 'none';

            complaintModal.classList.remove('hidden');
            complaintModal.classList.add('flex');
            
            // 2. Fetch content asynchronously
            const url = "{{ route('frontend.complaint.show', ':id') }}".replace(':id', id);
            
            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => {
                        // If the response is HTML (like our custom error div), use it
                        if (text.includes('<div')) {
                            throw new Error(text);
                        }
                        throw new Error('Complaint not found or error loading details.');
                    });
                }
                return response.text();
            })
            .then(html => {
                modalBody.innerHTML = html;
                if(typeof feather !== 'undefined') {
                    feather.replace(); // Re-initialize icons
                }
            })
            .catch(error => {
                // If error message is the HTML we threw, use it directly
                if (error.message.includes('<div')) {
                    modalBody.innerHTML = error.message;
                } else {
                    modalBody.innerHTML = '<div class="p-8 text-center text-red-500 font-bold">Failed to load details. Please try again.</div>';
                }
                console.error('Error fetching complaint details:', error);
            });
        }

        modalClose?.addEventListener('click', closeComplaintModal);

        complaintModal?.addEventListener('click', (e) => {
            if (e.target === complaintModal) {
                closeComplaintModal();
            }
        });

        closeComplaintsTableBtn?.addEventListener('click', resetComplaintsPanel);

        statCards.forEach(card => {
            card.addEventListener('click', () => {
                const statusKey = card.dataset.statusKey || 'all';
                const titleText = card.dataset.title || 'Complaints';
                renderComplaintsTable(statusKey, titleText, true, 1);
            });
        });

        // Track Complaint Logic
        const trackComplaintInput = document.getElementById('trackComplaintInput');
        const btnTrackComplaint = document.getElementById('btnTrackComplaint');

        function handleTrackComplaint() {
            const rawValue = trackComplaintInput.value.trim();
            if (!rawValue) {
                alert('Please enter a complaint number.');
                return;
            }
            const id = rawValue.replace(/\D/g, ''); 
            
            if (!id) {
                alert('Invalid complaint number. Please enter a valid ID (e.g., 25 or CMP-0025).');
                return;
            }

            openComplaintModal(id);
        }

        btnTrackComplaint.addEventListener('click', handleTrackComplaint);
        
        trackComplaintInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                handleTrackComplaint();
            }
        });

        complaintsPagination?.addEventListener('click', (e) => {
            const target = e.target;
            if (!(target instanceof HTMLElement)) return;
            const action = target.dataset.page;
            if (!action || isLoadingTable) return;

            if (action === 'prev' && currentPage > 1) {
                renderComplaintsTable(activeStatusKey, complaintsTableSection.dataset.activeTitle, false, currentPage - 1);
            } else if (action === 'next') {
                renderComplaintsTable(activeStatusKey, complaintsTableSection.dataset.activeTitle, false, currentPage + 1);
            }
        });

        // Helper to format numbers with K notation (e.g. 1.2K)
        function formatNumberK(value) {
            if (value >= 1000) {
                return (value / 1000).toFixed(1).replace(/\.0$/, '') + 'K';
            }
            return value;
        }


        // Monthly Complaints Chart (Grouped Bar Chart)
        const ctx = document.getElementById('monthlyComplaintsChart').getContext('2d');
        window.monthlyComplaintsChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: monthLabels,
                datasets: [{
                    label: 'Total Complaints',
                    data: monthlyComplaintsReceived,
                    backgroundColor: '#3B82F6', // Blue
                    borderRadius: 4,
                    borderSkipped: false,
                }, {
                    label: 'Addressed Complaints',
                    data: resolvedVsEdData,
                    backgroundColor: '#22c55e', // Green
                    borderRadius: 4,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: window.innerWidth < 1280 ? 10 : 15,
                            font: {
                                size: window.innerWidth < 1280 ? 10 : 12
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 10,
                        titleFont: {
                            size: 14
                        },
                        bodyFont: {
                            size: 12
                        },
                        callbacks: {
                             label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += formatNumberK(context.parsed.y);
                                }
                                return label;
                            }
                        }
                    },
                    datalabels: {
                        color: '#ffffff',
                        font: {
                            weight: 'bold',
                            size: 11
                        },
                        anchor: 'center',
                        align: 'center',
                        formatter: function(value) {
                            return formatNumberK(value);
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            font: {
                                size: 11
                            },
                            callback: function(value) {
                                return formatNumberK(value);
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            autoSkip: true,
                            maxRotation: 45,
                            minRotation: 0,
                            font: {
                                size: window.innerWidth < 1280 ? 9 : 11,
                                weight: 'bold',
                                family: 'Arial, sans-serif'
                            },
                            color: '#1f2937'
                        }
                    }
                }
            }
        });

        // Complaint Resolution Trend Chart (Line Chart)
        const ctx2 = document.getElementById('resolutionTrendChart').getContext('2d');
        window.resolutionTrendChart = new Chart(ctx2, {
            type: 'line',
            data: {
                labels: monthLabels,
                datasets: [
                    {
                        label: 'Complaints Received',
                        data: monthlyComplaintsReceived,
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        fill: true,
                        tension: 0.4,
                        pointRadius: 4,
                        pointBackgroundColor: '#3b82f6',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                    },
                    {
                        label: 'Complaints Addressed',
                        data: monthlyComplaintsResolved,
                        borderColor: '#22c55e',
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        fill: true,
                        tension: 0.4,
                        pointRadius: 4,
                        pointBackgroundColor: '#22c55e',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                    },
                    {
                        label: 'Performa',
                        data: performaData,
                        borderColor: '#eab308',
                        backgroundColor: 'rgba(234, 179, 8, 0.1)',
                        fill: true,
                        tension: 0.4,
                        pointRadius: 4,
                        pointBackgroundColor: '#eab308',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        bottom: 10,
                        top: 10
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            font: {
                                size: 13,
                                weight: 'bold',
                                family: 'Arial, sans-serif'
                            },
                            padding: 20,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 10,
                        titleFont: {
                            size: 14
                        },
                        bodyFont: {
                            size: 12
                        },
                        mode: 'index',
                        intersect: false
                    },
                    datalabels: {
                        display: 'auto', // Hides labels that overlap
                        clamp: true, // Keeps labels within chart area
                        anchor: function(context) {
                            // Alternate anchor based on dataset index to reduce collision
                            return context.datasetIndex % 2 === 0 ? 'end' : 'start';
                        },
                        align: function(context) {
                            // Alternate alignment based on dataset index
                            return context.datasetIndex % 2 === 0 ? 'end' : 'start';
                        },
                        offset: 4,
                        backgroundColor: 'rgba(255, 255, 255, 0.9)',
                        borderRadius: 4,
                        borderWidth: 1,
                        borderColor: function(context) {
                            return context.dataset.borderColor;
                        },
                        padding: {
                            top: 2,
                            bottom: 2,
                            left: 4,
                            right: 4
                        },
                        font: {
                            size: 10, // Slightly smaller font
                            weight: 'bold',
                            family: 'Arial, sans-serif'
                        },
                        color: function(context) {
                            return context.dataset.borderColor;
                        },
                        formatter: function(value) {
                            return value;
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            padding: 20,
                            font: {
                                size: 11,
                                weight: 'bold',
                                family: 'Arial, sans-serif'
                            },
                            color: '#1f2937'
                        }
                    },
                    y: {
                        grace: '10%',
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            font: {
                                size: 11
                            }
                        }
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });

        // CME Complaints Chart (Bar Chart)
        const cmeLabels = @json($cmeGraphLabels ?? []);
        const cmeData = @json($cmeGraphData ?? []);
        const cmeResolvedData = @json($cmeResolvedData ?? []);
        const cmeStatus = @json($cmeStatus ?? []);

        function thresholdColors(statuses) {
            if (!Array.isArray(statuses) || statuses.length === 0) {
                return '#22c55e';
            }
            return statuses.map(function (status) {
                if (status === 'red') return '#dc2626';
                if (status === 'neutral') return '#94a3b8';
                return '#22c55e';
            });
        }

        function isRedBarColor(color) {
            if (!color) return false;
            const normalized = String(color).toLowerCase().replace(/\s+/g, '');
            return [
                '#dc2626',
                '#ef4444',
                '#f87171',
                'rgb(220,38,38)',
                'rgba(220,38,38,1)',
                'rgba(220,38,38,0.35)'
            ].indexOf(normalized) !== -1;
        }

        function startRedBarBlink(chart, datasetIndex) {
            if (!chart || !chart.data || !chart.data.datasets[datasetIndex]) return;

            let dimmed = false;
            const timer = window.setInterval(function () {
                const dataset = chart.data.datasets[datasetIndex];
                if (!dataset || !chart.canvas || chart.canvas.offsetParent === null || document.hidden) return;
                if (chart.tooltip && typeof chart.tooltip.getActiveElements === 'function' && chart.tooltip.getActiveElements().length) return;

                dimmed = !dimmed;
                const current = Array.isArray(dataset.backgroundColor)
                    ? dataset.backgroundColor
                    : [dataset.backgroundColor];

                let hasRed = false;
                const next = current.map(function (color) {
                    if (!isRedBarColor(color)) return color;
                    hasRed = true;
                    return dimmed ? 'rgba(220, 38, 38, 0.35)' : '#dc2626';
                });

                if (!hasRed) return;

                dataset.backgroundColor = Array.isArray(dataset.backgroundColor) ? next : next[0];
                chart.update('none');
            }, 600);

            window.addEventListener('beforeunload', function () {
                window.clearInterval(timer);
            });
        }

        const ctxCme = document.getElementById('cmeComplaintsChart').getContext('2d');
        const cmeComplaintsChart = new Chart(ctxCme, {
            type: 'bar',
            data: {
                labels: cmeLabels,
                datasets: [
                    {
                        label: 'Total Complaints',
                        data: cmeData,
                        backgroundColor: '#8b5cf6', // Violet
                        borderRadius: 4,
                        borderSkipped: false
                    },
                    {
                        label: 'Addressed Complaints',
                        data: cmeResolvedData,
                        backgroundColor: thresholdColors(cmeStatus),
                        borderRadius: 4,
                        borderSkipped: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                // §13 (A): keep the top label from being clipped.
                layout: {
                    padding: { top: 12 }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            font: {
                                size: 11,
                                weight: 'bold',
                                family: 'Arial, sans-serif'
                            },
                            padding: 15
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 10,
                        titleFont: {
                            size: 14
                        },
                        bodyFont: {
                            size: 12
                        },
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                const val = context.parsed.y !== null ? context.parsed.y : context.raw;
                                label += val;
                                if (context.datasetIndex === 1) {
                                    const total = context.chart.data.datasets[0]?.data?.[context.dataIndex] || 0;
                                    if (total > 0 && val > 0) {
                                        const pct = ((val / total) * 100).toFixed(1).replace(/\.0$/, '');
                                        label += ' (' + pct + '%)';
                                    }
                                }
                                return label;
                            }
                        }
                    },
                    datalabels: {
                        // §13 (A): one clean label per bar (no stacked value+percentage).
                        // Hide labels entirely on dense charts (e.g. 14 GEs) so they
                        // cannot collide; the tooltip still shows every value.
                        display: function(context) {
                            return (context.chart.data.labels || []).length <= 6;
                        },
                        clamp: true,
                        anchor: 'end',
                        align: 'top',
                        offset: 2,
                        textAlign: 'center',
                        color: function(context) {
                            return context.dataset.backgroundColor;
                        },
                        font: {
                            weight: 'bold',
                            size: 9
                        },
                        formatter: function(value, context) {
                            if (!value) {
                                return '';
                            }
                            // Show % only on the Addressed (second) bar.
                            if (context.datasetIndex === 1) {
                                const total = context.chart.data.datasets[0]?.data?.[context.dataIndex] || 0;
                                if (total > 0) {
                                    const pct = ((value / total) * 100).toFixed(1).replace(/\.0$/, '');
                                    return value + ' (' + pct + '%)';
                                }
                            }
                            return value;
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            maxRotation: 45,
                            minRotation: 0,
                            autoSkip: true,
                            autoSkipPadding: 8,
                            font: {
                                size: 10,
                                weight: 'bold',
                                family: 'Arial, sans-serif'
                            },
                            color: '#1f2937'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grace: '18%',
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            font: {
                                size: 11
                            },
                            precision: 0
                        }
                    }
                }
            }
        });

        startRedBarBlink(cmeComplaintsChart, 1);
        applyComplaintChartWidth('cmeChartInner', cmeLabels.length);

        // GE Complaints Chart (twin of the CMES bar chart)
        const geLabels = @json($geGraphLabels ?? []);
        const geData = @json($geGraphData ?? []);
        const geResolvedData = @json($geResolvedData ?? []);
        const geStatus = @json($geStatus ?? []);

        const ctxGe = document.getElementById('geComplaintsChart').getContext('2d');
        const geComplaintsChart = new Chart(ctxGe, {
            type: 'bar',
            data: {
                labels: geLabels,
                datasets: [
                    {
                        label: 'Total Complaints',
                        data: geData,
                        backgroundColor: '#8b5cf6', // Violet
                        borderRadius: 4,
                        borderSkipped: false
                    },
                    {
                        label: 'Addressed Complaints',
                        data: geResolvedData,
                        backgroundColor: thresholdColors(geStatus),
                        borderRadius: 4,
                        borderSkipped: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                // §13 (A): keep the top label from being clipped.
                layout: {
                    padding: { top: 12 }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            font: {
                                size: 11,
                                weight: 'bold',
                                family: 'Arial, sans-serif'
                            },
                            padding: 15
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 10,
                        titleFont: {
                            size: 14
                        },
                        bodyFont: {
                            size: 12
                        },
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                const val = context.parsed.y !== null ? context.parsed.y : context.raw;
                                label += val;
                                if (context.datasetIndex === 1) {
                                    const total = context.chart.data.datasets[0]?.data?.[context.dataIndex] || 0;
                                    if (total > 0 && val > 0) {
                                        const pct = ((val / total) * 100).toFixed(1).replace(/\.0$/, '');
                                        label += ' (' + pct + '%)';
                                    }
                                }
                                return label;
                            }
                        }
                    },
                    datalabels: {
                        // §13 (A): one clean label per bar (no stacked value+percentage).
                        // Hide labels entirely on dense charts (e.g. 14 GEs) so they
                        // cannot collide; the tooltip still shows every value.
                        display: function(context) {
                            return (context.chart.data.labels || []).length <= 6;
                        },
                        clamp: true,
                        anchor: 'end',
                        align: 'top',
                        offset: 2,
                        textAlign: 'center',
                        color: function(context) {
                            return context.dataset.backgroundColor;
                        },
                        font: {
                            weight: 'bold',
                            size: 9
                        },
                        formatter: function(value, context) {
                            if (!value) {
                                return '';
                            }
                            // Show % only on the Addressed (second) bar.
                            if (context.datasetIndex === 1) {
                                const total = context.chart.data.datasets[0]?.data?.[context.dataIndex] || 0;
                                if (total > 0) {
                                    const pct = ((value / total) * 100).toFixed(1).replace(/\.0$/, '');
                                    return value + ' (' + pct + '%)';
                                }
                            }
                            return value;
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            maxRotation: 45,
                            minRotation: 0,
                            autoSkip: true,
                            autoSkipPadding: 8,
                            font: {
                                size: 10,
                                weight: 'bold',
                                family: 'Arial, sans-serif'
                            },
                            color: '#1f2937'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grace: '18%',
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            font: {
                                size: 11
                            },
                            precision: 0
                        }
                    }
                }
            }
        });

        startRedBarBlink(geComplaintsChart, 1);
        applyComplaintChartWidth('geChartInner', geLabels.length);

        // Employee Performance Chart (Overlaid Bar)
        const empLabels = @json($empGraphLabels ?? []);
        let empTotalData = @json($empGraphTotal ?? []);
        let empResolvedData = @json($empGraphResolved ?? []);

        const ctxEmp = document.getElementById('employeePerformanceChart').getContext('2d');
        window.employeePerformanceChart = new Chart(ctxEmp, {
            type: 'bar',
            data: {
                labels: empLabels,
                datasets: [
                    {
                        label: 'Total Complaints',
                        data: empTotalData,
                        backgroundColor: '#3b82f6', // Blue
                        borderRadius: 4,
                        barPercentage: 0.6,
                        categoryPercentage: 0.8,
                        order: 2 // Draw first (behind)
                    },
                    {
                        label: 'Addressed Complaints',
                        data: empResolvedData,
                        backgroundColor: '#22c55e', // Green (Foreground)
                        borderRadius: 4,
                        barPercentage: 0.6,
                        categoryPercentage: 0.8,
                        order: 1 // Draw second (on top)
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            font: {
                                size: 11
                            }
                        }
                    },
                    datalabels: {
                        anchor: 'end',
                        align: function(context) {
                            return context.datasetIndex === 0 ? 'top' : 'bottom';
                        },
                        offset: function(context) {
                             return context.datasetIndex === 0 ? 5 : 0;
                        },
                        color: function(context) {
                            return context.datasetIndex === 0 ? context.dataset.backgroundColor : '#fff';
                        },
                        font: {
                            weight: 'bold',
                            size: 11
                        },
                        formatter: function(value) {
                            return value > 0 ? value : '';
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: true, // Stacked true is needed for overlaying bars on same category index
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 11
                            }
                        }
                    },
                    y: {
                        stacked: false, // Y-axis NOT stacked, so they start from 0
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            precision: 0,
                            font: {
                                size: 11
                            }
                        }
                    }
                }
            }
        });

        // Least Assigned Employees Chart (Bottom 10)
        const empLeastLabels = @json($empLeastGraphLabels ?? []);
        let empLeastTotalData = @json($empLeastGraphTotal ?? []);
        let empLeastResolvedData = @json($empLeastGraphResolved ?? []);

        // Demo fallback: render sample bars when there is no real (non-zero) data
        // so the chart's functionality is visible. Real values always take precedence.
        (function applyEmpLeastDemoData() {
            const hasRealData = (empLeastTotalData || []).some(function (v) {
                return Number(v) > 0;
            });
            if (hasRealData) return;

            const demoLabels = [
                'Ali Raza', 'Bilal Raza', 'Faisal Raza', 'Imran Raza',
                'Naveed Raza', 'Shahid Raza', 'Tanveer Raza', 'Usman Raza',
                'Kamran Raza', 'Zeeshan Raza'
            ];
            const demoTotal    = [3, 5, 2, 7, 4, 6, 1, 8, 3, 5];
            const demoResolved = [2, 4, 1, 5, 3, 4, 1, 6, 2, 4];

            if (!empLeastLabels || empLeastLabels.length === 0) {
                empLeastLabels.push.apply(empLeastLabels, demoLabels);
            }
            const n = empLeastLabels.length;
            empLeastTotalData = demoTotal.slice(0, n);
            empLeastResolvedData = demoResolved.slice(0, n);
        })();

        const ctxEmpLeast = document.getElementById('employeeLeastAssignedChart').getContext('2d');
        window.employeeLeastAssignedChart = new Chart(ctxEmpLeast, {
            type: 'bar',
            data: {
                labels: empLeastLabels,
                datasets: [
                    {
                        label: 'Total Complaints',
                        data: empLeastTotalData,
                        backgroundColor: '#f97316', // Orange (different from main employee chart)
                        borderRadius: 4,
                        barPercentage: 0.6,
                        categoryPercentage: 0.8,
                        order: 2 // Draw first (behind)
                    },
                    {
                        label: 'Addressed Complaints',
                        data: empLeastResolvedData,
                        backgroundColor: '#8b5cf6', // Purple (different from main employee chart)
                        borderRadius: 4,
                        barPercentage: 0.6,
                        categoryPercentage: 0.8,
                        order: 1 // Draw second (on top)
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            font: {
                                size: 11
                            }
                        }
                    },
                    datalabels: {
                        anchor: 'end',
                        align: function(context) {
                            return context.datasetIndex === 0 ? 'top' : 'bottom';
                        },
                        offset: function(context) {
                             return context.datasetIndex === 0 ? 5 : 0;
                        },
                        color: function(context) {
                            return context.datasetIndex === 0 ? context.dataset.backgroundColor : '#fff';
                        },
                        font: {
                            weight: 'bold',
                            size: 11
                        },
                        formatter: function(value) {
                            return value > 0 ? value : '';
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 11
                            }
                        }
                    },
                    y: {
                        stacked: false,
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            precision: 0,
                            font: {
                                size: 11
                            }
                        }
                    }
                }
            },
            plugins: [{
                id: 'redFlagPlugin',
                afterDatasetsDraw: function(chart) {
                    const ctx = chart.ctx;
                    const xAxis = chart.scales.x;
                    const yAxis = chart.scales.y;
                    
                    // Draw red flag for employees with zero assignments
                    empLeastTotalData.forEach((value, index) => {
                        if (value === 0) {
                            const x = xAxis.getPixelForValue(index);
                            const y = yAxis.getPixelForValue(0) - 40; // Position above the x-axis
                            
                            ctx.save();
                            ctx.font = '30px Arial'; // Large size
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'middle';
                            ctx.fillText('🚩', x, y);
                            ctx.restore();
                        }
                    });
                }
            }]
        });


        // Complaints by Status Chart (Donut Chart) - Using same colors as admin side
        const statusMap = {
            'unaddressed': { label: 'Unaddressed', color: '#f59e0b' }, // Amber
            'unassigned': { label: 'Unassigned', color: '#334155' }, // Slate
            'in_progress': { label: 'In Progress', color: '#ec5454' }, // Red
            'resolved': { label: 'Addressed', color: '#64748b' }, // Grey
            'maintenance_performa': { label: 'Maintenance Performa', color: '#7c3aed' }, // Purple
            'work_performa': { label: 'Maintenance Performa', color: '#7c3aed' }, // Purple (defensive)
            'maint_performa': { label: 'Maintenance Performa', color: '#7c3aed' }, // Purple (defensive)
            'assigned': { label: 'In Progress', color: '#ec5454' }, // Red (defensive)
            'product_na': { label: 'Store N/A', color: '#f97316' }, // Orange
            'un_authorized': { label: 'Unauthorized', color: '#ec4899' }, // Pink
            'door_lock': { label: 'Door Lock', color: '#000000' } // Black
        };

        const STATUS_FALLBACK_COLOR = '#64748b';

        function statusLabelForKey(key) {
            if (statusMap[key] && statusMap[key].label) {
                return statusMap[key].label;
            }
            // Fallback: format the key nicely
            return String(key).replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
        }

        function statusColorForKey(key) {
            if (statusMap[key] && statusMap[key].color) {
                return statusMap[key].color;
            }
            // Default color from admin side if status not found
            return STATUS_FALLBACK_COLOR;
        }

        // Statuses hidden from the circular "Complaints by Status" graph only.
        // Work Performa (renamed to Maintenance Performa) must not appear here.
        const DONUT_HIDDEN_STATUSES = {
            work_performa: true,
            maint_performa: true,
            maintenance_performa: true
        };

        // One ordered source of truth so labels, values and colours can never desync.
        function buildStatusRows(byStatus) {
            return Object.keys(byStatus || {})
                .filter(key => !DONUT_HIDDEN_STATUSES[key])
                .map(key => ({
                    key: key,
                    label: statusLabelForKey(key),
                    value: Number(byStatus[key]) || 0,
                    color: statusColorForKey(key)
                }))
                .filter(row => row.value > 0);
        }

        const initialStatusRows = buildStatusRows(complaintsByStatus);
        const statusLabels = initialStatusRows.map(row => row.label);
        const statusData = initialStatusRows.map(row => row.value);
        const statusColors = initialStatusRows.map(row => row.color);

        const ctx3 = document.getElementById('complaintsByStatusChart').getContext('2d');

        // Calculate total from the same ordered rows so the centre total always matches the slices
        const totalComplaints = statusData.reduce((a, b) => Number(a) + Number(b), 0);

        // Center text plugin for Chart.js
        const centerTextPlugin = {
            id: 'centerText',
            beforeDraw: function(chart) {
                const ctx = chart.ctx;
                const centerX = chart.chartArea.left + (chart.chartArea.right - chart.chartArea.left) / 2;
                const centerY = chart.chartArea.top + (chart.chartArea.bottom - chart.chartArea.top) / 2;

                ctx.save();
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';

                // Helper function for formatting numbers (1k, 1.55k, etc.)
                const formatNumber = (num) => {
                    const value = Number(num) || 0;
                    if (value >= 1000) {
                        return (value / 1000).toFixed(2) + 'k';
                    }
                    return value;
                };

                // Get current chart data
                const currentLabels = chart.data.labels || [];
                const currentData = chart.data.datasets[0]?.data || [];
                const currentColors = chart.data.datasets[0]?.backgroundColor || [];
                const currentTotal = currentData.reduce((a, b) => Number(a) + Number(b), 0);

                // Check if status filter is active
                const statusFilter = document.getElementById('filterStatus')?.value;
                const isStatusFiltered = statusFilter && statusFilter !== 'all';

                // Get hovered segment (same source as the tooltip: options.hover/options.interaction)
                const activeElements = chart.getActiveElements();
                const activeIndex = activeElements.length > 0 ? activeElements[0].index : -1;
                if (activeIndex >= 0 && activeIndex < currentData.length) {
                    const value = Number(currentData[activeIndex]) || 0;
                    const label = currentLabels[activeIndex] || '';

                    // Show status name
                    ctx.font = 'bold 14px Arial';
                    ctx.fillStyle = '#1f2937';
                    ctx.fillText(label, centerX, centerY - 10);

                    // Show total complaints count only (no percentage)
                    ctx.font = 'bold 20px Arial';
                    ctx.fillStyle = currentColors[activeIndex] || '#3b82f6';
                    ctx.fillText(formatNumber(value), centerX, centerY + 15);

                    // Show label
                    ctx.font = '12px Arial';
                    ctx.fillStyle = '#6b7280';
                    ctx.fillText('Complaints', centerX, centerY + 35);
                } else if (isStatusFiltered) {
                    // Show filtered status when status filter is active
                    // Find the status in the chart data
                    let filteredIndex = -1;
                    let filteredValue = 0;
                    let filteredLabel = '';
                    let filteredColor = '#3b82f6';

                    // Get the expected label for the filtered status
                    const expectedLabel = statusMap[statusFilter]?.label;

                    // Find matching status in chart data
                    for (let i = 0; i < currentLabels.length; i++) {
                        const label = currentLabels[i];
                        // Match by label (case insensitive)
                        if (expectedLabel && label.toLowerCase() === expectedLabel.toLowerCase()) {
                            filteredIndex = i;
                            filteredValue = currentData[i];
                            filteredLabel = label;
                            filteredColor = currentColors[i] || statusMap[statusFilter]?.color || '#3b82f6';
                            break;
                        }
                    }

                    // If not found by label, try to find by status key in the original data
                    if (filteredIndex === -1 && complaintsByStatus && complaintsByStatus[statusFilter] !== undefined) {
                        // Find the index in the current chart data that corresponds to this status
                        const statusKeys = Object.keys(complaintsByStatus);
                        const statusIndex = statusKeys.indexOf(statusFilter);
                        if (statusIndex !== -1 && statusIndex < currentData.length) {
                            filteredIndex = statusIndex;
                            filteredValue = currentData[statusIndex];
                            filteredLabel = currentLabels[statusIndex] || expectedLabel || statusFilter;
                            filteredColor = currentColors[statusIndex] || statusMap[statusFilter]?.color || '#3b82f6';
                        }
                    }

                    if (filteredIndex !== -1 && filteredValue !== undefined) {
                        // Show filtered status name
                        ctx.font = 'bold 14px Arial';
                        ctx.fillStyle = '#1f2937';
                        ctx.fillText(filteredLabel, centerX, centerY - 10);

                        // Show filtered status count
                        ctx.font = 'bold 20px Arial';
                        ctx.fillStyle = filteredColor;
                        ctx.fillText(formatNumber(filteredValue), centerX, centerY + 15);

                        // Show label
                        ctx.font = '12px Arial';
                        ctx.fillStyle = '#6b7280';
                        ctx.fillText('Complaints', centerX, centerY + 35);
                    } else {
                        // Fallback to total if filtered status not found
                        ctx.font = 'bold 14px Arial';
                        ctx.fillStyle = '#1f2937';
                        ctx.fillText('Total', centerX, centerY - 10);

                        ctx.font = 'bold 20px Arial';
                        ctx.fillStyle = '#3b82f6';
                        ctx.fillText(formatNumber(currentTotal), centerX, centerY + 15);

                        ctx.font = '12px Arial';
                        ctx.fillStyle = '#6b7280';
                        ctx.fillText('Complaints', centerX, centerY + 35);
                    }
                } else {
                    // Show total when not hovering - smaller but bold and clear
                    ctx.font = 'bold 13px Arial';
                    ctx.fillStyle = '#1f2937';
                    ctx.fillText('Total', centerX, centerY - 12);

                    ctx.font = 'bold 18px Arial';
                    ctx.fillStyle = '#2563eb';
                    ctx.fillText(formatNumber(currentTotal), centerX, centerY + 8);

                    ctx.font = 'bold 11px Arial';
                    ctx.fillStyle = '#475569';
                    // ctx.fillText('Complaints', centerX, centerY + 28);
                }
                ctx.restore();
            }
        };

        window.complaintsByStatusChart = new Chart(ctx3, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    label: 'Complaints',
                    data: statusData,
                    backgroundColor: statusColors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                // Doughnut hit-testing: 'index' defaults to axis 'x', which on a
                // radial chart picks the slice whose midpoint X is closest to the
                // cursor instead of the slice under the cursor. 'nearest' + axis
                // 'xy' + intersect hits the actual arc, and empty holes/outside
                // correctly select nothing.
                interaction: {
                    mode: 'nearest',
                    intersect: true,
                    axis: 'xy'
                },
                hover: {
                    mode: 'nearest',
                    intersect: true,
                    axis: 'xy'
                },
                animation: {
                    animateRotate: true,
                    animateScale: false
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            font: {
                                size: window.innerWidth < 1280 ? 9 : 12,
                                weight: 'bold',
                                family: 'Arial, sans-serif'
                            },
                            padding: window.innerWidth < 1280 ? 5 : 10,
                            usePointStyle: true,
                            color: '#1f2937'
                        }
                    },
                    tooltip: {
                        enabled: true,
                        // Keep the tooltip on exactly the same interaction path as
                        // the hover state used by the centre-text plugin.
                        mode: 'nearest',
                        intersect: true,
                        backgroundColor: '#0f172a',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff',
                        footerColor: '#ffffff',
                        padding: 10,
                        titleFont: {
                            size: 12,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 11
                        },
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = Number(context.parsed) || 0;
                                const total = (context.dataset.data || []).reduce((a, b) => Number(a) + Number(b), 0);
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : '0.0';
                                return (label ? label + ': ' : '') + value.toLocaleString() + ' (' + percentage + '%)';
                            }
                        }
                    },
                    datalabels: {
                        display: false
                    }
                }
            },
            plugins: [centerTextPlugin]
        });

        // Chart.js re-renders when the active slice changes (and clears it on
        // mouseout), so the centre-text plugin needs no manual mousemove updates.
        // Keeping it event-driven avoids flicker and a full redraw per pixel.



        // --- Multiselect Checkbox Dropdown Helper Functions ---
        function updateFeDropdownButtonText(buttonId, checkboxName, defaultText) {
            const btn = document.getElementById(buttonId);
            if (!btn) return;
            const checked = document.querySelectorAll('input[name="' + checkboxName + '"]:checked');
            if (checked.length === 0) {
                btn.textContent = defaultText;
            } else if (checked.length === 1) {
                const label = checked[0].closest('.form-check')?.querySelector('.form-check-label');
                btn.textContent = label ? label.textContent.trim() : '1 Selected';
            } else {
                btn.textContent = checked.length + ' Selected';
            }
        }

        function handleFeCmesCheckboxChange() {
            const checkedCmes = Array.from(document.querySelectorAll('.cmes-checkbox:checked')).map(cb => cb.value);
            const cityItems = document.querySelectorAll('#cityDropdownList .city-item');
            cityItems.forEach(item => {
                const cmeId = item.getAttribute('data-cme-id');
                if (checkedCmes.length === 0 || checkedCmes.includes(cmeId)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                    const cb = item.querySelector('.city-checkbox');
                    if (cb && cb.checked) {
                        cb.checked = false;
                        cb.dispatchEvent(new Event('change'));
                    }
                }
            });
            updateFeDropdownButtonText('cityDropdownBtn', 'city_id[]', 'Select GE');
            handleFeCityCheckboxChange();
        }

        function handleFeCityCheckboxChange() {
            const checkedCities = Array.from(document.querySelectorAll('.city-checkbox:checked')).map(cb => cb.value);
            const visibleCityIds = Array.from(document.querySelectorAll('#cityDropdownList .city-item'))
                .filter(item => item.style.display !== 'none')
                .map(item => item.querySelector('.city-checkbox').value);

            const sectorItems = document.querySelectorAll('#sectorDropdownList .sector-item');
            sectorItems.forEach(item => {
                const cityId = item.getAttribute('data-city-id');
                const isVisible = checkedCities.length > 0 
                    ? checkedCities.includes(cityId)
                    : visibleCityIds.includes(cityId);

                if (isVisible) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                    const cb = item.querySelector('.sector-checkbox');
                    if (cb && cb.checked) {
                        cb.checked = false;
                        cb.dispatchEvent(new Event('change'));
                    }
                }
            });
            updateFeDropdownButtonText('sectorDropdownBtn', 'sector_id[]', 'Select GE Nodes');
        }

        function handleFeCategoryCheckboxChange() {
            const checkedCategoryIds = Array.from(document.querySelectorAll('.category-checkbox:checked'))
                .map(cb => String(cb.getAttribute('data-category-id') || '').trim());
            const checkedCategoryNames = Array.from(document.querySelectorAll('.category-checkbox:checked'))
                .map(cb => String(cb.value || '').trim());

            const hasCategorySelection = checkedCategoryIds.length > 0;
            const subCatItems = document.querySelectorAll('#subCategoryDropdownList .subcategory-item');
            let visibleCount = 0;
            
            subCatItems.forEach(item => {
                const catId = String(item.getAttribute('data-category-id') || '').trim();
                const catName = String(item.getAttribute('data-category-name') || '').trim();

                const isVisible = !hasCategorySelection 
                    || (catId && checkedCategoryIds.includes(catId)) 
                    || (catName && checkedCategoryNames.includes(catName));
                
                if (isVisible) {
                    item.style.display = 'block';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                    const cb = item.querySelector('.subcategory-checkbox');
                    if (cb && cb.checked) {
                        cb.checked = false;
                    }
                }
            });

            const noMsg = document.querySelector('#subCategoryDropdownList .no-subcat-msg');
            if (noMsg) {
                noMsg.style.display = (visibleCount === 0) ? 'block' : 'none';
            }

            updateFeDropdownButtonText('subCategoryDropdownBtn', 'sub_category_id[]', 'Select Sub Category');
        }

        window.handleFeCategoryCheckboxChange = handleFeCategoryCheckboxChange;

        // Initialize dropdown button texts and cascading on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateFeDropdownButtonText('cmesDropdownBtn', 'cmes_id[]', 'Select CMES');
            updateFeDropdownButtonText('cityDropdownBtn', 'city_id[]', 'Select GE');
            updateFeDropdownButtonText('sectorDropdownBtn', 'sector_id[]', 'Select GE Nodes');
            updateFeDropdownButtonText('categoryDropdownBtn', 'category[]', 'Select Category');
            updateFeDropdownButtonText('subCategoryDropdownBtn', 'sub_category_id[]', 'Select Sub Category');
            handleFeCmesCheckboxChange();
            handleFeCityCheckboxChange();
            handleFeCategoryCheckboxChange();

            // Auto-apply filters when a dropdown is closed
            document.querySelectorAll('.filter-dropdown-wrapper').forEach(dropdownEl => {
                dropdownEl.addEventListener('hidden.bs.dropdown', function () {
                    applyFilters();
                });
            });
        });

        // Filter functionality
        const resetBtn = document.getElementById('resetFilters');

        // Handle Date Range changes specifically
        const filterDateRange = document.getElementById('filterDateRange');
        const customDateRangeContainer = document.getElementById('customDateRangeContainer');
        const applyCustomDateBtn = document.getElementById('applyCustomDate');

        if (filterDateRange) {
            filterDateRange.addEventListener('change', function() {
                if (this.value === 'custom') {
                    if (customDateRangeContainer) customDateRangeContainer.style.display = 'flex';
                } else {
                    if (customDateRangeContainer) customDateRangeContainer.style.display = 'none';
                    applyFilters();
                }
            });

            // Check initial state on page load
            if (filterDateRange.value === 'custom') {
                if (customDateRangeContainer) customDateRangeContainer.style.display = 'flex';
            }
        }

        // Handle Custom Date Apply
        if (applyCustomDateBtn) {
            applyCustomDateBtn.addEventListener('click', function() {
                const startDate = document.getElementById('startDate').value;
                const endDate = document.getElementById('endDate').value;
                
                if (!startDate || !endDate) {
                    alert('Please select both Start and End dates.');
                    return;
                }
                
                applyFilters();
            });
        }

        // Export cmeColorMap for JavaScript use
        const cmeColorMap = @json($cmeColorMap ?? []);

        // Reset filters
        resetBtn.addEventListener('click', function() {
            window.location.href = '{{ route("frontend.dashboard") }}';
        });

        function applyFilters() {
            const params = new URLSearchParams();

            // Append multiple values for cmes_id
            document.querySelectorAll('.cmes-checkbox:checked').forEach(cb => {
                params.append('cmes_id[]', cb.value);
            });

            // Append multiple values for city_id
            document.querySelectorAll('.city-checkbox:checked').forEach(cb => {
                params.append('city_id[]', cb.value);
            });

            // Append multiple values for sector_id
            document.querySelectorAll('.sector-checkbox:checked').forEach(cb => {
                params.append('sector_id[]', cb.value);
            });

            // Append multiple values for category
            document.querySelectorAll('.category-checkbox:checked').forEach(cb => {
                params.append('category[]', cb.value);
            });

            // Append multiple values for sub_category_id
            document.querySelectorAll('.subcategory-checkbox:checked').forEach(cb => {
                params.append('sub_category_id[]', cb.value);
            });

            const dateRange = document.getElementById('filterDateRange') ? document.getElementById('filterDateRange').value : null;
            const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : null;
            const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : null;

            if (dateRange) {
                params.append('date_range', dateRange);
                if (dateRange === 'custom' && startDate && endDate) {
                    params.append('start_date', startDate);
                    params.append('end_date', endDate);
                }
            }

            // Show loading state
            const statBoxes = document.querySelectorAll('[id^="stat-"]');
            statBoxes.forEach(box => {
                box.textContent = '...';
            });

            // Fetch data via AJAX
            fetch('{{ route("frontend.dashboard") }}?' + params.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                }
            })
            .then(response => {
                // Check if response is JSON
                const contentType = response.headers.get("content-type");
                if (contentType && contentType.includes("application/json")) {
                    return response.json();
                } else {
                    // If not JSON, stop and don't reload
                    console.warn('Response is not JSON, stopping filter update');
                    return null;
                }
            })
            .then(data => {
                    if (data && data.stats) {
                        // Update stats boxes and local serverStats copy
                        serverStats = data.stats;
                        updateStats(data.stats);

                    // Update charts
                    updateCharts(data);

                    // Update complaints dataset for table
                    if (data.dashboardComplaints) {
                        dashboardComplaints = data.dashboardComplaints;
                        if (complaintsTableSection && !complaintsTableSection.classList.contains('hidden')) {
                            renderComplaintsTable(activeStatusKey || 'all', complaintsTableSection.dataset.activeTitle || 'Complaints', false, currentPage);
                        }
                    }

                    // Update URL without reload
                    window.history.pushState({}, '', '{{ route("frontend.dashboard") }}?' + params.toString());
                    
                    // Update View All link for products
                    const viewAllProductsLink = document.getElementById('viewAllProductsLink');
                    if (viewAllProductsLink) {
                        const linkParams = new URLSearchParams();
                        document.querySelectorAll('.cmes-checkbox:checked').forEach(cb => linkParams.append('cmes_id[]', cb.value));
                        document.querySelectorAll('.city-checkbox:checked').forEach(cb => linkParams.append('city_id[]', cb.value));
                        document.querySelectorAll('.sector-checkbox:checked').forEach(cb => linkParams.append('sector_id[]', cb.value));
                        const dateRange = document.getElementById('filterDateRange') ? document.getElementById('filterDateRange').value : null;
                        if (dateRange) linkParams.append('date_range', dateRange);
                        if (dateRange === 'custom') {
                            const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : null;
                            const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : null;
                            if (startDate && endDate) {
                                linkParams.append('start_date', startDate);
                                linkParams.append('end_date', endDate);
                            }
                        }
                        
                        viewAllProductsLink.href = '{{ route("frontend.stock.all") }}?' + linkParams.toString();
                    }

                    // Update Stock Consumption Table
                    if (data.stockConsumptionData && data.monthLabels) {
                        renderStockTable(data.stockConsumptionData, data.monthLabels);
                    }

                    // Update CME Table
                    if (data.cmeTableHtml) {
                        const cmeTableContainer = document.getElementById('cmeTableContainer');
                        if (cmeTableContainer) {
                            cmeTableContainer.innerHTML = data.cmeTableHtml;
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Error fetching data:', error);
                // Don't auto-reload on error, just log it
            });
        }

        function renderStockTable(stockData, monthLabels) {
            const tableBody = document.querySelector('#stockConsumptionTable tbody');
            const tableFoot = document.querySelector('#stockConsumptionTable tfoot');
            if (!tableBody || !tableFoot) return;

            let html = '';
            let rowIndex = 0;
            
            const stockMonthTotalsReceived = {};
            const stockMonthTotalsReceivedTop10 = {};
            monthLabels.forEach(m => {
                stockMonthTotalsReceived[m] = 0;
                stockMonthTotalsReceivedTop10[m] = 0;
            });

            let grandTotalReceived = 0;
            let top10TotalReceived = 0;
            let grandTotalUsed = 0;
            let top10TotalUsed = 0;
            let grandBalance = 0;
            let top10Balance = 0;

            for (const [itemName, data] of Object.entries(stockData)) {
                rowIndex++;
                grandTotalReceived += Number(data.total_received || 0);
                grandTotalUsed += Number(data.total_used || 0);
                grandBalance += Number(data.current_stock || 0);

                if (rowIndex <= 10) {
                    top10TotalReceived += Number(data.total_received || 0);
                    top10TotalUsed += Number(data.total_used || 0);
                    top10Balance += Number(data.current_stock || 0);
                }

                const rowClass = rowIndex > 10 ? 'no-print-row' : '';
                
                html += `<tr class="hover:bg-blue-50 ${rowClass}">
                    <td class="px-2 py-1 whitespace-nowrap text-sm font-medium text-gray-900 border-r border-gray-200 sticky left-0 bg-white z-10">
                        ${itemName}
                    </td>`;

                monthLabels.forEach(month => {
                    const receivedQty = Number(data.monthly_received_data[month] || 0);
                    stockMonthTotalsReceived[month] += receivedQty;
                    if (rowIndex <= 10) {
                        stockMonthTotalsReceivedTop10[month] += receivedQty;
                    }
                    html += `<td class="px-4 py-1 whitespace-nowrap text-sm text-center text-blue-600 font-semibold border-r border-gray-200" style="background-color: #eff6ff;">
                        ${receivedQty > 0 ? receivedQty : '-'}
                    </td>`;
                });

                html += `<td class="px-4 py-1 whitespace-nowrap text-sm text-center font-bold text-gray-700 border-r border-gray-200">
                        ${data.total_received}
                    </td>
                    <td class="px-4 py-1 whitespace-nowrap text-sm text-center font-bold text-red-600 border-r border-gray-200">
                        ${data.total_used}
                    </td>
                    <td class="px-4 py-1 whitespace-nowrap text-sm text-center font-bold text-green-600">
                        ${data.current_stock}
                    </td>
                </tr>`;
            }

            tableBody.innerHTML = html;

            // Update footer
            let footHtml = `<tr class="border-t-2 border-gray-400 no-print">
                <td class="px-2 py-4 whitespace-nowrap text-sm text-gray-900 border-r border-gray-200 sticky left-0 bg-gray-100 z-10">
                    Total (Top 10)
                </td>`;
            
            monthLabels.forEach(month => {
                footHtml += `<td class="px-4 py-4 whitespace-nowrap text-sm text-center text-blue-600 border-r border-gray-200">
                    ${stockMonthTotalsReceivedTop10[month]}
                </td>`;
            });

            footHtml += `<td class="px-4 py-4 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">${top10TotalReceived}</td>
                <td class="px-4 py-4 whitespace-nowrap text-sm text-center text-red-600 border-r border-gray-200">${top10TotalUsed}</td>
                <td class="px-4 py-4 whitespace-nowrap text-sm text-center text-green-600">${top10Balance}</td>
            </tr>
            <tr class="border-t-2 border-gray-400 no-print-row">
                <td class="px-2 py-4 whitespace-nowrap text-sm text-gray-900 border-r border-gray-200 sticky left-0 bg-gray-100 z-10">
                    Grand Total
                </td>`;

            monthLabels.forEach(month => {
                footHtml += `<td class="px-4 py-4 whitespace-nowrap text-sm text-center text-blue-600 border-r border-gray-200">
                    ${stockMonthTotalsReceived[month]}
                </td>`;
            });

            footHtml += `<td class="px-4 py-4 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">${grandTotalReceived}</td>
                <td class="px-4 py-4 whitespace-nowrap text-sm text-center text-red-600 border-r border-gray-200">${grandTotalUsed}</td>
                <td class="px-4 py-4 whitespace-nowrap text-sm text-center text-green-600">${grandBalance}</td>
            </tr>`;

            tableFoot.innerHTML = footHtml;
        }

        function updateStats(stats) {
            // Update all stat boxes with correct IDs from the blade template
            if (stats.total_complaints !== undefined) {
                const el = document.getElementById('stat-total-complaints');
                if (el) el.textContent = stats.total_complaints;
            }
            if (stats.addressed !== undefined) {
                const el = document.getElementById('stat-addressed');
                if (el) el.textContent = stats.addressed;
            }
            // Balance card = Total - Addressed (client spec)
            const balancedCountVal = (stats.balanced_count !== undefined)
                ? Number(stats.balanced_count)
                : Math.max((Number(stats.total_complaints) || 0) - (Number(stats.addressed) || 0), 0);
            const balancedCountEl = document.getElementById('stat-balanced-count');
            if (balancedCountEl) balancedCountEl.textContent = balancedCountVal;
            if (stats.unassigned !== undefined) {
                const el = document.getElementById('stat-unassigned');
                if (el) el.textContent = stats.unassigned;
            }
            if (stats.in_progress !== undefined) {
                const el = document.getElementById('stat-in-progress');
                if (el) el.textContent = stats.in_progress;
            }
            const maintValue = (stats.maintenance_performa !== undefined)
                ? stats.maintenance_performa
                : ((Number(stats.work_performa) || 0) + (Number(stats.maint_performa) || 0));
            const maintEl = document.getElementById('stat-maintenance-performa');
            if (maintEl && (stats.maintenance_performa !== undefined || stats.work_performa !== undefined || stats.maint_performa !== undefined)) {
                maintEl.textContent = maintValue;
            }
            if (stats.un_authorized !== undefined) {
                const el = document.getElementById('stat-un-authorized');
                if (el) el.textContent = stats.un_authorized;
            }
            if (stats.product !== undefined) {
                const el = document.getElementById('stat-product');
                if (el) el.textContent = stats.product;
            }
            if (stats.door_lock !== undefined) {
                const el = document.getElementById('stat-door-lock');
                if (el) el.textContent = stats.door_lock;
            }

            // Update Resolution Rate (green >= 85%, red below) — exact DWEC colors
            if (stats.resolution_rate !== undefined) {
                const rate = Number(stats.resolution_rate) || 0;
                const el = document.getElementById('stat-resolution-rate');
                if (el) {
                    el.textContent = rate.toFixed(1) + '%';
                    const card = el.closest('.stat-resolution-card');
                    if (card) card.style.background = rate >= 85 ? '#00DC00' : '#B80000';
                }
            }

            // Update Balanced Check badge (client rule + §13 D frontend-only fix):
            // Base sum = Unassigned + In Progress + Maintenance Performa + Store N/A
            // + Unauthorized + Door Lock. Add Unaddressed so the badge can match
            // Balance count (Total - Addressed), which also contains status 0.
            const balancedBase = (stats.balanced_sum !== undefined) ? Number(stats.balanced_sum) : (
                (Number(stats.unassigned) || 0) +
                (Number(stats.in_progress) || 0) +
                (Number(maintValue) || 0) +
                (Number(stats.product) || 0) +
                (Number(stats.un_authorized) || 0) +
                (Number(stats.door_lock) || 0)
            );
            const balancedSum = balancedBase + (Number(stats.unaddressed) || 0);
            const balancedCount = (stats.balanced_count !== undefined)
                ? Number(stats.balanced_count)
                : Math.max((Number(stats.total_complaints) || 0) - (Number(stats.addressed) || 0), 0);
            const isBalanced = balancedSum === balancedCount;
            const box = document.getElementById('balanced-check');
            const label = document.getElementById('balanced-label');
            const summary = document.getElementById('balanced-summary');
            if (box) {
                const color = isBalanced ? '#00DC00' : '#FF0000';
                box.style.background = color;
                box.style.border = '1px solid ' + color;
            }
            if (label) {
                label.textContent = isBalanced ? 'Balanced' : 'Not balanced';
                label.style.color = '#FFFFFF';
            }
            if (summary) {
                summary.textContent = balancedSum + ' / ' + balancedCount;
                summary.style.color = '#FFFFFF';
            }
        }

        function updateGeTable(labels, totals, resolved, thresholds, statuses) {
            const table = document.getElementById('gePerformanceTable');
            if (!table) return;
            const tbody = table.querySelector('tbody');
            const tfoot = table.querySelector('tfoot');
            if (!tbody || !tfoot) return;

            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, ch => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[ch]));

            let sumT = 0, sumR = 0, rows = '';
            (labels || []).forEach((label, i) => {
                const t = Number(totals[i]) || 0;
                const r = Number(resolved[i]) || 0;
                const thr = Number(thresholds[i] ?? 85);
                const rate = t > 0 ? (r / t) * 100 : 0;
                const st = statuses[i] || (t === 0 ? 'neutral' : (rate >= thr ? 'green' : 'red'));
                sumT += t;
                sumR += r;
                const color = st === 'green' ? '#15803d' : (st === 'red' ? '#b91c1c' : '#6b7280');
                const text = st === 'green' ? 'On Track' : (st === 'red' ? 'Red Zone' : 'No Data');
                rows += `<tr class="hover:bg-gray-50">
                    <td class="px-4 py-1 whitespace-nowrap text-sm font-medium text-gray-900 border-r border-gray-200 sticky left-0 bg-white z-10">${esc(label)}</td>
                    <td class="px-2 py-1 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">${t}</td>
                    <td class="px-2 py-1 whitespace-nowrap text-sm text-center text-green-600 font-medium border-r border-gray-200">${r}</td>
                    <td class="px-2 py-1 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">${t > 0 ? rate.toFixed(1) + '%' : '-'}</td>
                    <td class="px-2 py-1 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">${thr.toFixed(1)}%</td>
                    <td class="px-2 py-1 whitespace-nowrap text-sm text-center border-r border-gray-200" style="font-weight:700; color:${color};">${text}</td>
                </tr>`;
            });
            tbody.innerHTML = rows || '<tr><td colspan="6" class="px-4 py-3 text-sm text-center text-gray-500">No GE data available.</td></tr>';

            const overall = sumT > 0 ? ((sumR / sumT) * 100).toFixed(1) + '%' : '-';
            tfoot.innerHTML = `<tr>
                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900 border-r border-gray-200 sticky left-0 bg-gray-100 z-10">Total</td>
                <td class="px-2 py-3 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">${sumT}</td>
                <td class="px-2 py-3 whitespace-nowrap text-sm text-center text-green-600 border-r border-gray-200">${sumR}</td>
                <td class="px-2 py-3 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">${overall}</td>
                <td class="px-2 py-3 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">-</td>
                <td class="px-2 py-3 whitespace-nowrap text-sm text-center text-gray-900 border-r border-gray-200">-</td>
            </tr>`;
        }

        function updateCharts(data) {
            // Update Monthly Complaints Chart
            if (data.monthlyComplaints && monthlyComplaintsChart) {
                monthlyComplaintsChart.data.datasets[0].data = data.monthlyComplaints;
                if (data.resolvedVsEdData) {
                    monthlyComplaintsChart.data.datasets[1].data = data.resolvedVsEdData;
                }
                monthlyComplaintsChart.data.labels = data.monthLabels;
                monthlyComplaintsChart.update();
            }

            // Update Complaints by Status Chart
            if (data.complaintsByStatus && complaintsByStatusChart) {
                // Update global complaintsByStatus with all data
                complaintsByStatus = data.complaintsByStatus;

                // Rebuild from the same ordered helper as the initial render so
                // labels, values and colours always stay aligned.
                const updatedStatusRows = buildStatusRows(data.complaintsByStatus);

                complaintsByStatusChart.data.labels = updatedStatusRows.map(row => row.label);
                complaintsByStatusChart.data.datasets[0].data = updatedStatusRows.map(row => row.value);
                complaintsByStatusChart.data.datasets[0].backgroundColor = updatedStatusRows.map(row => row.color);
                complaintsByStatusChart.update();
            }

            // Update Resolution Trend Chart (Line Chart)
            if (resolutionTrendChart) {
                if (data.monthLabels) resolutionTrendChart.data.labels = data.monthLabels;
                if (data.monthlyComplaints) resolutionTrendChart.data.datasets[0].data = data.monthlyComplaints;
                if (data.resolvedVsEdData) resolutionTrendChart.data.datasets[1].data = data.resolvedVsEdData;
                if (data.performaData) resolutionTrendChart.data.datasets[2].data = data.performaData;
                resolutionTrendChart.update();
            }

            // Update Category Usage Chart
            if (data.categoryUsageValues && categoryUsageChart) {
                categoryUsageChart.data.datasets[0].data = data.categoryTotalReceivedValues;
                categoryUsageChart.data.datasets[1].data = data.categoryUsageValues;
                if (data.categoryLabels) {
                    categoryUsageChart.data.labels = data.categoryLabels;
                }
                categoryUsageChart.update();
            }

            // Update Employee Performance Chart
            if (data.empGraphTotal && employeePerformanceChart) {
                employeePerformanceChart.data.datasets[0].data = data.empGraphTotal;
                employeePerformanceChart.data.datasets[1].data = data.empGraphResolved;
                if (data.empGraphLabels) {
                    employeePerformanceChart.data.labels = data.empGraphLabels;
                }
                employeePerformanceChart.update();
            }

            // Update Least Assigned Employees Chart
            if (data.empLeastGraphTotal && employeeLeastAssignedChart) {
                // Update global reference for redFlagPlugin
                empLeastTotalData = data.empLeastGraphTotal;

                employeeLeastAssignedChart.data.datasets[0].data = data.empLeastGraphTotal;
                employeeLeastAssignedChart.data.datasets[1].data = data.empLeastGraphResolved;
                if (data.empLeastGraphLabels) {
                    employeeLeastAssignedChart.data.labels = data.empLeastGraphLabels;
                }
                employeeLeastAssignedChart.update();
            }

            // Update CME Complaints Chart
            if (data.cmeGraphData && typeof cmeComplaintsChart !== 'undefined' && cmeComplaintsChart) {
                cmeComplaintsChart.data.datasets[0].data = data.cmeGraphData;
                if (data.cmeResolvedData) {
                    cmeComplaintsChart.data.datasets[1].data = data.cmeResolvedData;
                }
                if (data.cmeStatus) {
                    cmeComplaintsChart.data.datasets[1].backgroundColor = thresholdColors(data.cmeStatus);
                }
                if (data.cmeGraphLabels) {
                    cmeComplaintsChart.data.labels = data.cmeGraphLabels;
                }
                cmeComplaintsChart.update();
                applyComplaintChartWidth('cmeChartInner', (data.cmeGraphLabels || cmeComplaintsChart.data.labels || []).length);
            }

            // Update GE Complaints Chart (twin of CME)
            if (data.geGraphData && typeof geComplaintsChart !== 'undefined' && geComplaintsChart) {
                geComplaintsChart.data.datasets[0].data = data.geGraphData;
                if (data.geResolvedData) {
                    geComplaintsChart.data.datasets[1].data = data.geResolvedData;
                }
                if (data.geStatus) {
                    geComplaintsChart.data.datasets[1].backgroundColor = thresholdColors(data.geStatus);
                }
                if (data.geGraphLabels) {
                    geComplaintsChart.data.labels = data.geGraphLabels;
                }
                geComplaintsChart.update();
                applyComplaintChartWidth('geChartInner', (data.geGraphLabels || geComplaintsChart.data.labels || []).length);
            }

            // §13 (C): keep the GE summary table (and its Excel export) in sync
            if (data.geGraphLabels && data.geGraphData) {
                updateGeTable(data.geGraphLabels, data.geGraphData, data.geResolvedData || [], data.geThresholds || [], data.geStatus || []);
            }

            // Rebuild Red Zone list (below-threshold entities)
            if (data.redZoneItems !== undefined) {
                const section = document.getElementById('redZoneSection');
                const list = document.getElementById('redZoneList');
                if (section && list) {
                    const items = Array.isArray(data.redZoneItems) ? data.redZoneItems : [];
                    if (items.length) {
                        section.classList.remove('hidden');
                        list.innerHTML = items.map(item => {
                            const name = String(item.name ?? '').replace(/[&<>"']/g, ch => ({
                                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                            }[ch]));
                            const rate = Number(item.rate || 0).toFixed(1);
                            const threshold = Number(item.threshold || 0).toFixed(1);
                            return `<div class="flex items-center justify-between rounded px-3 py-2" style="background:#fef2f2; border:1px solid #fecaca;">
                                <span class="text-sm font-semibold text-gray-800">${name}</span>
                                <span class="text-xs font-bold" style="color:#b91c1c;">${rate}% / ${threshold}%</span>
                            </div>`;
                        }).join('');
                    } else {
                        section.classList.add('hidden');
                        list.innerHTML = '';
                    }
                }
            }

            // Rebuild GE Red Zone list
            if (data.geRedZoneItems !== undefined) {
                const geSection = document.getElementById('geRedZoneSection');
                const geList = document.getElementById('geRedZoneList');
                if (geSection && geList) {
                    const items = Array.isArray(data.geRedZoneItems) ? data.geRedZoneItems : [];
                    if (items.length) {
                        geSection.classList.remove('hidden');
                        geList.innerHTML = items.map(item => {
                            const name = String(item.name ?? '').replace(/[&<>"']/g, ch => ({
                                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                            }[ch]));
                            const rate = Number(item.rate || 0).toFixed(1);
                            const threshold = Number(item.threshold || 0).toFixed(1);
                            return `<div class="flex items-center justify-between rounded px-3 py-2" style="background:#fef2f2; border:1px solid #fecaca;">
                                <span class="text-sm font-semibold text-gray-800">${name}</span>
                                <span class="text-xs font-bold" style="color:#b91c1c;">${rate}% / ${threshold}%</span>
                            </div>`;
                        }).join('');
                    } else {
                        geSection.classList.add('hidden');
                        geList.innerHTML = '';
                    }
                }
            }
        }

        // Handle CME Graph Filter Change - AJAX update (no page reload)
        const cmeGraphFilter = document.getElementById('cmeGraphFilter');
        if (cmeGraphFilter) {
            cmeGraphFilter.addEventListener('change', function() {
                const cmeDateRange = this.value;

                // Collect existing URL params (keep CMES, GE, GE Node, Date Range filters)
                const currentParams = new URLSearchParams(window.location.search);

                // Update cme_date_range
                if (cmeDateRange && cmeDateRange !== 'all_time') {
                    currentParams.set('cme_date_range', cmeDateRange);
                } else {
                    currentParams.delete('cme_date_range');
                }

                // Show loading indicator on table
                const tableContainer = document.getElementById('cmeTableContainer');
                if (tableContainer) {
                    tableContainer.style.opacity = '0.4';
                }

                // Fetch updated data via AJAX
                fetch('{{ route("frontend.dashboard") }}?' + currentParams.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (!data) return;

                    // The CMES date range also drives the GE graph, so refresh both
                    // charts and both red-zone lists from the same response.
                    if (typeof updateCharts === 'function') {
                        updateCharts(data);
                    }

                    // Keep the GE filter dropdown in sync with the CMES range
                    const geSelect = document.getElementById('geGraphFilter');
                    if (geSelect) {
                        geSelect.value = cmeDateRange || 'all_time';
                    }

                    // Update CME Table HTML
                    if (data.cmeTableHtml && tableContainer) {
                        tableContainer.innerHTML = data.cmeTableHtml;
                        tableContainer.style.opacity = '1';
                    }

                    // Update URL without reload
                    window.history.pushState({}, '', '{{ route("frontend.dashboard") }}?' + currentParams.toString());
                })
                .catch(error => {
                    console.error('Error updating CME filter:', error);
                    if (tableContainer) tableContainer.style.opacity = '1';
                });
            });
        }

        // Handle GE Graph Filter Change - shares cme_date_range with the CMES graph
        const geGraphFilter = document.getElementById('geGraphFilter');
        if (geGraphFilter) {
            geGraphFilter.addEventListener('change', function() {
                const range = this.value;
                const currentParams = new URLSearchParams(window.location.search);

                if (range && range !== 'all_time') {
                    currentParams.set('cme_date_range', range);
                } else {
                    currentParams.delete('cme_date_range');
                }

                // Keep the CMES filter dropdown in sync
                const cmeSelect = document.getElementById('cmeGraphFilter');
                if (cmeSelect) {
                    cmeSelect.value = range || 'all_time';
                }

                const tableContainer = document.getElementById('cmeTableContainer');
                if (tableContainer) {
                    tableContainer.style.opacity = '0.4';
                }

                fetch('{{ route("frontend.dashboard") }}?' + currentParams.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (!data) return;

                    if (typeof updateCharts === 'function') {
                        updateCharts(data);
                    }

                    if (data.cmeTableHtml && tableContainer) {
                        tableContainer.innerHTML = data.cmeTableHtml;
                        tableContainer.style.opacity = '1';
                    }

                    window.history.pushState({}, '', '{{ route("frontend.dashboard") }}?' + currentParams.toString());
                })
                .catch(error => {
                    console.error('Error updating GE filter:', error);
                    if (tableContainer) tableContainer.style.opacity = '1';
                });
            });
        }

        // --- Robust Resize Listener for Chart.js ---
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                const isNarrow = window.innerWidth < 1280;
                
                // Refresh all major charts if they exist
                // Refresh all major charts if they exist
                if (typeof monthlyComplaintsChart !== 'undefined' && monthlyComplaintsChart) monthlyComplaintsChart.update();
                if (typeof resolutionTrendChart !== 'undefined' && resolutionTrendChart) resolutionTrendChart.update();
                if (typeof complaintsByStatusChart !== 'undefined' && complaintsByStatusChart) complaintsByStatusChart.update();
            }, 250);
        });
    });

    function exportTableToExcel(tableID, filename = ''){
        var downloadLink;
        var dataType = 'application/vnd.ms-excel';
        var tableSelect = document.getElementById(tableID);
        var tableHTML = tableSelect.outerHTML;

        filename = filename?filename+'.xls':'excel_data.xls';

        downloadLink = document.createElement("a");

        document.body.appendChild(downloadLink);

        if(navigator.msSaveOrOpenBlob){
            var blob = new Blob(['\ufeff', tableHTML], {
                type: dataType
            });
            navigator.msSaveOrOpenBlob( blob, filename);
        }else{
            downloadLink.href = 'data:' + dataType + ', ' + encodeURIComponent(tableHTML);
            downloadLink.download = filename;
            downloadLink.click();
        }
    }

    function printSection(divId) {
        // Remove printable-area class from any existing element
        document.querySelectorAll('.printable-area').forEach(el => el.classList.remove('printable-area'));

        // Add printable-area class to the target element
        const target = document.getElementById(divId);
        if (target) {
            target.classList.add('printable-area');
            window.print();
        }
    }

    // Category Usage Bar Chart
    const categoryUsageCtx = document.getElementById('categoryUsageChart');
    if (categoryUsageCtx) {
        const categoryLabels = @json($categoryLabels ?? []);
        const categoryUsageValues = @json($categoryUsageValues ?? []);
        const categoryTotalReceivedValues = @json($categoryTotalReceivedValues ?? []);

        window.categoryUsageChart = new Chart(categoryUsageCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: categoryLabels,
                datasets: [
                    {
                        label: 'Total Stock',
                        data: categoryTotalReceivedValues,
                        hidden: true, // Hide from chart and scale
                        backgroundColor: '#3b82f6', // Blue (for Tooltip)
                    },
                    {
                        label: 'Used Quantity',
                        data: categoryUsageValues,
                        backgroundColor: '#22c55e', // Green (Foreground)
                        borderRadius: 4,
                        barPercentage: 0.6,
                        categoryPercentage: 0.8,
                        maxBarThickness: 40, // Limit bar width
                        order: 1 // Draw second (on top)
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            font: {
                                size: 11
                            },
                            filter: function(item, chart) {
                                // Hide Total Stock from legend
                                return item.text !== 'Total Stock';
                            }
                        }
                    },
                    datalabels: {
                        color: '#fff',
                        font: {
                            weight: 'bold',
                            size: 10
                        },
                        formatter: function(value) {
                            return value > 0 ? value : '';
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 10,
                        titleFont: {
                            size: 12
                        },
                        bodyFont: {
                            size: 11
                        },
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += context.parsed.y;
                                return label;
                            },
                            afterBody: function(context) {
                                // Manually show Total Stock since it's hidden
                                if (context[0].dataset.label === 'Used Quantity') {
                                    const index = context[0].dataIndex;
                                    const totalStock = context[0].chart.data.datasets[0].data[index];
                                    return 'Total Stock: ' + totalStock;
                                }
                                return '';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 11
                            }
                        }
                    },
                    y: {
                        stacked: false,
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            precision: 0,
                            font: {
                                size: 11
                            }
                        }
                    }
                }
            }
        });

        // Handle Category/Stock Graph Filter Change - year-based AJAX (no page reload)
        const categoryGraphFilter = document.getElementById('categoryGraphFilter');
        if (categoryGraphFilter) {
            categoryGraphFilter.addEventListener('change', function() {
                const selectedYear = this.value;

                // Collect existing URL params to preserve other filters
                const currentParams = new URLSearchParams(window.location.search);

                if (selectedYear && selectedYear !== 'all_time') {
                    currentParams.set('category_date_range', selectedYear);
                } else {
                    currentParams.delete('category_date_range');
                }

                // Show loading state on stock table
                const stockTableContainer = document.getElementById('stockTableContainer');
                if (stockTableContainer) {
                    stockTableContainer.style.opacity = '0.4';
                }

                // Fetch updated data via AJAX
                fetch('{{ route("frontend.dashboard") }}?' + currentParams.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (!data) return;

                    // Update Category Usage Chart
                    if (data.categoryLabels && categoryUsageChart) {
                        categoryUsageChart.data.labels = data.categoryLabels;
                        categoryUsageChart.data.datasets[0].data = data.categoryTotalReceivedValues;
                        categoryUsageChart.data.datasets[1].data = data.categoryUsageValues;
                        categoryUsageChart.update();
                    }

                    // Update Stock Table HTML
                    if (data.stockTableHtml && stockTableContainer) {
                        stockTableContainer.innerHTML = data.stockTableHtml;
                        stockTableContainer.style.opacity = '1';
                    }

                    // Update URL without reload
                    window.history.pushState({}, '', '{{ route("frontend.dashboard") }}?' + currentParams.toString());
                })
                .catch(error => {
                    console.error('Error updating stock filter:', error);
                    if (stockTableContainer) stockTableContainer.style.opacity = '1';
                });
            });
        }
    }


    </script>
    <style>
    @media print {
        @page {
            size: landscape; /* Hint for landscape if needed, but auto is safer */
            margin: 10mm;
        }
        body { 
            margin: 0 !important; 
            padding: 0 !important; 
            background: white !important;
        }
        /* Define what to hide completely to free up space */
        .no-print, .header-bg, #graphsSection, #complaintsTableSection, .w-96, nav, footer, 
        #resetFilters, #applyCustomDate, .filter-select, label, .stat-card {
            display: none !important;
        }

        /* Essential reset */
        body * {
            visibility: hidden !important;
        }

        .printable-area, .printable-area * {
            visibility: visible !important;
        }

        /* Ensure parent containers don't add space or center */
        .mx-auto, .grid, .flex, #cmeCardWrapper, #stockCardWrapper {
            display: block !important;
            margin: 0 !important;
            padding: 0 !important;
            max-width: none !important;
            width: 100% !important;
            transform: none !important;
            position: static !important;
            box-shadow: none !important;
        }

        .printable-area {
            display: block !important;
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            background: white !important;
            z-index: 9999 !important;
        }
        /* Optimize table for print */
        table {
            width: 100% !important;
            border-collapse: collapse !important;
            page-break-inside: avoid !important;
            margin-top: 20px;
        }
        th, td {
            padding: 4px 2px !important; /* Reduce padding */
            border: 1px solid #ddd !important; /* Ensure borders are visible */
            white-space: nowrap; /* Prevent wrapping if possible */
        }
        /* Prevent page breaks in table rows */
        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }
        thead {
            display: table-header-group;
        }
        tfoot {
            display: table-footer-group;
        }
        /* Hide scrollbars */
        .overflow-x-auto {
            overflow: visible !important;
        }
        .no-print {
            display: none !important;
        }
        /* Show print-only elements */
        .print-only {
            display: block !important;
            padding: 10px;
        }
    }
    </style>
@endpush
