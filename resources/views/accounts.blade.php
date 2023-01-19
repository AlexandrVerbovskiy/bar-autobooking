@include('layouts.header')
<div
    class="relative items-top min-h-screen py-4 sm:pt-0"
>
    <div class="container">
        <div>
            <div id="form_place"></div>

            <div style="display: flex; justify-content: flex-end;">
                <button id="add_account" class="btn btn-primary">Add account</button>
            </div>
        </div>

        <div class="d-flex justify-content-center">
            <table class="table">
                <tr style="height: 50px;">
                    <th>Id</th>
                    <th>Email</th>
                    <th>Passport</th>
                    <th>Actions</th>
                </tr>
                @foreach ($accounts as $account)
                    @include('layouts.account_row', ['id' => $account['id'], 'email'=>$account['email'], 'passport'=>$account['passport']])
                @endforeach
            </table>
        </div>
    </div>
</div>

<script>
    function trElement(data) {
        const tr = document.createElement("TR");
        tr.style.height = "50px";
        tr.innerHTML =
            `<td>${data['id']}</td>
             <td>${data['email']}</td>
             <td>${data['passport']}</td>`;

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
        let form = `<form id="account_form" style="border:1px solid #b5b5b5; padding:20px; border-radius: 10px; position:relative;">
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
                <label for="exampleInputPassword1">Passport</label>
                <input name="passport" type="text" class="form-control" placeholder="Enter passport">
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
        const passport = row.querySelectorAll("td")[2].innerText;
        const id = row.querySelectorAll("td")[0].innerText;
        document.querySelector("#account_form input[name=id]").value = id;
        document.querySelector("#account_form input[name=email]").value = email;
        document.querySelector("#account_form input[name=passport]").value = passport;
    }

    function saveFetch(callback) {
        const email = document.querySelector("#account_form input[name=email]").value;
        const passport = document.querySelector("#account_form input[name=passport]").value;
        let id = null;

        if (document.querySelector("#account_form input[name=id]")) {
            id = document.querySelector("#account_form input[name=id]").value;
        }

        fetch(<?=json_encode(url('api/save'))?>, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                email, passport, id
            })
        }).then(res => res.json()).then(callback).catch(e => console.log(e.message))
    }

    function deleteFetch(id, callback) {
        fetch(<?=json_encode(url('api/delete'))?>, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({id})
        }).then(res => res.json()).then(callback).catch(e => console.log(e.message))
    }

    function initEditEvent(btn) {
        btn.addEventListener("click", () => {
            const callback = data => {
                if (data["error"]) {
                    showError(data["message"])
                } else {
                    if (data["message"]) {
                        showSuccess(data["message"]);
                        btn.parentElement.parentElement.replaceWith(trElement(data["data"]));
                        document.querySelector("#account_form").innerHTML = "";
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
