<div class="d-flex flex-wrap justify-content-between align-items-center statistics--title-area mb-2">
    <div class="statistics--title">
        <h4 class="m-0 mr-1">{{translate('order_statistics')}}</h4>
        @php($params = session('dash_params'))
        @if($params['zone_id'] != 'all')
            @php($zone_name = \App\Models\Zone::where('id',$params['zone_id'])->first()->name)
        @else
            @php($zone_name = translate('All'))
        @endif
        <span class="badge badge-soft--info my-2">{{translate('messages.zone')}} : {{$zone_name}}</span>
    </div>
    <div class="statistics--select">
        <select class="custom-select order-stats-update" name="statistics_type">
            <option value="overall"    {{$params['statistics_type'] == 'overall'    ? 'selected' : ''}}>{{translate('messages.Overall')}}</option>
            <option value="this_year"  {{$params['statistics_type'] == 'this_year'  ? 'selected' : ''}}>{{translate('messages.This_year')}}</option>
            <option value="this_month" {{$params['statistics_type'] == 'this_month' ? 'selected' : ''}}>{{translate('messages.This_Month')}}</option>
            <option value="this_week"  {{$params['statistics_type'] == 'this_week'  ? 'selected' : ''}}>{{translate('messages.This_Week')}}</option>
            <option value="today"      {{$params['statistics_type'] == 'today'      ? 'selected' : ''}}>{{translate('messages.Today')}}</option>
        </select>
    </div>
</div>

<div class="row g-2">
    <div class="col-xl-3 col-sm-6">
        <a href="{{route('admin.order.list',['delivered'])}}" class="dash-v-card dash-v-green redirect-url">
            <div class="dash-v-icon"><i class="tio-checkmark-circle"></i></div>
            <h4 class="dash-v-count">{{$data['delivered']}}</h4>
            <span class="dash-v-label">{{translate('messages.delivered_orders')}}</span>
        </a>
    </div>
    <div class="col-xl-3 col-sm-6">
        <a href="{{route('admin.order.list',['canceled'])}}" class="dash-v-card dash-v-orange redirect-url">
            <div class="dash-v-icon"><i class="tio-clear-circle"></i></div>
            <h4 class="dash-v-count">{{$data['canceled']}}</h4>
            <span class="dash-v-label">{{translate('messages.canceled_orders')}}</span>
        </a>
    </div>
    <div class="col-xl-3 col-sm-6">
        <a href="{{route('admin.order.list',['refunded'])}}" class="dash-v-card dash-v-purple redirect-url">
            <div class="dash-v-icon"><i class="tio-wallet"></i></div>
            <h4 class="dash-v-count">{{$data['refunded']}}</h4>
            <span class="dash-v-label">{{translate('messages.refunded_orders')}}</span>
        </a>
    </div>
    <div class="col-xl-3 col-sm-6">
        <a href="{{route('admin.order.list',['failed'])}}" class="dash-v-card dash-v-pink redirect-url">
            <div class="dash-v-icon"><i class="tio-receipt"></i></div>
            <h4 class="dash-v-count">{{$data['refund_requested']}}</h4>
            <span class="dash-v-label">{{translate('messages.payment_failed_orders')}}</span>
        </a>
    </div>
</div>
