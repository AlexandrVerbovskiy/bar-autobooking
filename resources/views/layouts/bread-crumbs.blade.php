<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="{{url("/accounts")}}"><i class="bx bx-home-alt"></i></a>
                </li>
                @if(isset($urls))
                    @foreach($urls as $url)
                        @if(!isset($url["link"]))
                            <li class="breadcrumb-item active">{{$url["title"]}}</li>
                        @else
                            <li class="breadcrumb-item"><a href="{{$url["link"]}}">{{$url["title"]}}</a></li>
                        @endif
                    @endforeach
                @endif
            </ol>
        </nav>
    </div>
</div>
