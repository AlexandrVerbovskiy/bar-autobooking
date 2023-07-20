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
                                    <tbody id="sortable-table">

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

<div class="modal fade" id="moveAccount" tabindex="-1" style="display: none;" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Move modal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No</button>
                <button type="button" class="btn btn-primary" onclick="moveToAnotherPage()">Yes</button>
            </div>
        </div>
    </div>
</div>
<button id="moveAccountTrigger" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#moveAccount"
        style="display: none;"></button>

<div class="modal fade" id="accountAppointments" tabindex="-1" style="display: none;" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Appointments info</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal" aria-label="Close">Close</button>
            </div>
        </div>
    </div>
</div>
<button id="accountAppointmentsTrigger" class="btn btn-danger" data-bs-toggle="modal"
        data-bs-target="#accountAppointments"
        style="display: none;"></button>

<div class="modal fade" id="changePriority" tabindex="-1" style="display: none;" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change account priority</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form class="modal-body" method="post" action="{{url("/change-priority")}}">
                <div class="form-group">
                    <label for="exampleInputEmail1">New priority</label>
                    <input type="number" class="form-control" name="priority" id="priority" aria-describedby="emailHelp"
                           placeholder="Enter new account priority">
                    <input type="hidden" class="form-control" name="id">
                </div>
            </form>

            <div class="modal-footer">
                <button type="button" class="btn btn-primary" onclick="onPriorityPopupSubmit()">Save</button>
            </div>
        </div>
    </div>
</div>
<button id="changePriorityTrigger" class="btn btn-danger" data-bs-toggle="modal"
        data-bs-target="#changePriority" style="display: none"></button>

<script>
    const resetWrapper = document.querySelector(".type-reset-popup-wrapper");
    resetWrapper.addEventListener("click", () => {
        if (!resetWrapper.classList.contains("active")) return;
        resetWrapper.classList.remove("active");
        document.querySelectorAll(".type-reset-popup").forEach(elem => elem.classList.remove("active"))
    });

    const localTrElement = trElement.bind(undefined, changeAvoidFetch, handleResetScheduleType, handleChangeCity, handleChangeDuration, handleCheckAppointments, activatePriorityPopup)



    const changeAlgoType = (event, id) => post(<?= json_encode(url('change-algo')) ?>, {id}, data => event.innerHTML = data.status ? "Notifications" : "Booking");
    const closeFormBtnInit = () =>
        document.querySelector("#close_form").addEventListener("click", e => document.querySelector("#account_form").remove())

    function changeAvoidFetch(id, callback) {
        post(<?= json_encode(url('change-avoid')) ?>, {id}, callback);
    }

    function handleChangeCity(id, city) {
        city = city ?? null;
        post(<?= json_encode(url('change-city')) ?>, {id, city});
    }

    function handleCheckAppointments(id, email) {
        post("{{url("/get-appointment-dates")}}", {
            id: id,
        }, (res) => {
            if (res["error"]) return;

            let message = "Hasn't any following appointment dates";
            if (res["dates"].length > 0) {
                message = "Has the following appointment dates:<br/>";
                res["dates"].forEach(date => {
                    message += `<b>-</b>${date}<br/>`;
                });
            }

            document.querySelector("#accountAppointments .modal-title").innerHTML = email + " appointments info";
            document.querySelector("#accountAppointments .modal-body").innerHTML = message;
            document.querySelector("#accountAppointmentsTrigger").click();
        })
    }

    function handleChangeDuration(elem, id, type) {
        let duration = elem.value;
        const prevDuration = elem.dataset.prevValue;
        if (Number(duration) < 0 || prevDuration == duration) return;
        post(<?= json_encode(url('change-duration')) ?>, {id, duration, type});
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

    function activatePriorityPopup(id, priority, email){
        document.querySelector("#changePriority .modal-title").innerHTML = "Change "+email+" priority";
        document.querySelector("#changePriority [name=id]").value = id;
        document.querySelector("#changePriority [name=priority]").value = priority;
        document.querySelector("#changePriorityTrigger").click();
    }

    function onPriorityPopupSubmit(){
        const id = document.querySelector("#changePriority [name=id]").value;
        const priority = document.querySelector("#changePriority [name=priority]").value;
        post("{{url("/change-priority")}}", {id, priority}, (res) => location.href = `{{url("/accounts")}}?page=${res["page"]}`);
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

<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>
<script>
    let movedId = null;
    let movedPosition = null;
    let moveLink = null;
    const url = new URL(window.location.href);
    const actualPage = url.searchParams.get('page') ?? 1;
    const count = document.querySelector("[name=count]").value;
    const priorityState = (actualPage - 1) * count;

    const tbody = document.querySelector('.accounts-table tbody');
    const getTrsIdsPriorities = () => Array.from(tbody.querySelectorAll("tr")).map((item) => item.dataset.id);
    let prevPriorities = getTrsIdsPriorities();

    new Sortable(tbody, {
        onEnd: function (event) {
            const accounts = getTrsIdsPriorities();
            movedId = event.item.dataset.id;

            const x = event.originalEvent.x;
            const y = event.originalEvent.y;

            const elementsOnMousePosition = document.elementsFromPoint(x, y)
            const pageLinkElement = elementsOnMousePosition.find(element => element.matches('a.page-link'));

            if (pageLinkElement) {
                let link = pageLinkElement.href;
                if (!link) return;

                moveLink = link;
                link = link.split("?")[1];
                if (!link) return;

                link = link.split("page=")[1];
                if (!link) return;

                link = link.split("&")[0];
                document.querySelector("#moveAccountTrigger").click();

                const email = event.item.dataset.email;
                movedPosition = link * count;
                document.querySelector("#moveAccount .modal-body").innerHTML = `Do you really want to move the account with mail <b>${email}</b> to position <b>${movedPosition}</b>`;
            } else {
                let startIndex = accounts.findIndex((value, index) => value !== prevPriorities[index]);
                let endIndex = accounts.slice(startIndex).findIndex((value, index) => value === prevPriorities[startIndex + index]) + startIndex;
                if (startIndex === -1) return;

                //let from = startIndex + priorityState + 1;
                let to = endIndex + priorityState;
                if (accounts[startIndex] === movedId) {
                    to = startIndex + priorityState + 1;
                    //from = endIndex + priorityState;
                }

                tbody.querySelectorAll("tr").forEach((tr, index) => tr.querySelector("td").innerHTML = priorityState + index + 1)
                prevPriorities = accounts;
                movedPosition = to;
                sendToChangePriority();
            }
        }
    });

    function moveToAnotherPage() {
        sendToChangePriority(() => location.href = moveLink);
    }

    function sendToChangePriority(callback = () => {}) {
        post("{{url("/change-priority")}}", {
            id: movedId,
            priority: movedPosition
        }, callback)
    }
</script>
@include('layouts.footer')
