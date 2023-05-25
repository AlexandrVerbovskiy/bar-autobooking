@php
    if(!isset($success_keys)) $success_keys = [];
    if(!isset($errors_keys)) $errors_keys = [];

    if(!isset($filter)) $filter = true;
@endphp

<link href="{{asset("assets/plugins/datatable/css/dataTables.bootstrap5.min.css")}}" rel="stylesheet"/>
<style>
    td {
        text-align: center !important;
    }

    th {
        cursor: pointer;
    }
</style>
<div class="card radius-10 w-100">
    <div class="card-header bg-transparent">
        <div class="d-flex align-items-center">
            <h6 class="mb-2 mt-2" style="font-weight: 900;">Logs</h6>

            <div class="ms-auto d-flex">
                <div id="filter" class="dataTables_filter" style="margin-right: 10px;">
                    <label style="display: flex; align-items: center; justify-content: flex-end;">
                        <span style="margin-right: 6px;">Search:</span>
                        <input
                            value=""
                            type="search"
                            name="search"
                            class="form-control form-control-sm"
                            placeholder=""
                            aria-controls="example" style="width: 200px;"></label>
                </div>
                <select class="form-select-sm" name="interval_type">
                    <option value="day">Per day</option>
                    <option value="week">Per week</option>
                    <option value="month">Per month</option>
                    <option value="all">Per all time</option>
                </select>
            </div>
        </div>

    </div>
    <div class="card-body">
        <div class="row" data-toggle="buttons" style="padding-left: 0.75rem; padding-right: 0.75rem;">
            <label class="col-6 btn btn-success active" id="success_label">
                <input type="radio" name="options" id="success_table" checked style="display: none;"> Successes
                Logs
            </label>
            <label class="col-6 btn btn-danger" id="error_label">
                <input type="radio" name="options" id="error_table" style="display: none;"> Errors Logs
            </label>
        </div>
        <div class="row" style="max-width: 100%;overflow-x: auto; margin: 0;">
            <div class="col-sm-12" style="padding: 0; margin: 0;">
                <table class="table table-striped table-bordered dataTable" id="success">
                    <thead>
                    <tr>
                        <th width="10%" class="sorting_desc" data-sort="id">ID</th>
                        @foreach($success_keys as $key)
                            <th data-sort="{{$key["key"]}}">{{$key["title"]}}</th>
                        @endforeach
                        <th data-sort="available_date">Available Date</th>
                        <th data-sort="available_city">Available City</th>
                        <th width="20%" data-sort="start_operation_time">Start date</th>
                        <th width="20%" data-sort="created_at">End date</th>
                    </tr>
                    </thead>
                    <tbody></tbody>
                </table>
                <table class="table table-striped table-bordered dataTable" id="error" style="display: none;">
                    <thead>
                    <tr>
                        <th width="10%" class="sorting_desc" data-sort="id">ID</th>
                        @foreach($errors_keys as $key)
                            <th data-sort="{{$key["key"]}}">{{$key["title"]}}</th>
                        @endforeach
                        <th data-sort="error_message">Message</th>
                        <th width="20%" data-sort="start_operation_time">Start date</th>
                        <th width="20%" data-sort="created_at">End date</th>
                    </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <div class="loader hidden"></div>
        </div>
    </div>
</div>

<script>
    let type = "success";
    const customSuccessKeys = @json(array_map(fn($elem) => $elem["key"], $success_keys));
    const customErrorsKeys = @json(array_map(fn($elem) => $elem["key"], $errors_keys));
    const successKeys = ["id", ...customSuccessKeys, "available_date", "available_city", "start_operation_time", "created_at"];
    const errorsKeys = ["id", ...customErrorsKeys, "error_message", "start_operation_time", "created_at"];

    const logs = {
        "success": {
            keys: successKeys,
            data: [],
            canShowMore: true,
            start: 0,
            orderType: "desc",
            orderKey: "id",
            timeIntervalType: "day",
            filter:""
        },
        "error": {
            keys: errorsKeys,
            data: [],
            canShowMore: true,
            start: 0,
            orderType: "desc",
            orderKey: "id",
            timeIntervalType: "day",
            filter:""
        }
    }

    function convertDate(dateString) {
        if(!dateString) return "";
        if (dateString.includes(" ")) {
            dateString = dateString.replace(" ", "T");
            dateString = dateString + ".000000Z";
        }

        const dateObj = new Date(dateString);
        const date = dateObj.toLocaleDateString();
        const time = dateObj.toLocaleTimeString();
        return `${date} ${time}`;
    }

    function buildRows(type, rows) {
        const table = document.querySelector("#" + type + " tbody");
        rows.forEach(row => {
            table.innerHTML += `<tr>
                    ${logs[type]['keys'].map(key => `<td>${(key == "created_at" || key == "start_operation_time") ? convertDate(row[key]) : row[key] ?? "unknown"}</td>`).join("")}
                </tr>`;
        })
    }

    function getLogs(localType) {
        if (!logs[localType]['canShowMore']) return;
        logs[localType]['canShowMore'] = false;

        let url = '{{$get_link}}';
        url += "?logs_type=" + localType;
        url += "&start=" + logs[localType]['start'];
        url += "&order_by=" + logs[localType]['orderKey'];
        url += "&order_type=" + logs[localType]['orderType'];
        url += "&interval_type=" + logs[localType]['timeIntervalType'];
        url += "&filter=" + encodeURIComponent(logs[localType]['filter']);

        get(url, data => {
            logs[localType]['canShowMore'] = data["can_show_more"];
            logs[localType]['start'] += data["data"].length;
            logs[localType]['data'] = {...logs[localType]['data'], ...data["data"]};
            console.log("getted");
            buildRows(localType, data["data"]);
        })
    }

    function onChangeLogsType(localType) {
        type = localType;
        if (logs[type]['data'].length < 1 && logs[type]['canShowMore']) getLogs(type);
        document.querySelector("[name='interval_type']").value = logs[type]['timeIntervalType'];
        document.querySelector("#filter input").value = logs[type]['filter'];
    }

    function logsReset() {
        console.log("reset");
        logs[type]["data"] = [];
        logs[type]["start"] = 0;
        logs[type]["canShowMore"] = true;
        document.querySelector("#" + type + " tbody").innerHTML = "";
        getLogs(type);
    }

    let windowHeight = $(window).height();
    $(document).on('scroll', function () {
        $('.loader').each(function () {
            let self = $(this),
                height = self.offset().top + self.height();
            if ($(document).scrollTop() + windowHeight >= height - 10) {
                getLogs(type);
            }
        });
    });

    onChangeLogsType(type);

    document.querySelectorAll("th").forEach(elem => {
        elem.addEventListener("click", e => {
            logs[type]["orderKey"] = e.target.dataset.sort;
            if (e.target.classList.contains("sorting_asc")) {
                e.target.classList.add("sorting_desc")
                e.target.classList.remove("sorting_asc")
                logs[type]["orderType"] = "desc";
            } else if (e.target.classList.contains("sorting_desc")) {
                e.target.classList.add("sorting_asc")
                e.target.classList.remove("sorting_desc")
                logs[type]["orderType"] = "asc";
            } else {
                document.querySelector("#" + type + " .sorting_desc")?.classList?.remove("sorting_desc");
                document.querySelector("#" + type + " .sorting_asc")?.classList?.remove("sorting_asc");
                e.target.classList.add("sorting_desc")
                logs[type]["orderType"] = "desc";
            }
            logsReset();
        })
    })

    document.querySelector("[name='interval_type']").addEventListener("change", e => {
        logs[type]['timeIntervalType'] = e.target.value;
        logsReset();
    })

    document.querySelector("#filter input").addEventListener("change", e=>{
        logs[type]['filter'] = e.target.value;
        logsReset();
    })
</script>

<script>
    //tables swapper
    $(document).ready(function () {
        // Show successes table by default
        $('#success').show();
        $('#error').hide();

        // Handle toggle button click events
        $('input[type="radio"]').click(function () {
            const selectedTable = $(this).attr('id').replace('_table', '');
            onChangeLogsType(selectedTable);
            $('#' + selectedTable).show();
            $('#' + selectedTable + '_label').addClass("active");

            const unselectedTable = (selectedTable === 'success') ? 'error' : 'success';
            $('#' + unselectedTable).hide();
            $('#' + unselectedTable + '_label').removeClass('active');
        });
    });
</script>
