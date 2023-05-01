@include('layouts.header')
<div class="page-wrapper">
    <div class="page-content">
        @include("layouts.bread-crumbs", ["urls"=>[["title"=>$account['email']]]])

        <div class="card radius-10 w-100">
            <div class="card-header bg-transparent">
                <div class="d-flex align-items-center">
                    <h6 class="mb-2 mt-2" style="font-weight: 900;">{{$account['email']}}</h6>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-4">
                        <p>Paid type:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{$account['paid_type']}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Appointment date:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{$account['appointment_time']}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Target date:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{formatDate($account['date'])}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Last date found:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{formatDate($account['finded_date'])??"-"}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Last city found:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{is_null($account['finded_city']) ? "-" : $account['finded_city']}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Algorithm type:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{$account['paid_type'] == "unpaid" ? "Notifications" : ($account['booked'] ? "Notifications" : "Booking")}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Last period of activity:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{formatDate($account['start_activity'])??""}}
                            - {{formatDate($account['finish_activity'])??""}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Actual status:</p>
                    </div>
                    <div class="col-sm-8">
                        <p style="color: {{$account['active_now'] == 1?"lightgreen":"lightcoral"}}">{{$account['active_now'] == 1?"In processing":"Waiting for his turn"}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Password:</p>
                    </div>
                    <div class="col-sm-8">
                        <div class="input-group" id="show_hide_password">
                            <input type="password" name="password" class="form-control border-end-0"
                                   id="inputChoosePassword" value="{{$account['password']}}" readonly >
                            <a style="background-color: #e9ecef!important;" href="javascript:;" class="input-group-text bg-transparent"><i
                                    class="bx bx-hide"></i></a>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        @include("layouts.logs-table", ["get_link"=>url("/account-logs/".$account["id"])])
    </div>
</div>
<script src="{{asset("assets/js/password_shower.js")}}"></script>
@include('layouts.footer')
