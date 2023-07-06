@include('layouts.header')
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

<div class="page-wrapper">
    <div class="page-content">
        <div class="card radius-10 w-100">
            <div class="card-header bg-transparent">
                <div class="d-flex align-items-center" style="flex-wrap: wrap;">
                    <h6 class="mb-2 mt-2" style="font-weight: 900; margin-right: 10px;">Curl errors</h6>

                    <div class="ms-auto d-flex">
                        <div id="filter" class="dataTables_filter"
                             style="margin-right: 10px; display: flex; flex-wrap: wrap;">
                            <label
                                style="display: flex; align-items: center; justify-content: flex-end; margin-right: 10px;">
                                <span style="margin-right: 6px;">Mode:</span>
                                <select name="mode_type" class="form-control form-control-sm" style="width: 100px;">
                                    <option value="all">All</option>
                                    <option value="normal">Normal</option>
                                    <option value="turbo">Turbo</option>
                                </select>
                            </label>
                            <label style="display: flex; align-items: center; flex-wrap: wrap;">
                                <span style="margin-right: 6px;">Search:</span>
                                <input
                                    value=""
                                    type="search"
                                    name="search"
                                    class="form-control form-control-sm"
                                    placeholder="email"
                                    aria-controls="example" style="width: 200px; margin-right: 10px;">
                                <div class="date-inputs" style="display: flex; align-items: center; flex-wrap: wrap;">
                                    <div style="display: flex; align-items: center; margin-right: 10px;"><span
                                            style="margin-right: 6px;">From:</span>
                                        <input
                                            value=""
                                            type="text"
                                            name="start_from"
                                            class="form-control form-control-sm"
                                            placeholder="from"
                                            aria-controls="example" style="width: 200px;"></div>
                                    <span class="line" style="margin-right: 10px;">-</span>
                                    <div style="display: flex; align-items: center;"><span style="margin-right: 6px;">To:</span>
                                        <input
                                            value=""
                                            type="text"
                                            name="start_to"
                                            class="form-control form-control-sm"
                                            placeholder="to"
                                            aria-controls="example" style="width: 200px;"></div>
                                </div>
                            </label>

                        </div>
                    </div>
                </div>

            </div>
            <div class="card-body">
                <div class="row" style="max-width: 100%;overflow-x: auto; margin: 0;">
                    <table class="table table-striped table-bordered dataTable">
                        <thead>
                        <tr>
                            <th width="10%" class="sorting_desc" data-sort="id">ID</th>
                            <th data-sort="link">Link</th>
                            <th data-sort="link_name">Link name</th>
                            <th data-sort="account_email">Account email</th>
                            <th data-sort="mode_type">Account mode</th>
                            <th data-sort="priority">Priority</th>
                            <th data-sort="paid_type">Account type</th>
                            <th data-sort="success">Success</th>
                            <th data-sort="duration">Duration</th>
                            <th data-sort="result">Result</th>
                            <th data-sort="start_operation_time">Started at</th>
                            <th data-sort="created_at">Ended at</th>
                        </tr>
                        </thead>
                        <tbody></tbody>
                    </table>

                    <div class="loader hidden"></div>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
    let timezoneOffset = null;
    const logs = {
        keys: ["id",
            "link",
            "link_name",
            "account_email",
            "mode_type",
            "priority",
            "paid_type",
            "success",
            "duration",
            "result",
            "start_operation_time",
            "created_at"],
        data: [],
        canShowMore: true,
        start: 0,
        orderType: "desc",
        orderKey: "id",
        modeType: "all",
        filter: "",
        startFrom: "",
        startTo: ""
    };

    function convertDate(dateString) {
        if (!dateString) return "";
        if (dateString.includes(" ")) {
            dateString = dateString.replace(" ", "T");
            dateString = dateString + ".000000Z";
        }

        const dateObj = new Date(dateString);

        const dateOptions = {year: 'numeric', month: '2-digit', day: '2-digit'};
        const timeOptions = {hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false};

        const date = dateObj.toLocaleDateString(undefined, dateOptions);
        const time = dateObj.toLocaleTimeString(undefined, timeOptions);
        timezoneOffset = dateObj.getTimezoneOffset();

        return `${date} ${time}`;
    }

    function buildRows(rows) {
        const table = document.querySelector("tbody");
        rows.forEach(row => {
            table.innerHTML += `<tr>
                    ${logs['keys'].map(key => `<td>${(key == "created_at" || key == "start_operation_time") ? convertDate(row[key]) : row[key] ?? "-"}</td>`).join("")}
                </tr>`;
        })
    }

    function getLogs() {
        const convertDate = (date) => {
            const year = date.getFullYear();
            const month = ('0' + (date.getMonth() + 1)).slice(-2);
            const day = ('0' + date.getDate()).slice(-2);
            const hours = ('0' + date.getHours()).slice(-2);
            const minutes = ('0' + date.getMinutes()).slice(-2);
            const seconds = ('0' + date.getSeconds()).slice(-2);
            return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
        }

        if (!logs['canShowMore']) return;
        logs['canShowMore'] = false;

        let url = '{{url("/get-curl-logs/")}}';
        url += "?start=" + logs['start'];
        url += "&order_by=" + logs['orderKey'];
        url += "&order_type=" + logs['orderType'];
        url += "&interval_type=" + logs['timeIntervalType'];
        url += "&filter=" + encodeURIComponent(logs['filter']);
        url += "&mode_type=" + logs['modeType'];

        let local = timezoneOffset ? timezoneOffset : 0;
        let startFrom = "";
        let startTo = "";

        if (logs['startFrom']) {
            if (logs['startFrom'].includes(" ")) {
                startFrom = logs['startFrom'];
            } else {
                startFrom = logs['startFrom'] + " 00:00:00";
            }

            startFrom = new Date(new Date(startFrom).getTime() + local * 60 * 1000);
            startFrom = convertDate(startFrom);
        }

        if (logs['startTo']) {
            if (logs['startTo'].includes(" ")) {
                startTo = logs['startTo'];
            } else {
                startTo = logs['startTo'] + " 23:59:59";
            }

            startTo = new Date(new Date(startTo).getTime() + local * 60 * 1000);
            startTo = convertDate(startTo);
        }

        url += "&start_from=" + encodeURIComponent(startFrom);
        url += "&start_to=" + encodeURIComponent(startTo);

        get(url, data => {
            logs['canShowMore'] = data["can_show_more"];
            logs['start'] += data["data"].length;
            logs['data'] = {...logs['data'], ...data["data"]};
            buildRows(data["data"]);
        })
    }

    function onChangeLogsType() {
        if (logs['data'].length < 1 && logs['canShowMore']) getLogs();
        if (document.querySelector("[name='interval_type']")) document.querySelector("[name='interval_type']").value = logs['timeIntervalType'];
        if (document.querySelector("#filter [name=search]")) document.querySelector("#filter [name=search]").value = logs['filter'];
        document.querySelector("#filter [name=start_from]").value = logs['startFrom'];
        document.querySelector("#filter [name=start_to]").value = logs['startTo'];
        document.querySelector("#filter [name=mode_type]").value = logs['modeType'];
    }

    function logsReset() {
        logs["data"] = [];
        logs["start"] = 0;
        logs["canShowMore"] = true;
        document.querySelector("tbody").innerHTML = "";
        getLogs();
    }

    let windowHeight = $(window).height();
    $(document).on('scroll', function () {
        $('.loader').each(function () {
            let self = $(this),
                height = self.offset().top + self.height();
            if ($(document).scrollTop() + windowHeight >= height - 10) {
                getLogs();
            }
        });
    });

    onChangeLogsType();

    document.querySelectorAll("th").forEach(elem => {
        elem.addEventListener("click", e => {
            logs["orderKey"] = e.target.dataset.sort;
            if (e.target.classList.contains("sorting_asc")) {
                e.target.classList.add("sorting_desc")
                e.target.classList.remove("sorting_asc")
                logs["orderType"] = "desc";
            } else if (e.target.classList.contains("sorting_desc")) {
                e.target.classList.add("sorting_asc")
                e.target.classList.remove("sorting_desc")
                logs["orderType"] = "asc";
            } else {
                document.querySelector(".sorting_desc")?.classList?.remove("sorting_desc");
                document.querySelector(".sorting_asc")?.classList?.remove("sorting_asc");
                e.target.classList.add("sorting_desc")
                logs["orderType"] = "desc";
            }
            logsReset();
        })
    })

    if (document.querySelector("[name='search']")) document.querySelector("#filter [name=search]").addEventListener("change", e => {
        logs['filter'] = e.target.value;
        logsReset();
    })

    document.querySelector("#filter [name=start_from]").addEventListener("change", e => {
        logs['startFrom'] = e.target.value;
        logsReset();
    })

    document.querySelector("#filter [name=start_to]").addEventListener("change", e => {
        logs['startTo'] = e.target.value;
        logsReset();
    })

    document.querySelector("#filter [name=mode_type]").addEventListener("change", e => {
        logs['modeType'] = e.target.value;
        logsReset();
    })
</script>
@include('layouts.footer')
