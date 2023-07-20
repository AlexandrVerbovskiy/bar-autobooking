const hiddenSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-eye-slash-fill" viewBox="0 0 16 16">
  <path d="m10.79 12.912-1.614-1.615a3.5 3.5 0 0 1-4.474-4.474l-2.06-2.06C.938 6.278 0 8 0 8s3 5.5 8 5.5a7.029 7.029 0 0 0 2.79-.588zM5.21 3.088A7.028 7.028 0 0 1 8 2.5c5 0 8 5.5 8 5.5s-.939 1.721-2.641 3.238l-2.062-2.062a3.5 3.5 0 0 0-4.474-4.474L5.21 3.089z"/>
  <path d="M5.525 7.646a2.5 2.5 0 0 0 2.829 2.829l-2.83-2.829zm4.95.708-2.829-2.83a2.5 2.5 0 0 1 2.829 2.829zm3.171 6-12-12 .708-.708 12 12-.708.708z"/>
</svg>`;

const shownSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-eye" viewBox="0 0 16 16">
  <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
  <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
</svg>`;

const editSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-pencil" viewBox="0 0 16 16">
  <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325z"/>
</svg>`;

const deleteSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-trash3-fill" viewBox="0 0 16 16">
  <path d="M11 1.5v1h3.5a.5.5 0 0 1 0 1h-.538l-.853 10.66A2 2 0 0 1 11.115 16h-6.23a2 2 0 0 1-1.994-1.84L2.038 3.5H1.5a.5.5 0 0 1 0-1H5v-1A1.5 1.5 0 0 1 6.5 0h3A1.5 1.5 0 0 1 11 1.5Zm-5 0v1h4v-1a.5.5 0 0 0-.5-.5h-3a.5.5 0 0 0-.5.5ZM4.5 5.029l.5 8.5a.5.5 0 1 0 .998-.06l-.5-8.5a.5.5 0 1 0-.998.06Zm6.53-.528a.5.5 0 0 0-.528.47l-.5 8.5a.5.5 0 0 0 .998.058l.5-8.5a.5.5 0 0 0-.47-.528ZM8 4.5a.5.5 0 0 0-.5.5v8.5a.5.5 0 0 0 1 0V5a.5.5 0 0 0-.5-.5Z"/>
</svg>`;

const viewSvg = `<svg width="16px" height="16px" viewBox="0 0 16 16" class="bi bi-search" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
  <path fill-rule="evenodd" d="M10.442 10.442a1 1 0 0 1 1.415 0l3.85 3.85a1 1 0 0 1-1.414 1.415l-3.85-3.85a1 1 0 0 1 0-1.415z"/>
  <path fill-rule="evenodd" d="M6.5 12a5.5 5.5 0 1 0 0-11 5.5 5.5 0 0 0 0 11zM13 6.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0z"/>
</svg>`;

const logSvg = `<svg width="20px" height="20px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
<path d="M20 14V7C20 5.34315 18.6569 4 17 4H7C5.34315 4 4 5.34315 4 7V17C4 18.6569 5.34315 20 7 20H13.5M20 14L13.5 20M20 14H15.5C14.3954 14 13.5 14.8954 13.5 16V20" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
<path d="M8 8H16" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
<path d="M8 12H12" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
</svg>`;

const resetSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-counterclockwise" viewBox="0 0 16 16">
  <path fill-rule="evenodd" d="M8 3a5 5 0 1 1-4.546 2.914.5.5 0 0 0-.908-.417A6 6 0 1 0 8 2v1z"/>
  <path d="M8 4.466V.534a.25.25 0 0 0-.41-.192L5.23 2.308a.25.25 0 0 0 0 .384l2.36 1.966A.25.25 0 0 0 8 4.466z"/>
</svg>`;

const checkBookingDvg = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-building-check" viewBox="0 0 16 16">
  <path d="M12.5 16a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm1.679-4.493-1.335 2.226a.75.75 0 0 1-1.174.144l-.774-.773a.5.5 0 0 1 .708-.708l.547.548 1.17-1.951a.5.5 0 1 1 .858.514Z"/>
  <path d="M2 1a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6.5a.5.5 0 0 1-1 0V1H3v14h3v-2.5a.5.5 0 0 1 .5-.5H8v4H3a1 1 0 0 1-1-1V1Z"/>
  <path d="M4.5 2a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1Zm3 0a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1Zm3 0a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1Zm-6 3a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1Zm3 0a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1Zm3 0a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1Zm-6 3a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1Zm3 0a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1Z"/>
</svg>`;

function formatDate(date) {
    if (!date) return "";
    let res = date.split(":");
    if (res.length > 2) res = res[0] + ":" + res[1];
    else res = res[0];
    return res;
}

function proxyHideBtnInner(hidden) {
    return (hidden ? hiddenSvg : shownSvg);
}

function proxyHideClass(hidden) {
    return hidden ? "btn-danger" : "btn-success";
}

function strReplacer(elem) {
    elem = elem.replaceAll("<", "&lt;");
    elem = elem.replaceAll(">", "&gt;");
    return elem;
}

//elements templates
function proxyRow(onFieldClick, onFieldInputChange, onFieldInputBlur, onFieldHiddenClick, elem = null) {
    let id = "";
    let login = "";
    let password = "";
    let address = "";
    let hidden = 0;
    let countBlocked = 0;
    //let lastError = null;
    let inputActive = true;
    if (elem != null) {
        id = elem["id"] ?? "";
        login = elem["login"];
        password = elem["password"];
        address = elem["address"];
        hidden = elem["hidden"] ? 1 : 0;
        //lastError = elem["error"] ?? null;
        inputActive = elem["inputActive"] ?? false;
        countBlocked = elem["count_blocked"] ?? 0;
    }

    const idIInput = id ? `<input type="hidden" name="id" value="${id}">` : ``;
    const inputStyles = (id || !inputActive) ? "display: none" : "display: inline";
    const spanStyles = ((id || !inputActive) ? "display: inline;" : "display: none;") + " width: 100%; height: 21px; cursor: pointer;";
    let error = "<div class=\"empty\"></div>";
    if (hidden) {
        if (countBlocked == 10) error = ` <div class="text-danger">The proxy is not correct</div>`;
        else if (countBlocked > 0) error = `<div class="text-danger">Proxy check is in progress, it takes some time</div>`;
    }

    return `<tr class="proxy">
                <td><div class="proxy-field vertical-center">${idIInput}
                    <input onchange="${onFieldInputChange}(this)" onblur="${onFieldInputBlur}(this)" type="text"
                        style="${inputStyles}" placeholder="login" name="login" value="${login}">
                    <span style="${spanStyles}" ondblclick="${onFieldClick}(this)">${login}</span>
                </div></td>
                <td><div class="proxy-field vertical-center">
                    <input onchange="${onFieldInputChange}(this)" onblur="${onFieldInputBlur}(this)" type="text"
                        style="${inputStyles}" placeholder="password" name="password" value="${password}">
                    <span style="${spanStyles}" ondblclick="${onFieldClick}(this)">${password}</span>
                </div></td>
                <td><div class="proxy-field vertical-center">
                    <input onchange="${onFieldInputChange}(this)" onblur="${onFieldInputBlur}(this)" type="text"
                        style="${inputStyles}" placeholder="address" name="address" value="${address}">
                    <span style="${spanStyles}" ondblclick="${onFieldClick}(this)">${address}</span>
                </div></td>
                <td class="last-error">${error}</td>
                <td>
                    <div class="actions">
                        <input type="hidden" name="hidden" value="${hidden}">
                        <button class="btn ${proxyHideClass(hidden)} action-btn change-hidden-proxy-btn" onclick="${onFieldHiddenClick}(this)">${proxyHideBtnInner(hidden)}</button>
                        <button class="btn btn-danger action-btn delete-proxy-btn" onclick="this.closest('.proxy').remove()"><div>-</div></button>
                    </div>
                </td>
            </tr>`;
}

function deleteModal(id, email) {
    return `<div class="modal fade" id="deleteModal_${id}" tabindex="-1" style="display: none;" aria-hidden="true">
                <div class="modal-dialog modal-xl">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Delete modal</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">Do you really want to delete the account with mail <b>${email}</b></div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-danger" onclick="onAcceptedDelete(this, ${id})">Delete</button>
                        </div>
                    </div>
                </div>
            </div>`;
}

function changeTypeBtn(id, avoid = false, onClick) {
    const btn = document.createElement("BUTTON");
    if (avoid) {
        btn.className = "btn action-btn btn-danger";
        btn.innerHTML = hiddenSvg;
    } else {
        btn.className = "btn action-btn btn-success";
        btn.innerHTML = shownSvg;
    }

    btn.dataset.id = id;

    const callback = data => {
        if (data["status"]) {
            btn.classList.add("btn-danger");
            btn.classList.remove("btn-success");
            btn.innerHTML = hiddenSvg;
        } else {
            btn.classList.add("btn-success");
            btn.classList.remove("btn-danger");
            btn.innerHTML = shownSvg;
        }
    }

    btn.title = "Hide or show account from queue which check accounts every time";
    btn.addEventListener("click", () => onClick(id, callback))
    return btn;
}

function editBtn(id) {
    const btn = document.createElement("A");
    btn.className = "btn btn-primary edit-account action-btn";
    btn.innerHTML = editSvg;
    btn.href = window.location.origin + "/account-edit/" + id;
    btn.title = "Change account info in bot";
    return btn;
}

function logBtn(id) {
    const btn = document.createElement("A");
    btn.className = "btn btn-primary action-btn";
    btn.style.paddingLeft = "0";
    btn.style.paddingRight = "0";
    btn.innerHTML = logSvg;
    btn.href = window.location.origin + "/account/" + id;
    btn.title = "Check account logs";
    return btn;
}

function checkBookingBtn(id, email, handleCheckAppointments) {
    const btn = document.createElement("BUTTON");
    btn.className = "btn btn-warning action-btn";
    btn.style.paddingLeft = "0";
    btn.style.paddingRight = "0";
    btn.innerHTML = checkBookingDvg;
    btn.addEventListener("click", e => handleCheckAppointments(id, email));
    btn.title = "Show actual appointment time on site for this account";
    return btn;
}

function deleteBtn(id) {
    const btn = document.createElement("BUTTON");
    btn.className = "btn btn-danger delete-account action-btn";
    btn.innerHTML = deleteSvg;
    btn.dataset.id = id;
    btn.dataset.bsToggle = "modal";
    btn.dataset.bsTarget = "#deleteModal_" + id;
    btn.title = "Delete account from bot";
    return btn;
}


function resetBtn(id, onSelectType) {
    const btn = document.createElement("BUTTON");
    btn.className = "btn btn-success reset-appointment action-btn";
    btn.innerHTML = resetSvg;
    btn.dataset.id = id;
    btn.title = "Reset account status from reschedule to schedule";
    btn.onclick = () => {
        const popper = document.querySelector(`.type-reset-popup[data-id='${id}']`);
        if (!popper || popper.classList.contains("active")) return;
        popper.classList.add("active");
        document.querySelector(".type-reset-popup-wrapper").classList.add("active");
    };

    const popup = resetPopup(id, onSelectType, btn)
    btn.appendChild(popup);
    return btn;
}

function resetPopup(id, onClick, trigger) {
    const btn1 = document.createElement("BUTTON");
    btn1.innerHTML = "Only first";
    btn1.dataset.id = id;
    btn1.onclick = () => onClick(id, 1, trigger);

    const btn2 = document.createElement("BUTTON");
    btn2.innerHTML = "All";
    btn2.dataset.id = id;
    btn2.onclick = () => onClick(id, 2, trigger);

    const popup = document.createElement("DIV");
    popup.classList = "type-reset-popup";
    popup.dataset.id = id;
    popup.appendChild(btn1);
    popup.appendChild(btn2);
    return popup;
}

function unactiveResetBtn() {
    const btn = document.createElement("BUTTON");
    btn.className = "btn btn-secondary action-btn";
    btn.innerHTML = resetSvg;
    btn.disabled = true;
    btn.title = "";
    return btn;
}

function citySelect(id, city, onChange) {
    const jerusalem = document.createElement("OPTION");
    jerusalem.innerHTML = "Jerusalem";
    jerusalem.value = "Jerusalem";

    const telAviv = document.createElement("OPTION");
    telAviv.innerHTML = "Tel Aviv";
    telAviv.value = "Tel Aviv";

    const any = document.createElement("OPTION");
    any.innerHTML = "Any";
    any.value = "";


    if (!city) {
        any.selected = true;
    } else if (city && city.toLowerCase() == "jerusalem") {
        jerusalem.selected = true;
    } else if (city && city.toLowerCase() == "tel aviv") {
        telAviv.selected = true;
    }

    const select = document.createElement("SELECT");
    select.id = "city_select";
    select.appendChild(any);
    select.appendChild(jerusalem);
    select.appendChild(telAviv);
    select.onchange = (e) => onChange(id, e.target.value);

    return select;
}

function trElement(changeAvoidAccount, resetScheduleType, changeCity, handleChangeDuration, checkAppointments, activatePriorityPopup, data) {
    const tr = document.createElement("TR");
    tr.dataset.id = data['id'];
    tr.dataset.email = data['email'];
    tr.style.height = "50px";
    tr.style.color = data['fetching_now'] == 1 ? 'lightgreen' : 'black';

    const paidTypeHTML = data['paid_type'] == "unpaid" ? "Notifications" : (data['booked'] ? "Notifications" : "Booking");
    let paidTypeAttributes = data['paid_type'] == "paid" ? `onclick="changeAlgoType(this, ${data['id']})" ` : "";
    paidTypeAttributes += data['paid_type'] == "paid" ? `style="cursor: pointer" ` : "";

    const scheduleType = data['paid_type'] == "paid" ? (data['schedule_type'] ? data['schedule_type'] : "unknown") : "-";
    const turboMode = data["turbo_mode_duration_hours"] != 0 && data["normal_mode"] == 0 && data['paid_type'] == "paid";

    const emailTd = document.createElement("td");
    emailTd.addEventListener("dblclick", () => activatePriorityPopup(data['id'], data['priority'], data['email']));
    emailTd.innerHTML = data['email']
    emailTd.style.cursor = "pointer";
    if (turboMode) emailTd.innerHTML += `<i title="the paid account is in turbo mode" class="fas fa-fire" style="cursor:pointer; color: #fd9d35!important;"></i>`;


    tr.insertAdjacentHTML("afterbegin", `<td>${data['priority']}</td>`);
    tr.appendChild(emailTd);
    tr.insertAdjacentHTML("beforeend", `
        <td>${data['paid_type'] || "-"}</td>
         <td class="date">${formatDate(data['date'])}</td>
         <td>${formatDate(data['finded_date']) || "-"}</td>
         <td>${data['finded_city'] || "-"}</td>
         <td>${data['success'] === null ? "unknown" : (data['success'] ? "success" : "error")}</td>
         <td class="schedule-type">${scheduleType}</td>
         <td ${paidTypeAttributes}>${paidTypeHTML}</td>
    `);

    const cityTd = document.createElement("TD");
    cityTd.appendChild(citySelect(data['id'], data['city'], changeCity));

    const actionTd = document.createElement("TD");
    const actionDiv = document.createElement("DIV");
    actionDiv.classList.add("actions");

    actionDiv.appendChild(logBtn(data['id']));
    actionDiv.appendChild(changeTypeBtn(data['id'], data['avoid'], changeAvoidAccount));
    actionDiv.appendChild(editBtn(data['id']));

    if (scheduleType == "reschedule") {
        const btn = resetBtn(data['id'], resetScheduleType);
        actionDiv.appendChild(btn);
    } else {
        actionDiv.appendChild(unactiveResetBtn());
    }

    actionDiv.appendChild(deleteBtn(data['id']));
    actionDiv.insertAdjacentHTML("beforeend", deleteModal(data['id'], data['email']));
    actionDiv.appendChild(checkBookingBtn(data['id'], data['email'], checkAppointments));
    actionTd.appendChild(actionDiv);

    const normalTd = document.createElement("TD");
    const turboTd = document.createElement("TD");
    normalTd.innerHTML = `<input onchange="handleChangeDuration(this, ${data['id']}, 'normal')" date-prev-value="${data['normal_mode_duration_hours'] ?? ''}" type="number" value="${data['normal_mode_duration_hours'] ?? '0'}" min="0" class="duration">`;
    turboTd.innerHTML = `<input onchange="handleChangeDuration(this, ${data['id']}, 'turbo')" date-prev-value="${data['turbo_mode_duration_hours'] ?? ''}" type="number" value="${data['turbo_mode_duration_hours'] ?? '0'}" min="0" class="duration">`;

    tr.appendChild(cityTd);
    tr.appendChild(normalTd);
    tr.appendChild(turboTd);
    tr.appendChild(actionTd);
    return tr;
}

//elements templates
