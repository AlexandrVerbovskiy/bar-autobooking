@include('layouts.header')
<div class="page-wrapper">
    <div class="page-content">
        @include("layouts.bread-crumbs", ["urls"=>[["title"=>'Append accounts from file']]])

        <div class="card radius-10 w-100">
            <div class="card-header bg-transparent">
                <div class="d-flex align-items-center">
                    <h6 class="mb-2 mt-2" style="font-weight: 900;">Append accounts from file</h6>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 mb-2">
                        <input accept=".txt" type="file" id="accounts_input"/>
                    </div>
                    <div class="col-12 mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="rewrite">
                            <label class="form-check-label" for="rewrite">Rewrite</label>
                        </div>
                    </div>

                    <div class="col-12">
                        <button type="button" class="btn btn-primary px-5 save-btn">Append</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function rewriteFetch(data, callback) {
            post(<?= json_encode(url('rewrite-all')) ?>, data, callback);
        }

        function addFetch(data, callback) {
            post(<?= json_encode(url('add-all')) ?>, data, callback);
        }

        function handleSaveFile() {
            const files =  document.querySelector("#accounts_input").files;
            if(files.length<1) return;

            const file = files[0];

            const fr = new FileReader();
            fr.onload = function () {
                const accounts = [];
                let actualElem = {};
                fr.result.split("\n").forEach((elem, index) => {
                    elem = elem.split("\n")[0];
                    elem = elem.split("\r")[0];

                    if (index % 4 === 0) {
                        actualElem['email'] = elem;
                    } else if (index % 4 === 1) {
                        actualElem['password'] = elem;
                        /*} else if (index % 5 === 2) {
                            actualElem['city'] = elem;*/
                    } else if (index % 4 === 2) {
                        actualElem['date'] = elem;
                        accounts.push({...actualElem})
                        actualElem = {};
                    }
                });

                const callback = data => {
                    document.querySelector("#accounts_input").value = '';
                    if (data["error"]) {
                        showError(data["message"])
                    } else {
                        window.location="{{url("/accounts/")}}"
                    }
                }

                if (document.querySelector("#rewrite").checked) {
                    rewriteFetch(accounts, callback)
                } else {
                    addFetch(accounts, callback);
                }
            }

            fr.readAsText(file);
        }

        document.querySelector("#rewrite").addEventListener("change", e => {
            document.querySelector(".save-btn").innerHTML = (e.target.checked ? "Rewrite" : "Append");
        })

        document.querySelector(".save-btn").addEventListener("click", handleSaveFile);
    </script>
@include('layouts.footer')
