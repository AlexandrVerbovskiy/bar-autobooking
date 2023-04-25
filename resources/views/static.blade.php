@include('layouts.header')
<div class="container py-4">
    <h2>Settings</h2>

    <form method="POST">
        {{ csrf_field() }}

        @foreach ($static as $elem)
            @if($elem->key=="Session time")
                @continue;
            @endif
            @php
                $text = $elem->key;
                if($elem->key=="Timeout for a blocked account"){
                    $text="Timeout for an applicant in case he is blocked, hours";
                }

                /*if($elem->key=="Session time"){
                    $text="Max session time for a one applicant during which will be attempts to check dates, minutes (limit for duration of session)";
                }*/

                if($elem->key=="Max count requests"){
                    $text="Max quantity of attempts  can be made per hour (limit for quantity attempts)";
                }

                if($elem->key=="Number of visits by paid users"){
                    $text="Number of visits by paid users";
                }
            @endphp
            <div class="form-group mb-3">
                <label for="<?=$elem->id?>"><?=$text?>:</label>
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
