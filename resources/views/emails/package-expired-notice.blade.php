<p>Dear {{ $user->name }},</p>
<p>Your membership expired on {{ $user->subscription_expires_on?->format('d M Y') }} and access has ended.</p>
<p>Please contact Admin to reactivate your package.</p>
