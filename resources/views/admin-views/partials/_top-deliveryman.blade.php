@php
    $params = session('dash_params');
    $zone_name = ($params['zone_id'] != 'all')
        ? \App\Models\Zone::where('id', $params['zone_id'])->first()->name
        : translate('All');

    $dmColors = [
        ['text' => '#059669', 'bg' => 'rgba(5,150,105,0.10)'],
        ['text' => '#FC6A57', 'bg' => 'rgba(252,106,87,0.10)'],
        ['text' => '#7c3aed', 'bg' => 'rgba(124,58,237,0.10)'],
        ['text' => '#db2777', 'bg' => 'rgba(219,39,119,0.10)'],
        ['text' => '#0284c7', 'bg' => 'rgba(2,132,199,0.10)'],
        ['text' => '#d97706', 'bg' => 'rgba(217,119,6,0.10)'],
    ];
@endphp

<!-- Header -->
<div class="card-header">
    <h5 class="card-header-title">
        <img src="{{ dynamicAsset('/public/assets/admin/img/dashboard/top-deliveryman.png') }}" alt="dashboard" class="card-header-icon">
        <span>{{ translate('Top_Deliveryman') }}</span>
    </h5>
    <span class="badge badge-soft--info my-2">{{ translate('messages.zone') }} : {{ $zone_name }}</span>
</div>
<!-- End Header -->

<!-- Body -->
<div class="card-body">
    @if($top_deliveryman->count() > 0)
        <div class="pop-restaurant-grid">
            @foreach($top_deliveryman as $key => $item)
                @php $c = $dmColors[$key % 6]; @endphp
                <a href="{{ route('admin.delivery-man.preview', [$item['id']]) }}"
                   class="pop-rest-card"
                   style="--c-text:{{ $c['text'] }};--c-bg:{{ $c['bg'] }};">
                    <div class="pop-rest-logo" style="background:{{ $c['bg'] }}">
                        <img class="onerror-image"
                             data-onerror-image="{{ dynamicAsset('public/assets/admin/img/160x160/img1.jpg') }}"
                             src="{{ $item['image_full_url'] ?? dynamicAsset('public/assets/admin/img/160x160/img1.jpg') }}"
                             alt="{{ $item['f_name'] }}">
                    </div>
                    <div class="pop-rest-info">
                        <span class="pop-rest-name">{{ $item['f_name'] ?? translate('messages.Not_exist') }}</span>
                        <span class="pop-rest-count" style="color:{{ $c['text'] }}">
                            <i class="tio-bike"></i> {{ $item['order_count'] }} {{ translate('Orders') }}
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    @else
        <div class="d-flex justify-content-center align-items-center h-100 min-h-200">
            <div class="d-flex flex-column gap-3 justify-content-center align-items-center">
                <img src="{{ dynamicAsset('public/assets/admin/img/dashboard/top_deliveryman.svg') }}" alt="">
                <p>{{ translate('No Delivery Man in This Zone') }}</p>
            </div>
        </div>
    @endif
</div>
<!-- End Body -->
