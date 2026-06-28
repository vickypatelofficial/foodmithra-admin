@php
    $params = session('dash_params');
    $zone_name = ($params['zone_id'] != 'all')
        ? \App\Models\Zone::where('id', $params['zone_id'])->first()->name
        : translate('All');

    $popColors = [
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
        <img src="{{ dynamicAsset('/public/assets/admin/img/dashboard/most-popular.png') }}" alt="dashboard" class="card-header-icon">
        {{ translate('Most_Popular_Restaurants') }}
        <span data-toggle="tooltip" data-placement="right"
              data-original-title="{{ translate('most_popular_restaurants_based_on_users_wishlisted_Foods') }}"
              class="input-label-secondary">
            <img src="{{ dynamicAsset('/public/assets/admin/img/info-circle.svg') }}" alt="">
        </span>
    </h5>
    <span class="badge badge-soft--info my-2">{{ translate('messages.zone') }} : {{ $zone_name }}</span>
</div>
<!-- End Header -->

<!-- Body -->
<div class="card-body">
    @if($popular->count() > 0)
        <div class="pop-restaurant-grid">
            @foreach ($popular as $key => $item)
                @php $c = $popColors[$key % 6]; @endphp
                <a href="{{ route('admin.restaurant.view', $item->restaurant_id) }}"
                   class="pop-rest-card"
                   style="--c-text:{{ $c['text'] }};--c-bg:{{ $c['bg'] }};">
                    <div class="pop-rest-logo">
                        <img class="onerror-image"
                             data-onerror-image="{{ dynamicAsset('public/assets/admin/img/100x100/1.png') }}"
                             src="{{ $item->restaurant['logo_full_url'] }}"
                             alt="{{ translate('store') }}">
                    </div>
                    <div class="pop-rest-info">
                        <span class="pop-rest-name">{{ Str::limit($item->restaurant->name ?? translate('messages.Restaurant_deleted!'), 22, '...') }}</span>
                        <span class="pop-rest-count">
                            <i class="tio-heart" style="color:{{ $c['text'] }}"></i> {{ $item['count'] }}
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    @else
        <div class="d-flex justify-content-center align-items-center h-100 min-h-200">
            <div class="d-flex flex-column gap-3 justify-content-center align-items-center">
                <img src="{{ dynamicAsset('public/assets/admin/img/dashboard/mp_restaurant.svg') }}" alt="">
                <p>{{ translate('No restaurant available in this zone') }}</p>
            </div>
        </div>
    @endif
</div>
