<p>Dear {{ $user->name }},</p>
<p>Your membership using the {{ $package->name }} package has been reactivated.</p>
<p>The new expiry date is {{ $user->subscription_expires_on?->format('d M Y') }}. Access ends at 12:00 AM PKT on this date.</p>
