<tr style="height: 50px;">
    <td>{{$id}}</td>
    <td>{{$email}}</td>
    <td>{{$password}}</td>
    <td>{{$paid_type??"-"}}</td>
    <td>{{$date}}</td>
    <td>{{$finded_date}}</td>
    <td style="color: {{$active==1?'lightgreen':'lightcoral'}}">{{$start}} - {{$end}}</td>
    <td onclick="changeAlgoType({{$id}}, this)" style="cursor: pointer">{{$booked?"Notifications":"Booking"}}</td>
    <td>
        <button class="btn btn-success edit-account" data-id="{{$id}}">Edit</button>
        <button style="margin-left: 2px;" class="btn btn-danger delete-account" data-id="{{$id}}">Delete</button>
    </td>
</tr>
