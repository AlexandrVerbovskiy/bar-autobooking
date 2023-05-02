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

                    <div class="col-12 d-flex flex-wrap justify-content-end">
                        <button type="submit" class="btn btn-primary px-5">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-top border-0 border-4 border-primary">
            <div class="card-body p-5">
                <div class="card-title d-flex align-items-center">
                    <h5 class="mb-0 text-primary">Proxy</h5>
                    <div class="ms-auto">
                        <button type="button" class="btn btn-primary px-5 add-btn">Add
                            <span>+</span>
                        </button>
                    </div>
                </div>
                <hr>
                <div class="proxy-main row g-3" style="overflow-x: auto;">
                    <table class="proxy-table table mb-0 table-striped g-3">
                        <thead>
                        <tr>
                            <th scope="col">Login</th>
                            <th scope="col">Password</th>
                            <th scope="col">IP address</th>
                            <th scope="col">Last error</th>
                            <th scope="col" class="actions">Actions</th>
                        </tr>
                        </thead>
                        <tbody class="proxy-body">
                        </tbody>
                    </table>
                    <div class="col-12 d-flex flex-wrap justify-content-end">
                        <button type="button" class="btn btn-primary px-5 proxy-save">Save</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="accept_saving_proxy" tabindex="-1" style="display: none;" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Save modal</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">Do you really want to save proxy</div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" onclick="saveProxy()">Save</button>
                    </div>
                </div>
            </div>
        </div>

        <button class="d-none" data-bs-toggle="modal" data-bs-target="#accept_saving_proxy"></button>

        <div class="modal fade" id="filling_error" tabindex="-1" style="display: none;" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Error modal</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body"></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <button class="d-none" data-bs-toggle="modal" data-bs-target="#filling_error"></button>
    </div>
</div>

<script>
    function proxyFieldSpanDoubleClick(elem) {
        elem.parentElement.querySelector("input[type=text]").style.display = "inline";
        elem.parentElement.querySelector("input[type=text]").focus();
        elem.style.display = "none";
    }

    function proxyFieldInputBlur(elem) {
        elem.style.display = "none";
        elem.parentElement.querySelector("span").style.display = "inline";
    }

    function proxyFieldInputChange(elem) {
        elem.parentElement.querySelector("span").innerHTML = elem.value;
    }

    function proxyChangeHiddenClick(elem) {
        const hidden = !elem.classList.contains("btn-danger");

        if (hidden) elem.classList.remove("btn-success");
        if (!hidden) elem.classList.remove("btn-danger");
        elem.classList.add(proxyHideClass(hidden));
        elem.innerHTML = proxyHideBtnInner(hidden);

        elem.parentElement.querySelector("input[name=hidden]").value = hidden ? 1 : 0;
    }

    function saveProxy() {
        post("{{'/save-proxy'}}", proxy, (res) => {
            document.querySelector("#accept_saving_proxy .btn-secondary").click();
            location.reload();
        }, () => document.querySelector("#accept_saving_proxy .btn-secondary").click())
    }

    const localProxyRow = proxyRow.bind(undefined, "proxyFieldSpanDoubleClick", "proxyFieldInputChange", "proxyFieldInputBlur", "proxyChangeHiddenClick")

    const proxyToGenerate = @json($proxy);
    proxyToGenerate.forEach(elem => {
        document.querySelector(".proxy-body").insertAdjacentHTML("beforeend", localProxyRow(elem));
    })

    let proxy = [];
    document.querySelector(".proxy-save").addEventListener("click", e => {
        proxy = [];
        let error = null;
        document.querySelectorAll(".proxy").forEach(row => {
            if (error) return;

            const idInput = row.querySelector("[name=id]");
            const login = row.querySelector("[name=login]").value;
            const password = row.querySelector("[name=password]").value;
            const address = row.querySelector("[name=address]").value;
            const hidden = row.querySelector("[name=hidden]").value;

            if (!login || !password || !address) return error = "Each field must be filled";

            const proxyToSend = {login, password, address, hidden};
            if (idInput) proxyToSend["id"] = idInput.value;
            proxy.push(proxyToSend);
        })

        if (!error && proxy.length < 1) error = "Without a proxy, the program will not work";

        if (!error) {
            document.querySelector("[data-bs-target='#accept_saving_proxy']").click();
        } else {
            document.querySelector("#filling_error .modal-body").innerHTML = error;
            document.querySelector("[data-bs-target='#filling_error']").click();
        }
    })

    document.querySelector(".add-btn").addEventListener("click", e => {
        document.querySelector(".proxy-body").insertAdjacentHTML("beforeend", localProxyRow());
    })
</script>
@include('layouts.footer')
