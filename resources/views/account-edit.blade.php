@include('layouts.header')

@php
    $id = isset($account)?$account["id"]:null;
    $email = isset($account)?$account["email"]:"";
    $password = isset($account)?$account["password"]:"";
    $city = isset($account)?$account["city"]:"";
    $date = isset($account)?$account["date"]:"";
    $title = isset($account)?"Edit ".$email:"Create new account";

    $urls = [];
    if(isset($id)){
        $urls[] = ["link"=>url("/account/$id"), "title"=>$account['email']];
        $urls[] = ["title"=>'Edit'];
    }else{
        $urls[] = ["title"=>'Create'];
    }
@endphp

<div class="page-wrapper">
    <div class="page-content">
        @include("layouts.bread-crumbs")

        <div class="card border-top border-0 border-4 border-primary">
            <div class="card-body p-5">
                <div class="card-title d-flex align-items-center">

                    <h5 class="mb-0 text-primary">{{$title}}</h5>
                </div>
                <hr>
                <form class="row g-3" method="POST" action="{{url("save")}}">
                    @csrf

                    @if(!is_null($id))
                        <input name="id" value="{{$id}}" type="hidden" class="form-control" placeholder="Id" readonly>
                    @endif

                    <div class="col-md-12">
                        <label class="form-label">Email address</label>
                        <input name="email" value="{{$email}}" type="email" class="form-control"
                               placeholder="Enter email">
                    </div>

                    <div class="col-12">
                        <label for="inputChoosePassword" class="form-label">Password</label>
                        <div class="input-group" id="show_hide_password">
                            <input type="password" name="password" class="form-control border-end-0"
                                   id="inputChoosePassword" value="{{$password}}" placeholder="Enter Password">
                            <a
                                href="javascript:;" class="input-group-text bg-transparent"><i
                                    class="bx bx-hide"></i></a>
                        </div>
                    </div>
                <!--<div class="col-md-12">
                        <label class="form-label">City</label>
                        <input name="city" value="{{$city}}" type="text" class="form-control" placeholder="Enter city">
                    </div>-->

                    <div class="col-md-12">
                        <label class="form-label">Date</label>
                        <input name="date" value="{{$date}}" type="text" class="form-control" placeholder="Date">
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">City</label>
                        <select name="city" type="text" class="form-control">
                            <option value="" @if(!$city) selected @endif>Any</option>
                            <option value="Jerusalem" @if($city=="Jerusalem") selected @endif>Jerusalem</option>
                            <option value="Tel Aviv" @if($city=="Tel Aviv") selected @endif>Tel Aviv</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-primary px-5">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="{{asset("assets/js/password_shower.js")}}"></script>

@include('layouts.footer')
