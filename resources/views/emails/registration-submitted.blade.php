<!DOCTYPE html>
<html lang="en">
<body>
    <h2>{{ config('app.name') }} — Registration Received</h2>
    <p>Dear {{ $user->name }},</p>
    <p>Thank you for registering with {{ config('app.name') }}.</p>
    <p><strong>Your Registration Number:</strong> {{ $user->registration_number }}</p>
    <p><strong>Current Status:</strong> Pending Admin Approval</p>
    <p>You will not be able to log in until an Administrator reviews your registration, assigns your membership package, and approves your account. Please keep your Registration Number safe for future login.</p>
</body>
</html>
