<x-mail::message>
# Reset your password

Hello {{ $name }},

Use this link to choose a new SalesPangea password for **{{ $email }}**.

<x-mail::button :url="$resetUrl">
Reset password
</x-mail::button>

This link expires in {{ $expiresIn }} minutes. If you did not ask for a reset, you can ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
