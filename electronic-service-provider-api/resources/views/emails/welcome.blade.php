<x-mail::message>
# Welcome to Electronic Service Provider!

Dear {{ $name }},

Thank you for registering with us! We're excited to have you on board.

Your account has been created successfully:
- **Email:** {{ $email }}

You can now browse our services, book appointments, and enjoy hassle-free home services.

<x-mail::button :url="url('/')">
Get Started
</x-mail::button>

If you have any questions, feel free to reach out to our support team.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
