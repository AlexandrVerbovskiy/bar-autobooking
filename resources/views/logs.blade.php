@include('layouts.header')
<div class="page-wrapper">
    <div class="page-content">
        @include("layouts.bread-crumbs", ["urls"=>[["title"=>"Logs"]]])

        @include("layouts.logs-table", ["get_link"=> url("/get-logs/"),
            "success_keys" =>[["key"=>"account_email", "title"=>"Account"], ["key"=>"priority", "title"=>"Account priority"], ["key"=>"paid_type", "title"=>"Account type"]],
            "errors_keys" =>[["key"=>"account_email", "title"=>"Account"], ["key"=>"priority", "title"=>"Account priority"], ["key"=>"paid_type", "title"=>"Account type"]],
             "filter"=>true
        ])
    </div>
</div>
@include('layouts.footer')
