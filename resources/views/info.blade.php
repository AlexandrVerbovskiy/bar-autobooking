@include('layouts.header')

<div class="page-wrapper">
    <div class="page-content">
        @include("layouts.bread-crumbs", ["urls"=>[["title"=>"Info"]]])
        <div class="card">
            <div class="card-body">
                <h5>Algorithm types: </h5>
                <p style="margin: 0;"><b>Booking</b> - if you see this status, the algorithm has successfully entered the site under this account at least once and is searching for a booking date for this account.</p>
                <p style="margin: 0;"><b>Notifications</b> - if you see this status, then the algorithm successfully entered the site under this account at least once, and with the help of this account, dates are searched for accounts with the BOOKING algorithm(An account will not be queued if it is inactive).</p>
            </div>

            <div class="card-body">
                <h5>Paid types: </h5>
                <p style="margin: 0;"><b>Paid</b> - If you see this status, then the algorithm visited the site at least once under this account and found that the account is paid.</p>
                <p style="margin: 0;"><b>Unpaid</b> - If you see this status, then the algorithm visited the site at least once under this account and found that the account is unpaid.</p>
                <p style="margin: 0;"><b>Unpredictable</b> - If you see this status, then the algorithm has not yet entered the site under this account, or tried to enter and detected some errors.</p>
            </div>

            <div class="card-body">
                <h5>Schedule types: </h5>
                <p style="margin: 0;"><b>Schedule</b> - If you see this status, it means that the algorithm visited the site under this account at least once and found that the paid account had a previous booking.</p>
                <p style="margin: 0;"><b>Reschedule</b> -If you see this status, it means that the algorithm visited the site under this account at least once and found that the paid account had no previous bookings.</p>
                <p style="margin: 0;"><b>Unknown</b> - If you see this status, then most likely the bot has not yet visited the site under this account, or there was an error when entering the account.</p>
            </div>

            <div class="card-body">
                <h5>Last log types: </h5>
                <p style="margin: 0;"><b>Success</b> - If you see this status in the column, then the last login to the account was successful and some data was read, you can see detailed information in the row.</p>
                <p style="margin: 0;"><b>Error</b> - If you see this status in the column, then the last login to the account was performed with an error, you can see detailed information in the row.</p>
            </div>

            <div class="card-body">
                <h5>Some more info: </h5>
                <p style="margin: 0;"><b>Last city found</b> - This city was found and booked by the user.</p>
                <p style="margin: 0;"><b> Last date found	</b> - This is the date that was found and booked.</p>
            </div>
            <div class="card-body" style="height: 80px;"></div>

        </div>
    </div>
</div>

@include('layouts.footer')
