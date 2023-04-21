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

    <title>Laravel</title>

    <!-- Fonts -->
    <link href="https://fonts.bunny.net/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

    <style>
        body {
            font-family: 'Nunito', sans-serif;
        }

        .btn-secondary.rewrite{
            background-color: #86888b;
            transition: all 0.2s linear;
        }

        .btn-secondary.rewrite:hover{
            background-color: #606060;
        }

        table{
            text-align: center;
        }

        table td:last-of-type{
            text-align: start;
            width: 150px;
        }

        table td:last-of-type .btn{
            width:40px;
        }

        .priority{
            width: 60px;
            border: 2px solid black;
        }
        .priority::-webkit-outer-spin-button,
        .priority::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* Firefox */
        .priority[type=number] {
            -moz-appearance: textfield;
        }


    </style>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"
            integrity="sha384-IQsoLXl5PILFhosVNubq5LC7Qb9DXgDA9i+tQ8Zj3iwWAwPtgFTxbJ8NT4GN1R8p" crossorigin="anonymous"
            async></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.min.js"
            integrity="sha384-cVKIPhGWiC2Al4u+LWgxfKTRIcfu0JTxR+EQDz/bgldoEyl4H0zUF0QKbrJ0EcQF" crossorigin="anonymous"
            async></script>
    <script src="{{asset("js/message.js")}}"></script>
    <script src="{{asset("js/ajax.js")}}"></script>

</head>
<body class="antialiased">

<nav class="navbar navbar-expand-lg navbar-light bg-light">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{url("/accounts")}}">Navbar</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent"
                aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link active" aria-current="page" href="{{url("/accounts")}}">Home</a>
                </li>
                @if (auth()->check())
                    <li class="nav-item">
                        <a class="nav-link @if(Request::segment(1) == 'accounts') active @endif"
                           href="{{url("/accounts")}}">Accounts</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if(Request::segment(1) == 'static') active @endif"
                           href="{{url("/static")}}">Settings</a>
                    </li>
                @endif
            </ul>

            @if (!auth()->check())
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link @if(Request::segment(1) == 'login') active @endif" href="{{url("/login")}}"
                           type="submit">Login</a>
                    </li>
                </ul>
            @else
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link @if(Request::segment(1) == 'logout') active @endif" href="{{url("/logout")}}"
                           type="submit">Logout</a>
                    </li>
                </ul>
            @endif
        </div>
    </div>
</nav>

<div class="message">

</div>
