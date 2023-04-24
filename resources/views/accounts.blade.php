@include('layouts.header')
<div
    class="relative items-top min-h-screen py-4 sm:pt-0"
>
    <div style="margin: 10px;">
        <div>
            <div id="form_place"></div>

            <div style="display: flex; justify-content: flex-end;">
                <button id="rewrite_all_accounts" class="btn btn-secondary rewrite"
                        style="margin-right: 5px;">Rewrite by files
                </button>
                <input accept=".txt" style="display: none;" type="file" id="rewrite_all_accounts_input"/>
                <a href="{{url("/account-create")}}" class="btn btn-primary">Add account</a>
            </div>
        </div>

        <div class="d-flex justify-content-center" style="width: fit-content; min-width: 100%;">
            <table class="table">
                <thead>
                <tr style="height: 50px;">
                    <th>Id</th>
                    <th>Priority</th>
                    <th>Email</th>
                    <th>Paid type</th>
                    <th>Target date</th>
                    <th>Last date found</th>
                    <th>Last city found</th>
                    <th>Last log type</th>
                    <th>Algorithm type</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>

                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="{{asset("js/index.js")}}"></script>

<script>
    const localTrElement = trElement.bind(undefined, deleteFetch, changeAvoidFetch)

    const changeAlgoType = (event, id) => post(<?=json_encode(url('change-algo'))?>, {id}, data => event.innerHTML = data.status ? "Notifications" : "Booking")

    const closeFormBtnInit = () =>
        document.querySelector("#close_form").addEventListener("click", e => document.querySelector("#account_form").remove())

    function rewriteFetch(data, callback) {
        post(<?=json_encode(url('rewrite-all'))?>, data, callback);
    }

    function deleteFetch(id, callback) {
        post(<?=json_encode(url('delete'))?>, {id}, callback);
    }

    function changeAvoidFetch(id, callback) {
        post(<?=json_encode(url('change-avoid'))?>, {id}, callback);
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
                } else if (index % 4 === 3) {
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

    function handleChangePriority(elem, id, prevValue) {
        let priority = elem.value;
        if ((priority != "" && Number(priority) < 1) || prevValue == priority) return;
        if (priority == "") priority = null;
        post(<?=json_encode(url('change-priority'))?>, {id, priority});
    }

    document.querySelector("#rewrite_all_accounts").addEventListener("click",
        () => document.querySelector("#rewrite_all_accounts_input").click()
    )

    document.querySelector("#rewrite_all_accounts_input").addEventListener("change", handleChangeFile);

    const data = @json($accounts);
    data.forEach(account => document.querySelector("table tbody").appendChild(localTrElement(account)))
</script>
@include('layouts.footer')
