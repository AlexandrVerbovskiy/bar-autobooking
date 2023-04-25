@php
    $id = isset($account)?$account["id"]:null;
    $email = isset($account)?$account["email"]:"";
    $password = isset($account)?$account["password"]:"";
    $city = isset($account)?$account["city"]:"";
    $date = isset($account)?$account["date"]:"";
    $title = isset($account)?"Edit ".$email:"Create new account";
@endphp

@include('layouts.header')

@if (session('success'))
    <script>showSuccess("{{session('success')}}")</script>
@endif

@if (session('error'))
    <script>showError("{{session('error')}}")</script>
@endif

<div class="container">
    <div class="row" style="margin-top: 3rem!important;">
        <form method="post" action="{{url("/save")}}" id="account_form"
              style="margin-bottom:20px; border:1px solid #b5b5b5; padding:20px; border-radius: 10px; position:relative;">

            @csrf

            <h3>{{$title}}</h3>

            @if(!is_null($id))
                    <input name="id" value="{{$id}}" type="hidden" class="form-control" placeholder="Id" readonly>
            @endif

            <div class="form-group mb-2">
                <label>Email address</label>
                <input name="email" value="{{$email}}" type="email" class="form-control" placeholder="Enter email">
            </div>
            <div class="form-group mb-2">
                <label>Password</label>
                <input name="password" value="{{$password}}" type="text" class="form-control"
                       placeholder="Enter password">
            </div>
            <!--<div class="form-group mb-2">
                <label>City</label>
                <input name="city" value="{{$city}}" type="text" class="form-control" placeholder="Enter city">
            </div>-->
            <div class="form-group mb-3">
                <label>Date</label>
                <input name="date" value="{{$date}}" type="text" class="form-control" placeholder="Date">
            </div>
            <div style="display: flex; justify-content: flex-end;">
                <button id="save" type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
@include('layouts.footer')
