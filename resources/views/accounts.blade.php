@include('layouts.header')
<meta name="csrf-token" content="{{ csrf_token() }}"/>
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
                <button id="add_account" class="btn btn-primary">Add account</button>
            </div>
        </div>

        <div class="d-flex justify-content-center">
            <table class="table">
                <thead>
                <tr style="height: 50px;">
                    <th>Id</th>
                    <th>Email</th>
                    <th>Password</th>
                    <th>Paid type</th>
                    <th>Need date</th>
                    <th>Last date found</th>
                    <th>Period of activity</th>
                    <th>Algorithm type</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($accounts as $account)
                    @include('layouts.account_row', ['booked'=>$account['booked'],'paid_type'=>$account['paid_type'], 'finded_date'=>$account['finded_date'],'end'=>$account['finish_activity'], 'start'=>$account['start_activity'], 'id' => $account['id'],'active'=>$account['active_now'], 'email'=>$account['email'], 'password'=>$account['password'], 'date'=>$account['date']])
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>

    function changeAlgoType(id, event) {
        console.log(id, event);

        fetch(<?=json_encode(url('change-algo'))?>, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({id})
        }).then(res => res.json()).then(data => event.innerHTML = data.status ? "Notifications" : "Booking").catch(e => console.log(e.message))
    }

    function trElement(data) {
        const tr = document.createElement("TR");
        tr.style.height = "50px";
        tr.innerHTML =
            `<td>${data['id']}</td>
             <td>${data['email']}</td>
             <td>${data['password']}</td>
             <td>${data['paid_type'] || "-"}</td>
             <td>${data['date']}</td>
             <td>${data['finded_date']}</td>
             <td style="color: ${data['active_now'] == 1 ? 'lightgreen' : 'lightcoral'}">${data['start_activity'] || ""} - ${data['finish_activity'] || ""}</td>
             <td onclick="changeAlgoType(data['id'], this)" style="cursor: pointer">${data['booked'] ? "Notifications" : "Booking"}</td>
`;

        const actionTd = document.createElement("TD");

        const editBtn = document.createElement("BUTTON");
        editBtn.className = "btn btn-success edit-account";
        editBtn.innerHTML = "Edit";
        editBtn.dataset.id = data['id'];

        const deleteBtn = document.createElement("BUTTON");
        deleteBtn.className = "btn btn-danger delete-account";
        deleteBtn.innerHTML = "Delete";
        deleteBtn.dataset.id = data['id'];
        deleteBtn.style.marginLeft = "6px";

        initEditEvent(editBtn);
        initDeleteEvent(deleteBtn);

        actionTd.appendChild(editBtn);
        actionTd.appendChild(deleteBtn);

        tr.appendChild(actionTd);
        return tr;
    }

    function formHtml(id = null) {
        let form = `<form id="account_form" style="margin-bottom:20px; border:1px solid #b5b5b5; padding:20px; border-radius: 10px; position:relative;">
            <span id="close_form" style="position: absolute; right:30px;top:15px; cursor: pointer; color: gray">X</span>`;

        if (id) {
            form += `<div class="form-group mb-3">
                    <label for="exampleInputPassword1">Id</label>
                    <input name="id" type="text" class="form-control" placeholder="Id" readonly>
                  </div>`;
        }

        form += `
            <div class="form-group mb-3">
                <label for="exampleInputEmail1">Email address</label>
                <input name="email" type="email" class="form-control" placeholder="Enter email">
            </div>
            <div class="form-group mb-1">
                <label for="exampleInputPassword1">Password</label>
                <input name="password" type="text" class="form-control" placeholder="Enter password">
            </div>
            <div class="form-group mb-3">
                    <label for="exampleInputDate1">Date</label>
                    <input name="date" type="text" class="form-control" placeholder="Date">
            </div>
            <div style="display: flex; justify-content: flex-end;">
                <button id="save" type="button" class="btn btn-primary">Save</button>
            </div>
        </form>
    `;
        return form;
    }

    function closeFormBtnInit() {
        document.querySelector("#close_form").addEventListener("click", e => document.querySelector("#account_form").remove())
    }

    function fillInputs(btn) {
        const row = btn.parentElement.parentElement;
        const email = row.querySelectorAll("td")[1].innerText;
        const password = row.querySelectorAll("td")[2].innerText;
        const date = row.querySelectorAll("td")[4].innerText;
        const id = row.querySelectorAll("td")[0].innerText;
        document.querySelector("#account_form input[name=id]").value = id;
        document.querySelector("#account_form input[name=email]").value = email;
        document.querySelector("#account_form input[name=password]").value = password;
        document.querySelector("#account_form input[name=date]").value = date;
    }

    function saveFetch(callback) {
        const email = document.querySelector("#account_form input[name=email]").value;
        const password = document.querySelector("#account_form input[name=password]").value;
        const date = document.querySelector("#account_form input[name=date]").value;
        let id = null;

        if (document.querySelector("#account_form input[name=id]")) {
            id = document.querySelector("#account_form input[name=id]").value;
        }

        fetch(<?=json_encode(url('save'))?>, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                email, password, id, date
            })
        }).then(res => res.json()).then(callback).catch(e => console.log(e.message))
    }

    function rewriteFetch(data, callback) {
        fetch(<?=json_encode(url('rewrite-all'))?>, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify(data)
        }).then(res => res.json()).then(callback).catch(e => console.log(e.message))
    }

    function deleteFetch(id, callback) {
        fetch(<?=json_encode(url('delete'))?>, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({id})
        }).then(res => res.json()).then(callback).catch(e => console.log(e.message))
    }

    function initEditEvent(btn) {
        btn.addEventListener("click", () => {
            const callback = data => {
                console.log(data)
                if (data["error"]) {
                    showError(data["message"])
                } else {
                    if (data["message"]) {
                        showSuccess(data["message"]);
                        btn.parentElement.parentElement.replaceWith(trElement(data["data"]));
                        document.querySelector("#form_place").innerHTML = "";
                    }
                }
            }

            const id = btn.dataset.id;
            document.querySelector("#form_place").innerHTML = formHtml(id);
            closeFormBtnInit();
            fillInputs(btn)
            document.querySelector("#save").addEventListener("click", () => saveFetch(callback));
        })
    }

    function initDeleteEvent(btn) {
        const callback = (data) => {
            if (data["error"]) {
                showError(data["message"])
            } else {
                showSuccess(data["message"]);
                btn.parentElement.parentElement.remove();
            }
        }
        btn.addEventListener("click", () => deleteFetch(btn.dataset.id, callback))
    }

    function showError(message) {
        alert("Error: " + message)
    }

    function showSuccess(message) {
        alert("Success: " + message)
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
                console.log(elem);
                if (index % 4 === 0) {
                    actualElem['email'] = elem;
                } else if (index % 4 === 1) {
                    actualElem['password'] = elem;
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
                            document.querySelector("table tbody").appendChild(trElement(account)));
                    }
                }
            }

            rewriteFetch(accounts, callback)
        }

        fr.readAsText(file);
    }

    document.querySelector("#rewrite_all_accounts").addEventListener("click",
        () => document.querySelector("#rewrite_all_accounts_input").click()
    )

    document.querySelector("#rewrite_all_accounts_input").addEventListener("change", handleChangeFile);

    document.querySelector("#add_account").addEventListener("click", () => {
        const callback = data => {
            if (data["error"]) {
                showError(data["message"])
            } else {
                if (data["message"]) {
                    showSuccess(data["message"]);
                    document.querySelector(".table tbody").appendChild(trElement(data["data"]));
                    document.querySelector("#account_form").innerHTML = "";
                }
            }
        }

        document.querySelector("#form_place").innerHTML = formHtml();
        closeFormBtnInit();
        document.querySelector("#save").addEventListener("click", () => saveFetch(callback));
    });

    document.querySelectorAll(".edit-account").forEach(initEditEvent);

    document.querySelectorAll(".delete-account").forEach(initDeleteEvent);
</script>
@include('layouts.footer')
