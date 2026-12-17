<!DOCTYPE html>
<html lang="en">
<body>
    <h2>{{ config('app.name') }} — Registration Status Update</h2>
    <p>Dear {{ $user->name }},</p>
    <p>Your registration (<strong>{{ $user->registration_number }}</strong>) has been rejected and cannot access the member dashboard.</p>
    @if (filled($reason))
        <p><strong>Reason:</strong> {{ $reason }}</p>
    @endif
    <p>Please contact Admin if you need clarification or wish to request a review.</p>
</body>
</html>
