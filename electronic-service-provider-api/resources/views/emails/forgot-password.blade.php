<x-mail::message>
# Reset Your Password

Dear {{ $name }},

We received a request to reset your password for your {{ config('app.name') }} account.

Click the button below to set a new password. This link will expire in 60 minutes.

<x-mail::button :url="$resetUrl">
Reset Password
</x-mail::button>

If you didn't request a password reset, please ignore this email. Your password will remain unchanged.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
