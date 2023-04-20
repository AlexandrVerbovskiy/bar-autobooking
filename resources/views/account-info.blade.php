@include('layouts.header')

<div class="container">
    <div class="row">
        <div class="mt-4">
            <h2>{{$account['email']}}</h2>

            <div class="row mt-4">
                <div class="col-sm-4">
                    <p>City:</p>
                </div>
                <div class="col-sm-8">
                    <p>{{$account['city']}}</p>
                </div>
            </div>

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
                    <div class="input-group">
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">Show</button>
                        <input type="password" class="form-control" value="{{$account['password']}}" id="inputPassword">
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <h3>Logs</h3>
                <div class="logs">

                </div>
            </div>
        </div>
    </div>
</div>

<div class="loader hidden"></div>

<script>
    const passwordInput = document.getElementById('inputPassword');
    const togglePasswordBtn = document.getElementById('togglePassword');

    togglePasswordBtn.addEventListener('click', () => {
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            togglePasswordBtn.textContent = 'Hide';
        } else {
            passwordInput.type = 'password';
            togglePasswordBtn.textContent = 'Show';
        }
    });

    let start = 0;
    let canShowMore = true;

    function getLogs() {
        if (!canShowMore) return;
        canShowMore = false;
        get('{{url("/account-logs/".$account["id"])}}', (data) => {
            canShowMore = data["can_show_more"];
            start += data["data"].length;
            console.log(data["data"]);
        })

    }

    getLogs();

    $(document).ready(function () {
        let windowHeight = $(window).height();
        $(document).on('scroll', function () {
            $('.loader').each(function () {
                let self = $(this),
                    height = self.offset().top + self.height();
                if ($(document).scrollTop() + windowHeight >= height) {
                    if (self.hasClass('hidden')) {
                        getLogs();
                    }
                }
            });
        });
    });

</script>

@include('layouts.footer')
