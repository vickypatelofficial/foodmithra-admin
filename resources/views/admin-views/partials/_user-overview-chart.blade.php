@php
    $params = session('dash_params');
    $zone_name = ($params['zone_id'] != 'all')
        ? \App\Models\Zone::where('id', $params['zone_id'])->first()->name
        : translate('All');

    $userStats = [
        [
            'label'  => translate('messages.Customer'),
            'count'  => $data['customer'],
            'icon'   => 'tio-user',
            'text'   => '#059669',
            'bg'     => 'rgba(5,150,105,0.10)',
        ],
        [
            'label'  => translate('messages.Restaurant'),
            'count'  => $data['restaurants'],
            'icon'   => 'tio-restaurant',
            'text'   => '#FC6A57',
            'bg'     => 'rgba(252,106,87,0.10)',
        ],
        [
            'label'  => translate('messages.Delivery_man'),
            'count'  => $data['delivery_man'],
            'icon'   => 'tio-bike',
            'text'   => '#7c3aed',
            'bg'     => 'rgba(124,58,237,0.10)',
        ],
    ];
@endphp

<div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="badge badge-soft--info">{{ translate('messages.zone') }} : {{ $zone_name }}</span>
        <select class="custom-select user-overview-stats-update" name="user_overview" style="width:auto;">
            <option value="overall"    {{ $params['user_overview'] == 'overall'    ? 'selected' : '' }}>{{ translate('messages.Overall') }}</option>
            <option value="this_year"  {{ $params['user_overview'] == 'this_year'  ? 'selected' : '' }}>{{ translate('This_Year') }}</option>
            <option value="this_month" {{ $params['user_overview'] == 'this_month' ? 'selected' : '' }}>{{ translate('This_Month') }}</option>
            <option value="this_week"  {{ $params['user_overview'] == 'this_week'  ? 'selected' : '' }}>{{ translate('This_Week') }}</option>
            <option value="today"      {{ $params['user_overview'] == 'today'      ? 'selected' : '' }}>{{ translate('Today') }}</option>
        </select>
    </div>

    <div class="user-stat-grid">
        @foreach($userStats as $stat)
            <div class="pop-rest-card" style="--c-text:{{ $stat['text'] }};--c-bg:{{ $stat['bg'] }};">
                <div class="pop-rest-logo" style="background:{{ $stat['bg'] }}">
                    <i class="{{ $stat['icon'] }}" style="font-size:22px;color:{{ $stat['text'] }}"></i>
                </div>
                <div class="pop-rest-info">
                    <span class="pop-rest-name" style="font-size:1.4rem;font-weight:800;color:{{ $stat['text'] }}">{{ $stat['count'] }}</span>
                    <span class="pop-rest-count" style="color:#677788">{{ $stat['label'] }}</span>
                </div>
            </div>
        @endforeach
    </div>

    @if($data['customer'] || $data['restaurants'] || $data['delivery_man'])
        <div class="mt-3">
            <div class="chartjs-custom mx-auto">
                <div data-id="#user-overview"
                     data-value="{{ $data['customer'] }},{{ $data['restaurants'] }},{{ $data['delivery_man'] }}"
                     data-labels="{{ translate('messages.Customer') }},{{ translate('messages.Restaurant') }},{{ translate('messages.Delivery_man') }}"
                     id="user-overview"></div>
            </div>
        </div>
    @endif
</div>
