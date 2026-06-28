<div class="col-xl-3 col-sm-6">
    <a href="{{route('admin.dispatch.list',['searching_for_deliverymen'])}}" class="dash-v-card dash-v-blue">
        <div class="dash-v-icon"><i class="tio-map"></i></div>
        <h4 class="dash-v-count">{{$data['searching_for_dm']}}</h4>
        <span class="dash-v-label">{{translate('unassigned_orders')}}</span>
    </a>
</div>

<div class="col-xl-3 col-sm-6">
    <a href="{{route('admin.order.list', ['accepted'])}}" class="dash-v-card dash-v-purple">
        <div class="dash-v-icon"><i class="tio-bike"></i></div>
        <h4 class="dash-v-count">{{$data['accepted_by_dm']}}</h4>
        <span class="dash-v-label">{{translate('accepted_by_delivery_man')}}</span>
    </a>
</div>

<div class="col-xl-3 col-sm-6">
    <a href="{{route('admin.order.list', ['processing'])}}" class="dash-v-card dash-v-green">
        <div class="dash-v-icon"><i class="tio-restaurant"></i></div>
        <h4 class="dash-v-count">{{$data['preparing_in_rs']}}</h4>
        <span class="dash-v-label">{{translate('cooking_in_restaurant')}}</span>
    </a>
</div>

<div class="col-xl-3 col-sm-6">
    <a href="{{route('admin.order.list', ['food_on_the_way'])}}" class="dash-v-card dash-v-orange">
        <div class="dash-v-icon"><i class="tio-shopping-cart"></i></div>
        <h4 class="dash-v-count">{{$data['picked_up']}}</h4>
        <span class="dash-v-label">{{translate('picked_up_by_delivery_man')}}</span>
    </a>
</div>
