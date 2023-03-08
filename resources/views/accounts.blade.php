@include('layouts.header')
<?php
function formatDate($date)
{
    if(!$date) return null;
    $str = explode(":", $date);
    if (count($str) > 2) $str = $str[0] . ":" . $str[1];
    else $str = $str[0];
    return $str;
}
?>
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

        <div class="d-flex justify-content-center" style="width: fit-content;">
            <table class="table">
                <thead>
                <tr style="height: 50px;">
                    <th>Id</th>
                    <th>Priority</th>
                    <th>Email</th>
                    <th>Password</th>
                    <th>Appointment date</th>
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
                    @include('layouts.account_row', ['priority'=>(!is_null($account->priority)?$account->priority:""),
                        'avoid'=>$account->avoid, 'appointment_time'=>$account->appointment_time,
                        'booked'=>$account->booked,'paid_type'=>$account->paid_type, 'finded_date'=>$account->finded_date,
                        'end'=>$account->finish_activity, 'start'=>$account->start_activity, 'id' => $account->id,
                        'active'=>$account->active_now, 'email'=>$account->email, 'password'=>$account->password,
                        'date'=>$account->date])
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function formatDate(date) {
        if(!date) return "";
        let res = date.split(":");
        if (res.length > 2) res = res[0] + ":" + res[1];
        else res = res[0];
        return res;
    }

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
             <td><input onchange="handleChangePriority(this, ${data['id']}, ${data['priority']??''})" type="number" value="${data['priority']??''}" min="0" class="priority"></td>
             <td>${data['email']}</td>
             <td>${data['password']}</td>
             <td>${formatDate(data['appointment_time']) || "-"}</td>
             <td>${data['paid_type'] || "-"}</td>
             <td>${formatDate(data['date'])}</td>
             <td>${formatDate(data['finded_date'])}</td>
             <td style="color: ${data['active_now'] == 1 ? 'lightgreen' : 'lightcoral'}">${formatDate(data['start_activity']) || ""} - ${formatDate(data['finish_activity']) || ""}</td>
             <td ${data['paid_type']=="unpaid"?`onclick="changeAlgoType(data['id'], this)"`:""} style="cursor: pointer">${data['paid_type']=="unpaid"?"Notifications":(data['booked'] ? "Notifications" : "Booking")}</td>
`;

        const actionTd = document.createElement("TD");

        const hideBtn = document.createElement("BUTTON");
        if (data['avoid']) {
            hideBtn.className = "btn btn-danger edit-account";
            hideBtn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-eye-slash-fill" viewBox="0 0 16 16">
  <path d="m10.79 12.912-1.614-1.615a3.5 3.5 0 0 1-4.474-4.474l-2.06-2.06C.938 6.278 0 8 0 8s3 5.5 8 5.5a7.029 7.029 0 0 0 2.79-.588zM5.21 3.088A7.028 7.028 0 0 1 8 2.5c5 0 8 5.5 8 5.5s-.939 1.721-2.641 3.238l-2.062-2.062a3.5 3.5 0 0 0-4.474-4.474L5.21 3.089z"/>
  <path d="M5.525 7.646a2.5 2.5 0 0 0 2.829 2.829l-2.83-2.829zm4.95.708-2.829-2.83a2.5 2.5 0 0 1 2.829 2.829zm3.171 6-12-12 .708-.708 12 12-.708.708z"/>
</svg>`;
            initHideEvent(hideBtn);
        } else {
            hideBtn.className = "btn btn-success edit-account";
            hideBtn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-eye" viewBox="0 0 16 16">
  <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
  <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
</svg>`;
            initShowEvent(hideBtn);
        }
        hideBtn.style.marginLeft = "6px";
        hideBtn.dataset.id = data['id'];

        const editBtn = document.createElement("BUTTON");
        editBtn.className = "btn btn-primary edit-account";
        editBtn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-pencil" viewBox="0 0 16 16">
  <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325z"/>
</svg>`;
        editBtn.dataset.id = data['id'];

        const deleteBtn = document.createElement("BUTTON");
        deleteBtn.className = "btn btn-danger delete-account";
        deleteBtn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-trash3-fill" viewBox="0 0 16 16">
  <path d="M11 1.5v1h3.5a.5.5 0 0 1 0 1h-.538l-.853 10.66A2 2 0 0 1 11.115 16h-6.23a2 2 0 0 1-1.994-1.84L2.038 3.5H1.5a.5.5 0 0 1 0-1H5v-1A1.5 1.5 0 0 1 6.5 0h3A1.5 1.5 0 0 1 11 1.5Zm-5 0v1h4v-1a.5.5 0 0 0-.5-.5h-3a.5.5 0 0 0-.5.5ZM4.5 5.029l.5 8.5a.5.5 0 1 0 .998-.06l-.5-8.5a.5.5 0 1 0-.998.06Zm6.53-.528a.5.5 0 0 0-.528.47l-.5 8.5a.5.5 0 0 0 .998.058l.5-8.5a.5.5 0 0 0-.47-.528ZM8 4.5a.5.5 0 0 0-.5.5v8.5a.5.5 0 0 0 1 0V5a.5.5 0 0 0-.5-.5Z"/>
</svg>`;
        deleteBtn.dataset.id = data['id'];
        deleteBtn.style.marginLeft = "6px";

        initEditEvent(editBtn);
        initDeleteEvent(deleteBtn);

        actionTd.appendChild(editBtn);
        actionTd.appendChild(deleteBtn);
        actionTd.appendChild(hideBtn);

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
        const email = row.querySelectorAll("td")[2].innerText;
        const password = row.querySelectorAll("td")[3].innerText;
        const date = row.querySelectorAll("td")[6].innerText;
        const id = row.querySelectorAll("td")[0].innerText;
        document.querySelector("#account_form input[name=id]").value = id;
        document.querySelector("#account_form input[name=email]").value = email;
        document.querySelector("#account_form input[name=password]").value = password;
        document.querySelector("#account_form input[name=date]").value = date;
    }

    function myPostFetch(url, body, callback) {
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify(body)
        }).then(res => res.json()).then(callback).catch(e => console.log(e.message))
    }

    function saveFetch(callback) {
        const email = document.querySelector("#account_form input[name=email]").value;
        const password = document.querySelector("#account_form input[name=password]").value;
        const date = document.querySelector("#account_form input[name=date]").value;
        let id = null;

        if (document.querySelector("#account_form input[name=id]")) {
            id = document.querySelector("#account_form input[name=id]").value;
        }

        myPostFetch(<?=json_encode(url('save'))?>, {email, password, id, date}, callback);
    }

    function rewriteFetch(data, callback) {
        myPostFetch(<?=json_encode(url('rewrite-all'))?>, data, callback);
    }

    function deleteFetch(id, callback) {
        myPostFetch(<?=json_encode(url('delete'))?>, {id}, callback);
    }

    function changeAvoidFetch(id, status, callback) {
        myPostFetch(<?=json_encode(url('change-avoid'))?>, {id, status}, callback);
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


    function initChangeAvoidBtn(btn, status, removeClass, addClass, onChangeStatus, textForChange) {
        const clickEvent = () => changeAvoidFetch(btn.dataset.id, status, callback)
        const callback = (data) => {
            if (data["error"]) {
                showError(data["message"])
            } else {
                showSuccess(data["message"]);
                btn.classList.add(addClass);
                btn.classList.remove(removeClass);
                btn.innerHTML = textForChange;
                btn.removeEventListener("click", clickEvent);
                onChangeStatus(btn);
            }
        }
        btn.addEventListener("click", clickEvent)
    }

    function initHideEvent(btn) {
        initChangeAvoidBtn(btn, true, "btn-success", "btn-danger", initShowEvent, `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                     class="bi bi-eye-slash-fill" viewBox="0 0 16 16">
                    <path
                        d="m10.79 12.912-1.614-1.615a3.5 3.5 0 0 1-4.474-4.474l-2.06-2.06C.938 6.278 0 8 0 8s3 5.5 8 5.5a7.029 7.029 0 0 0 2.79-.588zM5.21 3.088A7.028 7.028 0 0 1 8 2.5c5 0 8 5.5 8 5.5s-.939 1.721-2.641 3.238l-2.062-2.062a3.5 3.5 0 0 0-4.474-4.474L5.21 3.089z"/>
                    <path
                        d="M5.525 7.646a2.5 2.5 0 0 0 2.829 2.829l-2.83-2.829zm4.95.708-2.829-2.83a2.5 2.5 0 0 1 2.829 2.829zm3.171 6-12-12 .708-.708 12 12-.708.708z"/>
                </svg>`);
    }

    function initShowEvent(btn) {
        initChangeAvoidBtn(btn, false, "btn-danger", "btn-success", initHideEvent, `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-eye" viewBox="0 0 16 16">
  <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
  <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
</svg>`);
    }


    function showError(message) {
        activateMessage(message, "danger");
    }

    function showSuccess(message) {
        activateMessage(message, "success");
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

    function handleChangePriority(elem, id, prevValue){
        console.log(Number(elem.value)<1||!elem.value||prevValue == elem.value)
        console.log(Number(elem.value)<1||!elem.value)
        console.log(Number(elem.value)<1)
        if(Number(elem.value)<1||!elem.value||prevValue == elem.value) return;

        const callback = (data) => {
            if (data["error"]) {
                showError(data["message"])
            } else {
                showSuccess(data["message"]);
            }
        }
        console.log("sended")
        myPostFetch(<?=json_encode(url('change-priority'))?>, {id, priority: elem.value}, callback);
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
    document.querySelectorAll(".hide-account").forEach(initHideEvent);
    document.querySelectorAll(".show-account").forEach(initShowEvent);
</script>
@include('layouts.footer')
