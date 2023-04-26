@include('layouts.header')
<link href="{{asset("assets/plugins/datatable/css/dataTables.bootstrap5.min.css")}}" rel="stylesheet" />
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
        @include("layouts.bread-crumbs", ["urls"=>[["title"=>$account['email']]]])

        <div class="card radius-10 w-100">
            <div class="card-header bg-transparent">
                <div class="d-flex align-items-center">
                    <h6 class="mb-2 mt-2" style="font-weight: 900;">{{$account['email']}}</h6>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-4">
                        <p>Paid type:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{$account['paid_type']}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Appointment date:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{$account['appointment_time']}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Target date:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{formatDate($account['date'])}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Last date found:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{formatDate($account['finded_date'])??"-"}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Last city found:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{is_null($account['finded_city']) ? "-" : $account['finded_city']}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Algorithm type:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{$account['paid_type'] == "unpaid" ? "Notifications" : ($account['booked'] ? "Notifications" : "Booking")}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Last period of activity:</p>
                    </div>
                    <div class="col-sm-8">
                        <p>{{formatDate($account['start_activity'])??""}}
                            - {{formatDate($account['finish_activity'])??""}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Actual status:</p>
                    </div>
                    <div class="col-sm-8">
                        <p style="color: {{$account['active_now'] == 1?"lightgreen":"lightcoral"}}">{{$account['active_now'] == 1?"In processing":"Waiting for his turn"}}</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-4">
                        <p>Password:</p>
                    </div>
                    <div class="col-sm-8">
                        <div class="input-group" id="show_hide_password">
                            <input type="password" name="password" class="form-control border-end-0"
                                   id="inputChoosePassword" value="{{$account['password']}}" readonly >
                            <a style="background-color: #e9ecef!important;" href="javascript:;" class="input-group-text bg-transparent"><i
                                    class="bx bx-hide"></i></a>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <div class="card radius-10 w-100">
            <div class="card-header bg-transparent">
                <div class="d-flex align-items-center">
                    <h6 class="mb-2 mt-2" style="font-weight: 900;">Logs</h6>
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
                <div class="row">
                    <div class="col-sm-12">
                        <table class="table table-striped table-bordered dataTable" id="success">
                            <thead>
                            <tr>
                                <th width="15%" class="sorting_desc" data-sort="id">ID</th>
                                <th width="32.5%" data-sort="available_date">Available Date</th>
                                <th width="32.5%" data-sort="available_city">Available City</th>
                                <th width="20%" data-sort="created_at">Date Success</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                        <table class="table table-striped table-bordered dataTable" id="error" style="display: none;">
                            <thead>
                            <tr>
                                <th width="15%" class="sorting_desc" data-sort="id">ID</th>
                                <th width="65%" data-sort="error_message">Message</th>
                                <th width="20%" data-sort="created_at">Date Error</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <div class="loader hidden"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let type = "success";
    const logs = {
        "success": {
            keys: ["id", "available_date", "available_city", "created_at"],
            data: [],
            canShowMore: true,
            start: 0,
            orderType: "desc",
            orderKey: "id"
        },
        "error": {
            keys: ["id", "error_message", "created_at"],
            data: [],
            canShowMore: true,
            start: 0,
            orderType: "desc",
            orderKey: "id"
        }
    }

    function convertDate(dateString) {
        const dateObj = new Date(dateString);
        const date = dateObj.toLocaleDateString();
        const time = dateObj.toLocaleTimeString();
        return `${date} ${time}`;
    }

    function buildRows(type, rows) {
        const table = document.querySelector("#" + type + " tbody");
        rows.forEach(row => {
            table.innerHTML += `<tr>
                    ${logs[type]['keys'].map(key => `<td>${key == "created_at" ? convertDate(row[key]) : row[key]}</td>`).join("")}
                </tr>`;
        })
    }

    function getLogs(localType) {
        if (!logs[localType]['canShowMore']) return;
        logs[localType]['canShowMore'] = false;

        let url = '{{url("/account-logs/".$account["id"])}}';
        url += "?logs_type=" + localType;
        url += "&start=" + logs[localType]['start'];
        url += "&order_by=" + logs[localType]['orderKey'];
        url += "&order_type=" + logs[localType]['orderType'];

        get(url, data => {
            logs[localType]['canShowMore'] = data["can_show_more"];
            logs[localType]['start'] += data["data"].length;
            logs[localType]['data'] = {...logs[localType]['data'], ...data["data"]};
            buildRows(localType, data["data"]);
        })
    }

    function onChangeLogsType(localType) {
        type = localType;
        if (logs[type]['data'].length < 1 && logs[type]['canShowMore']) getLogs(type);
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
            logs[type]["data"] = [];
            logs[type]["start"] = 0;
            logs[type]["canShowMore"] = true;
            document.querySelector("#" + type + " tbody").innerHTML = "";
            getLogs(type);
        })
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
<script src="{{asset("assets/js/password_shower.js")}}"></script>
@include('layouts.footer')
