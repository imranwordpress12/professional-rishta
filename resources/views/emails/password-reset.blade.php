<!DOCTYPE html>
<html lang="en">
<body>
    <h2>{{ config('app.name') }} — Password Reset</h2>
    <p>Dear {{ $user->name }},</p>
    <p>We received a request to reset your password. Click the link below to set a new password:</p>
    <p><a href="{{ $resetUrl }}">{{ $resetUrl }}</a></p>
    <p>This single-use link expires in {{ $expireMinutes }} minutes. If you did not request a password reset, you can safely ignore this email.</p>
</body>
</html>
