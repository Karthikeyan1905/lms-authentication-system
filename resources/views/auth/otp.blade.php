
@extends('layouts.app')

@section('title', 'OTP Verification')

@section('content')
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow">
                <div class="card-body">

                    <h3 class="text-center mb-4">
                        OTP Verification
                    </h3>

                    <p class="text-center">
                        Enter the verification code sent to your registered email address.
                    </p>

                    <form id="otpForm">

                        <div class="mb-3">
                            <label for="otp" class="form-label">
                                Verification Code
                            </label>

                            <input
                                type="text"
                                id="otp"
                                class="form-control text-center"
                                maxlength="6"
                                minlength="6"
                                pattern="[0-9]{6}"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                placeholder="Enter 6-digit OTP"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            id="verifyButton"
                            class="btn btn-primary w-100"
                        >
                            Verify OTP
                        </button>

                    </form>

                    <div
                        id="otpMessage"
                        class="mt-3 text-center"
                        role="alert"
                        aria-live="polite"
                    ></div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>

document.getElementById('otpForm').addEventListener('submit', async function (event) {

    event.preventDefault();

    const otpInput = document.getElementById('otp');
    const verifyButton = document.getElementById('verifyButton');
    const message = document.getElementById('otpMessage');

    const otp = otpInput.value.trim();
    const userId = sessionStorage.getItem('lms_user_id');

    if (!userId) {
        message.textContent = 'Your verification session has expired. Please sign in again.';
        message.className = 'mt-3 text-center text-danger';
        return;
    }

    if (!/^\d{6}$/.test(otp)) {
        message.textContent = 'Please enter a valid 6-digit verification code.';
        message.className = 'mt-3 text-center text-danger';
        return;
    }

    verifyButton.disabled = true;
    message.textContent = 'Verifying your code...';
    message.className = 'mt-3 text-center text-secondary';

    try {

        const response = await fetch('/api/verify-otp', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                user_id: userId,
                otp: otp
            })
        });

        const data = await response.json();

        // FIRST: Handle incorrect OTP and lockout responses
        if (data.remaining_attempts !== undefined || data.locked_until) {

            message.className = 'mt-3 text-center text-danger';

            // Third incorrect attempt: Account locked
            if (data.locked_until) {

                const unlockTime = new Date(data.locked_until);

                const formattedTime = unlockTime.toLocaleString('en-IN', {
                    dateStyle: 'medium',
                    timeStyle: 'short',
                    timeZone: 'Asia/Kolkata'
                });

                message.innerHTML = `
                    <div class="alert alert-danger text-start">
                        <strong>Account Temporarily Locked</strong>
                        <p>${data.message}</p>
                        <p class="mb-0">
                            You can try again after:
                            <strong>${formattedTime}</strong>
                        </p>
                    </div>
                `;

                otpInput.disabled = true;
                verifyButton.disabled = true;

                return;
            }

            // First and second incorrect attempts
            const remaining = Number(data.remaining_attempts);

            message.textContent =
                `Invalid verification code. ${remaining} attempts remaining.`;

            otpInput.value = '';
            otpInput.focus();

            return;
        }

        // Handle other unsuccessful responses
        if (!response.ok) {
            message.textContent = data.message || 'Verification failed. Please try again.';
            message.className = 'mt-3 text-center text-danger';
            return;
        }

        // SECOND: Handle successful OTP verification
        if (!data.token || !data.user || !data.user.role) {
            message.textContent = 'Unexpected server response. Please contact support.';
            message.className = 'mt-3 text-center text-danger';
            return;
        }

        sessionStorage.setItem('lms_token', data.token);
        sessionStorage.setItem('lms_user', JSON.stringify(data.user));
        sessionStorage.removeItem('lms_user_id');

        message.textContent =
            'Verification successful. Redirecting to dashboard.';

        message.className = 'mt-3 text-center text-success';

        // Redirect according to user role
        if (data.user.role === 'student') {
            window.location.href = '/student-dashboard';
        }
        else if (data.user.role === 'school_admin') {
            window.location.href = '/school-admin-dashboard';
        }
        else if (data.user.role === 'super_admin') {
            window.location.href = '/super-admin-dashboard';
        }
        else {
            message.textContent = 'Your account role is not recognized. Please contact support.';
            message.className = 'mt-3 text-center text-danger';
        }

    } catch (error) {

        message.textContent = 'Unable to connect to the server. Please try again.';
        message.className = 'mt-3 text-center text-danger';

        console.error('OTP verification error:', error);

    } finally {

        if (!otpInput.disabled && !sessionStorage.getItem('lms_token')) {
            verifyButton.disabled = false;
        }

    }

});

</script>
@endsection
