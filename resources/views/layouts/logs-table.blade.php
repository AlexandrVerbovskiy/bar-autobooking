@php
    if(!isset($success_keys)) $success_keys = [];
    if(!isset($errors_keys)) $errors_keys = [];

    if(!isset($filter)) $filter = false;
@endphp

<link href="{{asset("assets/plugins/datatable/css/dataTables.bootstrap5.min.css")}}" rel="stylesheet"/>
<style>
    .date-inputs span {
        display: none;
    }

    .date-inputs span.line {
        display: inline;
    }

    @media (max-width: 992px) {
        .date-inputs span {
            display: inline;
        }

        .date-inputs span.line {
            display: none;
        }
    }
</style>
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
        <div class="d-flex align-items-center" style="flex-wrap: wrap;">
            <h6 class="mb-2 mt-2" style="font-weight: 900; margin-right: 10px;">Logs</h6>

            <div class="ms-auto d-flex">
                <div id="filter" class="dataTables_filter" style="margin-right: 10px; display: flex; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; justify-content: flex-end; margin-right: 10px;">
                        <span style="margin-right: 6px;">Mode:</span>
                        <select name="mode_type" class="form-control form-control-sm" style="width: 100px;">
                            <option value="all">All</option>
                            <option value="normal">Normal</option>
                            <option value="turbo">Turbo</option>
                        </select>
                    </label>
                    <label style="display: flex; align-items: center; flex-wrap: wrap;">
                        <span style="margin-right: 6px;">Search:</span>
                        @if($filter)
                            <input
                                    value=""
                                    type="search"
                                    name="search"
                                    class="form-control form-control-sm"
                                    placeholder="email"
                                    aria-controls="example" style="width: 200px; margin-right: 10px;">
                        @endif
                        <div class="date-inputs" style="display: flex; align-items: center; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; margin-right: 10px;"><span
                                        style="margin-right: 6px;">From:</span>
                                <input type="text" name="start_from" class="date-input form-control form-control-sm"
                                       placeholder="from">
                            </div>
                            <span class="line" style="margin-right: 10px;">-</span>
                            <div style="display: flex; align-items: center;"><span style="margin-right: 6px;">To:</span>
                                <input type="text" name="start_to" class="date-input form-control form-control-sm"
                                       placeholder="to">
                            </div>
                        </div>
                    </label>

                </div>
                <!--<select class="form-select-sm" name="interval_type">
                    <option value="day">Per day</option>
                    <option value="week">Per week</option>
                    <option value="month">Per month</option>
                    <option value="all">Per all time</option>
                </select>-->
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

                        <th data-sort="mode_type">Mode type</th>
                        <th data-sort="available_date">Available Date</th>
                        <th data-sort="available_city">Available City</th>
                        <th data-sort="triggered_date">Triggered Date</th>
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

                        <th data-sort="mode_type">Mode type</th>
                        <th data-sort="error_message">Message</th>
                        <th data-sort="triggered_date">Triggered Date</th>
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
    //pattern="^(?:(?:19|20)\d{2})-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])(?:\s\d{2}:\d{2}:\d{2})?$"
    let type = "success";
    let timezoneOffset = null;
    const customSuccessKeys = @json(array_map(fn($elem) => $elem["key"], $success_keys));
    const customErrorsKeys = @json(array_map(fn($elem) => $elem["key"], $errors_keys));
    const successKeys = ["id", ...customSuccessKeys, "mode_type", "available_date", "available_city", "triggered_date", "start_operation_time", "created_at_micro"];
    const errorsKeys = ["id", ...customErrorsKeys, "mode_type", "error_message", "triggered_date", "start_operation_time", "created_at_micro"];
    let diffTime = null;

    const logs = {
        "success": {
            keys: successKeys,
            data: [],
            canShowMore: true,
            start: 0,
            orderType: "desc",
            orderKey: "id",
            timeIntervalType: "all",
            modeType: "all",
            filter: "",
            startFrom: "",
            startTo: ""
        },
        "error": {
            keys: errorsKeys,
            data: [],
            canShowMore: true,
            start: 0,
            orderType: "desc",
            orderKey: "id",
            timeIntervalType: "all",
            modeType: "all",
            filter: "",
            startFrom: "",
            startTo: ""
        }
    }

    function convertDate(dateString) {
        if (!dateString) return "";
        if (dateString.includes(" ")) {
            dateString = dateString.replace(" ", "T");
            dateString = dateString + ".000000Z";
        }

        const [dateTimePart, microsecondsPart] = dateString.split(".");
        const formattedMicroseconds = microsecondsPart.padEnd(6, "0").slice(0, 1);
        const dateObj = new Date(dateTimePart);
        dateObj.setHours(dateObj.getHours() + diffTime);

        const dateOptions = {year: 'numeric', month: '2-digit', day: '2-digit'};
        const timeOptions = {hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false};

        const date = dateObj.toLocaleDateString(undefined, dateOptions);
        const time = dateObj.toLocaleTimeString(undefined, timeOptions);

        timezoneOffset = dateObj.getTimezoneOffset();

        return `${date} ${time}.${formattedMicroseconds}`;
    }

    function buildRows(type, rows) {
        const table = document.querySelector("#" + type + " tbody");
        rows.forEach(row => {
            table.innerHTML += `<tr>
                    ${logs[type]['keys'].map(key => `<td>${(key == "created_at_micro" || key == "start_operation_time") ? convertDate(row[key]) : row[key] ?? "-"}</td>`).join("")}
                </tr>`;
        })
    }

    function nowDate() {
        const date = new Date();
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');

        return `${year}-${month}-${day} ${hours}:${minutes}`;
    }

    function getLogs(localType) {
        const convertDate = (date) => {
            const year = date.getFullYear();
            const month = ('0' + (date.getMonth() + 1)).slice(-2);
            const day = ('0' + date.getDate()).slice(-2);
            const hours = ('0' + date.getHours()).slice(-2);
            const minutes = ('0' + date.getMinutes()).slice(-2);
            const seconds = ('0' + date.getSeconds()).slice(-2);
            return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
        }

        if (!logs[localType]['canShowMore']) return;
        logs[localType]['canShowMore'] = false;

        let url = '{{$get_link}}';
        url += "?logs_type=" + localType;
        url += "&start=" + logs[localType]['start'];
        url += "&order_by=" + logs[localType]['orderKey'];
        url += "&order_type=" + logs[localType]['orderType'];
        url += "&interval_type=" + logs[localType]['timeIntervalType'];
        url += "&filter=" + encodeURIComponent(logs[localType]['filter']);
        url += "&mode_type=" + logs[localType]['modeType'];

        let local = timezoneOffset ? timezoneOffset : 0;
        let startFrom = "";
        let startTo = "";

        if (logs[localType]['startFrom']) {
            if (logs[localType]['startFrom'].includes(" ")) {
                startFrom = logs[localType]['startFrom'];
            } else {
                startFrom = logs[localType]['startFrom'] + " 00:00:00";
            }

            startFrom = new Date(new Date(startFrom).getTime() + local * 60 * 1000);
            startFrom = convertDate(startFrom);
        }

        if (logs[localType]['startTo']) {
            if (logs[localType]['startTo'].includes(" ")) {
                startTo = logs[localType]['startTo'];
            } else {
                startTo = logs[localType]['startTo'] + " 23:59:59";
            }

            startTo = new Date(new Date(startTo).getTime() + local * 60 * 1000);
            startTo = convertDate(startTo);
        }

        url += "&start_from=" + encodeURIComponent(startFrom);
        url += "&start_to=" + encodeURIComponent(startTo);


        const getLogs = () => {
            get(url, data => {
                logs[localType]['canShowMore'] = data["can_show_more"];
                logs[localType]['start'] += data["data"].length;
                logs[localType]['data'] = {...logs[localType]['data'], ...data["data"]};
                buildRows(localType, data["data"]);
            });
        }

        if (diffTime === null) {
            get('/get-time-diff?client_time=' + encodeURIComponent(nowDate()), data => {
                diffTime = data;
                getLogs();
            });
        } else {
            getLogs();
        }

    }

    function onChangeLogsType(localType) {
        type = localType;
        if (logs[type]['data'].length < 1 && logs[type]['canShowMore']) getLogs(type);
        if (document.querySelector("[name='interval_type']")) document.querySelector("[name='interval_type']").value = logs[type]['timeIntervalType'];
        if (document.querySelector("#filter [name=search]")) document.querySelector("#filter [name=search]").value = logs[type]['filter'];
        document.querySelector("#filter [name=start_from]").value = logs[type]['startFrom'];
        document.querySelector("#filter [name=start_to]").value = logs[type]['startTo'];
        document.querySelector("#filter [name=mode_type]").value = logs[type]['modeType'];
    }

    function logsReset() {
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

    if (document.querySelector("[name='interval_type']")) document.querySelector("[name='interval_type']").addEventListener("change", e => {
        logs[type]['timeIntervalType'] = e.target.value;
        logsReset();
    })

    if (document.querySelector("[name='search']")) document.querySelector("#filter [name=search]").addEventListener("change", e => {
        logs[type]['filter'] = e.target.value;
        logsReset();
    })

    document.querySelector("#filter [name=start_from]").addEventListener("change", e => {
        logs[type]['startFrom'] = e.target.value;
        logsReset();
    })

    document.querySelector("#filter [name=start_to]").addEventListener("change", e => {
        logs[type]['startTo'] = e.target.value;
        logsReset();
    })

    document.querySelector("#filter [name=mode_type]").addEventListener("change", e => {
        logs[type]['modeType'] = e.target.value;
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

<script>
    flatpickr("[name=start_to]", {
        enableTime: true,
        enableSeconds: true,
        dateFormat: "Y-m-d H:i:S",
    });

    flatpickr("[name=start_from]", {
        enableTime: true,
        enableSeconds: true,
        dateFormat: "Y-m-d H:i:S",
    });
</script>
