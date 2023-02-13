@include('layouts.header')
<div class="container py-4">
    <h2>Static</h2>

    <form method="POST">
        {{ csrf_field() }}

        @foreach ($static as $elem)
            @php
                $dop = "";
                if($elem->key=="Timeout for a blocked account"){
                    $dop="(hours)";
                }

                if($elem->key=="Session time"){
                    $dop="(minutes)";
                }

                if($elem->key=="Max count requests"){
                    $dop="(per hour)";
                }
            @endphp
            <div class="form-group mb-3">
                <label for="<?=$elem->id?>"><?=$elem->key.$dop?>:</label>
                <input type="number" min="1" class="form-control" name="<?=$elem->id?>" value="<?=$elem->value?>">
            </div>
        @endforeach

        <div class="form-group mb-3">
            <button style="cursor:pointer" type="submit" class="btn btn-primary">Save</button>
        </div>

        @if($errors->any())
            <h4>{{$errors->first()}}</h4>
        @endif
    </form>
</div>
@include('layouts.footer')
