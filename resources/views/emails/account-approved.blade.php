<!DOCTYPE html>
<html lang="en">
<body>
    <h2>{{ config('app.name') }} — Account Approved</h2>
    <p>Dear {{ $user->name }},</p>
    <p>Your account (<strong>{{ $user->registration_number }}</strong>) has been approved and activated.</p>
    <p><strong>Assigned Package:</strong> {{ $package->name }}</p>
    <p><strong>Subscription Expiry Date:</strong> {{ $user->subscription_expires_on?->format('d M Y') }} (access ends at 12:00 AM PKT on this date)</p>
    <p>You can now log in at <a href="{{ route('login') }}">{{ route('login') }}</a> using your Registration Number and password.</p>
</body>
</html>
