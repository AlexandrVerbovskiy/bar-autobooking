@include('layouts.header')
<div class="page-wrapper">
    <div class="page-content">
        @include("layouts.bread-crumbs", ["urls"=>[["title"=>"Logs"]]])

        @include("layouts.logs-table", ["get_link"=> url("/get-logs/"),
            "success_keys" =>[["key"=>"email", "title"=>"Account"], ["key"=>"start_operation_time", "title"=>"Start date"]],
            "errors_keys" =>[["key"=>"email", "title"=>"Account"], ["key"=>"start_operation_time", "title"=>"Start date"]]
        ])
    </div>
</div>
@include('layouts.footer')
