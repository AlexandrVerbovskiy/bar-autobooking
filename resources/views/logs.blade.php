@include('layouts.header')
<div class="page-wrapper">
    <div class="page-content">
        @include("layouts.bread-crumbs", ["urls"=>[["title"=>"Logs"]]])

        @include("layouts.logs-table", ["get_link"=> url("/get-logs/"),
            "success_keys" =>[["key"=>"account_email", "title"=>"Account"]],
            "errors_keys" =>[["key"=>"account_email", "title"=>"Account"]],
             "filter"=>true
        ])
    </div>
</div>
@include('layouts.footer')
