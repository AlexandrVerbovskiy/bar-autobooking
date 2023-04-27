@include('layouts.header')
<div class="page-wrapper">
    <div class="page-content">
        @include("layouts.bread-crumbs", ["urls"=>[["title"=>"Settings"]]])

        <div class="card border-top border-0 border-4 border-primary">
            <div class="card-body p-5">
                <div class="card-title d-flex align-items-center">

                    <h5 class="mb-0 text-primary">Settings</h5>
                </div>
                <hr>
                <form class="row g-3" method="POST">
                    @csrf

                    @foreach ($static as $elem)
                        @if($elem->key=="Session time" || $elem->key=="Execution frequency")
                            @continue;
                        @endif
                        @php
                            $text = $elem->key;
                            if($elem->key=="Timeout for a blocked account"){
                                $text="Timeout for an applicant in case he is blocked, hours";
                            }

                            if($elem->key=="Session time"){
                                $text="Max session time for a one applicant during which will be attempts to check dates, minutes (limit for duration of session)";
                            }

                            if($elem->key=="Max count requests"){
                                $text="Max quantity of attempts  can be made per hour (limit for quantity attempts)";
                            }

                            if($elem->key=="Number of visits by paid users"){
                                $text="Number of visits by paid users";
                            }

                            if($elem->key=="Execution frequency"){
                                $text="The time after which date parsing will be performed for the next user(seconds)";
                            }
                        @endphp
                        <div class="col-md-12">
                            <label for="{{$elem->id}}" class="form-label">{{$text}}</label>
                            <input min="1" type="number" name="{{$elem->id}}" class="form-control"
                                   value="{{$elem->value}}">
                        </div>
                    @endforeach

                    <div class="col-12">
                        <button type="submit" class="btn btn-primary px-5">Save</button>
                    </div>
                </form>
            </div>
        </div>


        <div class="card border-top border-0 border-4 border-primary">
            <div class="card-body p-5">
                <div class="card-title d-flex align-items-center">

                    <h5 class="mb-0 text-primary">Proxy</h5>
                </div>
                <hr>
                <form class="row g-3" method="POST">
                @csrf
                    <div class="col-12">
                        <button type="button" class="btn btn-primary px-5">Add</button>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary px-5">Save</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
@include('layouts.footer')
