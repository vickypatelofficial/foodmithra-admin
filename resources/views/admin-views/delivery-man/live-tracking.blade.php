@extends('layouts.admin.app')

@section('title', translate('messages.live_driver_tracking'))

@push('css_or_js')
    <style>
        #tracking-map {
            width: 100%;
            height: calc(100vh - 220px);
            min-height: 500px;
            border-radius: 8px;
        }
        .driver-panel {
            height: calc(100vh - 220px);
            min-height: 500px;
            overflow-y: auto;
        }
        .driver-card {
            cursor: pointer;
            transition: box-shadow 0.2s;
        }
        .driver-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .driver-card.highlighted {
            border-left: 4px solid #FC6A57;
        }
        .status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
        }
        .status-dot.active   { background: #28a745; }
        .status-dot.inactive { background: #dc3545; }
        .refresh-badge {
            font-size: 12px;
        }
    </style>
@endpush

@section('content')
<div class="content container-fluid">
    {{-- Page header --}}
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-12 mb-2">
                <h1 class="page-header-title text-capitalize">
                    <div class="card-header-icon d-inline-flex mr-2 img">
                        <img src="{{ dynamicAsset('/public/assets/admin/img/delivery-man.png') }}" alt="">
                    </div>
                    {{ translate('messages.live_driver_tracking') }}
                </h1>
            </div>
        </div>
    </div>

    {{-- Filter bar --}}
    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="row align-items-center gx-2">
                <div class="col-auto">
                    <label class="mb-0 font-weight-bold">{{ translate('messages.zone') }}:</label>
                </div>
                <div class="col-sm-4 col-md-3">
                    <select id="zone-select" class="form-control form-control-sm">
                        <option value="all">{{ translate('messages.all_zones') }}</option>
                        @foreach($zones as $zone)
                            <option value="{{ $zone->id }}">{{ $zone->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto ml-auto d-flex align-items-center gap-2">
                    <span class="badge badge-soft-info refresh-badge" id="driver-count">
                        {{ translate('messages.drivers') }}: 0
                    </span>
                    <span class="badge badge-soft-success refresh-badge" id="active-count">
                        {{ translate('messages.active') }}: 0
                    </span>
                    <button class="btn btn-sm btn--primary" id="refresh-btn" onclick="loadDrivers()">
                        <i class="tio-refresh"></i> {{ translate('messages.refresh') }}
                    </button>
                    <small class="text-muted" id="last-updated"></small>
                </div>
            </div>
        </div>
    </div>

    {{-- Main content: map + driver list --}}
    <div class="row gx-2">
        {{-- Driver list panel --}}
        <div class="col-lg-3 col-md-4 mb-3 mb-md-0">
            <div class="card driver-panel p-0" id="driver-list">
                <div class="card-header py-2">
                    <h6 class="mb-0">{{ translate('messages.drivers_on_map') }}</h6>
                </div>
                <div id="driver-cards" class="list-group list-group-flush">
                    <div class="text-center text-muted py-4" id="no-drivers-msg">
                        {{ translate('messages.loading') }}...
                    </div>
                </div>
            </div>
        </div>

        {{-- Map --}}
        <div class="col-lg-9 col-md-8">
            <div class="card p-2">
                <div id="tracking-map"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    const DATA_URL  = "{{ route('admin.delivery-man.live-tracking-data') }}";
    const ASSET_URL = "{{ dynamicAsset('public/assets/admin/img') }}";
    const MAP_KEY   = "{{ \App\Models\BusinessSetting::where('key', 'map_api_key')->first()->value ?? '' }}";

    let map = null;
    let markers = {};
    let infoWindows = {};
    let refreshTimer = null;

    // ── Bootstrap Google Maps ──────────────────────────────────────────────────
    function initMap() {
        map = new google.maps.Map(document.getElementById('tracking-map'), {
            zoom: 12,
            center: { lat: 20.5937, lng: 78.9629 }, // India centre – adjusted on first data load
            mapTypeControl: false,
            streetViewControl: false,
            fullscreenControl: true,
        });
        loadDrivers();
        startAutoRefresh();
    }

    // ── Load driver positions via AJAX ─────────────────────────────────────────
    function loadDrivers() {
        const zoneId = document.getElementById('zone-select').value;
        $.get(DATA_URL, { zone_id: zoneId }, function (drivers) {
            renderMarkers(drivers);
            renderSidePanel(drivers);
            updateCounters(drivers);
            document.getElementById('last-updated').textContent =
                '{{ translate('messages.updated') }}: ' + new Date().toLocaleTimeString();
        });
    }

    // ── Markers ────────────────────────────────────────────────────────────────
    function renderMarkers(drivers) {
        const seen = {};

        drivers.forEach(function (dm) {
            seen[dm.id] = true;
            const pos = { lat: parseFloat(dm.lat), lng: parseFloat(dm.lng) };

            const iconUrl = dm.active
                ? ASSET_URL + '/delivery_boy_map_1.png'
                : ASSET_URL + '/delivery_boy_map_2.png';

            const infoContent = `
                <div style="min-width:180px;">
                    <strong>${dm.name}</strong><br>
                    <small>${dm.phone}</small><br>
                    <small><b>Zone:</b> ${dm.zone}</small><br>
                    <small><b>Location:</b> ${dm.location ?? 'N/A'}</small><br>
                    <small class="text-muted">${dm.updated ?? ''}</small>
                </div>`;

            if (markers[dm.id]) {
                // Update existing marker position
                markers[dm.id].setPosition(pos);
                infoWindows[dm.id].setContent(infoContent);
            } else {
                // Create new marker
                const marker = new google.maps.Marker({
                    position: pos,
                    map: map,
                    title: dm.name,
                    icon: {
                        url: iconUrl,
                        scaledSize: new google.maps.Size(40, 40),
                    },
                });
                const iw = new google.maps.InfoWindow({ content: infoContent });
                marker.addListener('click', function () {
                    Object.values(infoWindows).forEach(w => w.close());
                    iw.open(map, marker);
                    highlightCard(dm.id);
                });
                markers[dm.id] = marker;
                infoWindows[dm.id] = iw;
            }
        });

        // Remove markers for drivers no longer in result
        Object.keys(markers).forEach(function (id) {
            if (!seen[id]) {
                markers[id].setMap(null);
                delete markers[id];
                delete infoWindows[id];
            }
        });

        // Fit map to all markers on first load
        if (drivers.length > 0 && Object.keys(markers).length === drivers.length) {
            const bounds = new google.maps.LatLngBounds();
            Object.values(markers).forEach(m => bounds.extend(m.getPosition()));
            map.fitBounds(bounds);
        }
    }

    // ── Side panel ─────────────────────────────────────────────────────────────
    function renderSidePanel(drivers) {
        const container = document.getElementById('driver-cards');
        if (drivers.length === 0) {
            container.innerHTML = '<div class="text-center text-muted py-4">{{ translate('messages.no_driver_found') }}</div>';
            return;
        }
        container.innerHTML = drivers.map(function (dm) {
            const dot = dm.active
                ? '<span class="status-dot active mr-1"></span>'
                : '<span class="status-dot inactive mr-1"></span>';
            const img = dm.image
                ? `<img src="${dm.image}" class="rounded-circle mr-2" width="36" height="36" style="object-fit:cover;" onerror="this.src='{{ dynamicAsset('public/assets/admin/img/160x160/img1.jpg') }}'">`
                : '';
            return `
                <a href="javascript:" class="list-group-item list-group-item-action driver-card px-3 py-2"
                   id="card-${dm.id}" onclick="panToDriver(${dm.id}, ${dm.lat}, ${dm.lng})">
                    <div class="d-flex align-items-center">
                        ${img}
                        <div class="flex-1 overflow-hidden">
                            <div class="d-flex align-items-center">
                                ${dot}
                                <span class="font-weight-bold text-truncate">${dm.name}</span>
                            </div>
                            <small class="text-muted d-block text-truncate">${dm.zone}</small>
                            <small class="text-muted d-block text-truncate">${dm.location ?? ''}</small>
                        </div>
                    </div>
                </a>`;
        }).join('');
    }

    // ── Counters ───────────────────────────────────────────────────────────────
    function updateCounters(drivers) {
        document.getElementById('driver-count').textContent =
            '{{ translate('messages.drivers') }}: ' + drivers.length;
        document.getElementById('active-count').textContent =
            '{{ translate('messages.active') }}: ' + drivers.filter(d => d.active).length;
    }

    // ── Helpers ────────────────────────────────────────────────────────────────
    function panToDriver(id, lat, lng) {
        map.panTo({ lat: parseFloat(lat), lng: parseFloat(lng) });
        map.setZoom(15);
        Object.values(infoWindows).forEach(w => w.close());
        if (infoWindows[id]) infoWindows[id].open(map, markers[id]);
        highlightCard(id);
    }

    function highlightCard(id) {
        document.querySelectorAll('.driver-card').forEach(c => c.classList.remove('highlighted'));
        const card = document.getElementById('card-' + id);
        if (card) {
            card.classList.add('highlighted');
            card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    function startAutoRefresh() {
        refreshTimer = setInterval(loadDrivers, 30000); // every 30 s
    }

    // ── Zone dropdown change ───────────────────────────────────────────────────
    document.getElementById('zone-select').addEventListener('change', function () {
        // Clear existing markers
        Object.values(markers).forEach(m => m.setMap(null));
        markers = {};
        infoWindows = {};
        loadDrivers();
    });
</script>
<script async defer
    src="https://maps.googleapis.com/maps/api/js?key={{ \App\Models\BusinessSetting::where('key', 'map_api_key')->first()->value ?? '' }}&callback=initMap">
</script>
@endpush
