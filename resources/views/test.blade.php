@php
    if(count($accounts)<1) dd(0);
@endphp

<table>
    <thead>
    <tr>
        @foreach(array_keys($accounts[0]->getAttributes()) as $key)
            @if($key=="password") @continue @endif
            <th style="border-left: 1px solid black; border-right: 1px solid black;">{{$key}}</th>
        @endforeach
    </tr>
    </thead>
    <tbody>
    @foreach($accounts as $account)
        <tr>
            @foreach(array_keys($account->getAttributes()) as $key)
                @if($key=="password") @continue @endif
                <td style="border-left: 1px solid black; border-right: 1px solid black;">{{$account->$key}}</td>
            @endforeach
        </tr>
    @endforeach
    </tbody>
</table>
