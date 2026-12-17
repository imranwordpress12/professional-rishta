<p>Dear {{ $user->name }},</p>
<p>Your membership expires on {{ $user->subscription_expires_on?->format('d M Y') }} at 12:00 AM PKT.</p>
<p>Please contact Admin before expiry to arrange reactivation or renewal.</p>
