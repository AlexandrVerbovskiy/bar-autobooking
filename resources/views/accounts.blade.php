@include('layouts.header')

<div class="page-wrapper">
    <div class="page-content">
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="ms-auto">
                <div class="btn-group">
                    <a href="{{url("/multy-insert")}}" class="btn btn-secondary">Append from file</a>
                    <a href="{{url("/account-create")}}" class="btn btn-primary">Add account</a>
                    <button class="btn btn-danger download">Export</button>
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
                                                <option value="50" @if(!$count || $count==50) selected @endif>50
                                                </option>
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
                                        <th class="duration" scope="col">Turbo duration</th>
                                        <th class="duration" scope="col">Normal duration</th>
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
<div class="type-reset-popup-wrapper"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>
<script>
    const resetWrapper = document.querySelector(".type-reset-popup-wrapper");
    resetWrapper.addEventListener("click", () => {
        if (!resetWrapper.classList.contains("active")) return;
        resetWrapper.classList.remove("active");
        document.querySelectorAll(".type-reset-popup").forEach(elem => elem.classList.remove("active"))
    });

    const localTrElement = trElement.bind(undefined, changeAvoidFetch, handleResetScheduleType, handleChangeCity, handleChangeDuration)

    const changeAlgoType = (event, id) => post(<?= json_encode(url('change-algo')) ?>, {id}, data => event.innerHTML = data.status ? "Notifications" : "Booking")

    const closeFormBtnInit = () =>
        document.querySelector("#close_form").addEventListener("click", e => document.querySelector("#account_form").remove())

    function changeAvoidFetch(id, callback) {
        post(<?= json_encode(url('change-avoid')) ?>, {id}, callback);
    }

    function handleChangeCity(id, city) {
        city = city ?? null;
        post(<?= json_encode(url('change-city')) ?>, {id, city});
    }

    function handleChangeDuration(elem, id, type) {
        let duration = elem.value;
        const prevDuration = elem.dataset.prevValue;
        if (Number(duration) < 0 || prevDuration == duration) return;
        post(<?= json_encode(url('change-duration')) ?>, {id, duration, type});
    }

    function handleChangePriority(elem, id) {
        let priority = elem.value;
        const prevValue = elem.dataset.prevValue;
        console.log(priority, prevValue)
        if ((priority != "" && Number(priority) < 1) || prevValue == priority) return;
        if (priority == "") priority = null;
        post(<?= json_encode(url('change-priority')) ?>, {id, priority}, () => elem.dataset.prevValue = priority);

    }

    function handleResetScheduleType(id, type, btn) {
        btn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>`;
        post(<?= json_encode(url('reset-schedule-type')) ?>, {id, type}, res => {
            console.log(res);
            btn.closest("tr").querySelector(".schedule-type").innerHTML = "schedule";
            btn.replaceWith(unactiveResetBtn());
            resetWrapper.classList.remove("active");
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

    const data = @json($accounts)["data"];
    data.forEach(account => document.querySelector("table tbody").appendChild(localTrElement(account)))


    document.querySelector("input[name=search]").addEventListener("change", e => {
        let link = "/accounts?search=" + encodeURIComponent(e.target.value);
        if ({{$count}}) link += "&count={{$count}}";
        window.location = link;
    });

    document.querySelector("select[name=count]").addEventListener("change", e => {
        let link = "/accounts?count=" + e.target.value;
        if ({{$count}}) link += "&search=" + encodeURIComponent("{{$search}}");
        window.location = link;
    });

    document.querySelector(".download").addEventListener("click", () => {
        get("{{"/download-accounts"}}", res => {
            let text = "";
            res["data"].forEach(elem => {
                text += elem["email"] + "\n";
                text += elem["password"] + "\n";
                text += elem["date"] + "\n";
                text += "\n";
            })

            const blob = new Blob([text], {type: "text/plain"});
            const link = document.createElement("a");
            link.href = window.URL.createObjectURL(blob);
            link.download = "accounts_export.txt";
            link.click();
        })
    })
</script>

<script>
    const tbody = document.querySelector('.accounts-table tbody');
    new Sortable(tbody, {
        direction: 'vertical',
        onEnd: function (event) {
            const items = event.target.querySelectorAll('tr');
            const accounts = Array.from(items).map((item) => item.dataset.id);
            console.log(accounts);
        }
    });
</script>
@include('layouts.footer')
