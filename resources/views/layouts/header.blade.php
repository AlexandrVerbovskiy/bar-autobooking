<?php
function formatDate($date)
{
    if (!$date) return null;
    $str = explode(":", $date);
    if (count($str) > 2) $str = $str[0] . ":" . $str[1];
    else $str = $str[0];
    return $str;
}
?>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"/>

    <title>Eobotforwork</title>

    <!-- Fonts -->
    <link href="https://fonts.bunny.net/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@latest/dist/flatpickr.min.css">

    <link rel="icon" href="{{asset("/images/favicon-32x32.png")}}" type="image/png" />
    <!--plugins-->
    <link href="{{asset("assets/plugins/simplebar/css/simplebar.css")}}" rel="stylesheet" />
    <link href="{{asset("assets/plugins/perfect-scrollbar/css/perfect-scrollbar.css")}}" rel="stylesheet" />
    <link href="{{asset("assets/plugins/metismenu/css/metisMenu.min.css")}}" rel="stylesheet" />

    <link rel="stylesheet" href="{{asset("assets/css/dark-theme.css")}}" />
    <link rel="stylesheet" href="{{asset("assets/css/semi-dark.css")}}" />
    <link rel="stylesheet" href="{{asset("assets/css/header-colors.css")}}" />

    <!-- loader-->
    <link href="{{asset("assets/css/pace.min.css")}}" rel="stylesheet" />
    <script src="{{asset("assets/js/pace.min.js")}}"></script>
    <!-- Bootstrap CSS -->
    <link href="{{asset("assets/css/bootstrap.min.css")}}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link href="{{asset("assets/css/app.css")}}" rel="stylesheet">
    <link href="{{asset("assets/css/icons.css")}}" rel="stylesheet">
    <link href="{{asset("style.css")}}" rel="stylesheet" />

    <!-- Theme Style CSS -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@latest/dist/flatpickr.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"
            integrity="sha384-IQsoLXl5PILFhosVNubq5LC7Qb9DXgDA9i+tQ8Zj3iwWAwPtgFTxbJ8NT4GN1R8p" crossorigin="anonymous"
            async></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.min.js"
            integrity="sha384-cVKIPhGWiC2Al4u+LWgxfKTRIcfu0JTxR+EQDz/bgldoEyl4H0zUF0QKbrJ0EcQF" crossorigin="anonymous"
            async></script>

    <script src="{{asset("js/message.js")}}"></script>
    <script src="{{asset("js/index.js")}}"></script>
    <script src="{{asset("js/ajax.js")}}"></script>

</head>
<body class="antialiased">
<div class="wrapper">
@if(!isset($hide_navbar)||!$hide_navbar)
    @include("layouts.navbar")
@endif

<div class="message">

</div>

@if($errors->any())
    <script>showError("{{$errors->first()}}")</script>
@endif

@if(session('success'))
    <script>showSuccess("{{session('success')}}")</script>
@endif

    @if(session('error'))
        <script>showError("{{session('error')}}")</script>
@endif
