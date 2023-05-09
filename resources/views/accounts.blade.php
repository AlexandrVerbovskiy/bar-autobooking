@include('layouts.header')
<div class="page-wrapper">
    <div class="page-content">
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="ms-auto">
                <div class="btn-group">
                    <button id="rewrite_all_accounts" class="btn btn-secondary rewrite"
                            style="margin-right: 5px;">Rewrite by files
                    </button>
                    <input accept=".txt" style="display: none;" type="file" id="rewrite_all_accounts_input"/>
                    <a href="{{url("/account-create")}}" class="btn btn-primary">Add account</a>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="mx-auto">
                <div class="card">
                    <div class="card-body" style=" overflow-x: auto;">
                        <div id="example_wrapper" class="dataTables_wrapper dt-bootstrap5">
                            <div class="row">
                                <div class="col-sm-12 col-md-6">
                                    <div class="dataTables_length" id="example_length">
                                        <label style="display: flex; align-items: center;">
                                            <span style="margin-right: 4px;">Show </span>
                                            <select
                                                style="margin-right: 4px; width: 70px;"
                                                name="count" aria-controls="example"
                                                class="form-select form-select-sm">
                                                <option value="10" @if($count==10) selected @endif>10</option>
                                                <option value="25" @if($count==25) selected @endif>25</option>
                                                <option value="50" @if(!$count || $count==50) selected @endif>50</option>
                                                <option value="100" @if($count==100) selected @endif>100</option>
                                            </select>
                                            <span> entries</span>
                                        </label></div>
                                </div>
                                <div class="col-sm-12 col-md-6">
                                    <div id="example_filter" class="dataTables_filter">
                                        <label style="display: flex; align-items: center; justify-content: flex-end;">
                                            <span style="margin-right: 6px;">Search:</span>
                                            <input
                                                value="{{$search}}"
                                                type="search"
                                                name="search"
                                                class="form-control form-control-sm"
                                                placeholder=""
                                                aria-controls="example" style="width: 200px;"></label>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <table class="accounts-table table table-striped" style="margin-bottom:10px;">
                                    <thead>
                                    <tr>
                                        <th scope="col">#</th>
                                        <th scope="col">Priority</th>
                                        <th scope="col">Email</th>
                                        <th scope="col">Paid type</th>
                                        <th scope="col">Target date</th>
                                        <th scope="col">Last date found</th>
                                        <th scope="col">Last city found</th>
                                        <th scope="col">Last log type</th>
                                        <th scope="col">Schedule type</th>
                                        <th scope="col">Algorithm type</th>
                                        <th scope="col">Target city</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>

                                    </tbody>
                                </table>
                            </div>
                            {{$accounts->links("vendor.pagination.custom")}}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--end row-->
</div>
</div>

<script>
    const localTrElement = trElement.bind(undefined, changeAvoidFetch, handleResetScheduleType, handleChangeCity)

    const changeAlgoType = (event, id) => post(<?= json_encode(url('change-algo')) ?>, {id}, data => event.innerHTML = data.status ? "Notifications" : "Booking")

    const closeFormBtnInit = () =>
        document.querySelector("#close_form").addEventListener("click", e => document.querySelector("#account_form").remove())

    function rewriteFetch(data, callback) {
        post(<?= json_encode(url('rewrite-all')) ?>, data, callback);
    }

    function changeAvoidFetch(id, callback) {
        post(<?= json_encode(url('change-avoid')) ?>, {id}, callback);
    }

    function handleChangeFile(e) {
        const file = e.target.files[0];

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
                e.target.value = '';
                if (data["error"]) {
                    showError(data["message"])
                } else {
                    if (data["message"]) {
                        document.querySelector("table tbody").innerHTML = "";
                        data['data'].forEach(account =>
                            document.querySelector("table tbody").appendChild(localTrElement(account)));
                    }
                }
            }

            rewriteFetch(accounts, callback)
        }

        fr.readAsText(file);
    }

    function handleChangeCity(id, city) {
        city = city ?? null;
        post(<?= json_encode(url('change-city')) ?>, {id, city});
    }

    function handleChangePriority(elem, id, prevValue) {
        let priority = elem.value;
        if ((priority != "" && Number(priority) < 1) || prevValue == priority) return;
        if (priority == "") priority = null;
        post(<?= json_encode(url('change-priority')) ?>, {id, priority});
    }

    function handleResetScheduleType(id, btn) {
        console.log(id);
        btn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>`;
        post(<?= json_encode(url('reset-schedule-type')) ?>, {id}, res => {
            console.log(res);
            btn.closest("tr").querySelector(".schedule-type").innerHTML = "schedule";
            btn.remove();
        }, () => {
            btn.innerHTML = resetSvg;
        });
    }

    function onAcceptedDelete(elem, id) {
        post(<?= json_encode(url('delete')) ?>, {id}, () => {
            elem.parentElement.querySelector("[data-bs-dismiss='modal']").click();
            elem.closest("tr").remove();
        });
    }

    document.querySelector("#rewrite_all_accounts").addEventListener("click",
        () => document.querySelector("#rewrite_all_accounts_input").click()
    )

    document.querySelector("#rewrite_all_accounts_input").addEventListener("change", handleChangeFile);

    const data = @json($accounts)["data"];
    data.forEach(account => document.querySelector("table tbody").appendChild(localTrElement(account)))



    document.querySelector("input[name=search]").addEventListener("change", e=>{
        let link = "/accounts?search="+e.target.value;
        if({{$count}}) link+="&count={{$count}}";
        window.location = encodeURI(link);
    });

    document.querySelector("select[name=count]").addEventListener("change", e=>{
        let link = "/accounts?count="+e.target.value;
        if({{$count}}) link+="&search={{$search}}";
        window.location = encodeURI(link);
    });
</script>
@include('layouts.footer')
