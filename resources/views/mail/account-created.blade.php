<x-mail::message>
# {{ $resent ? 'Your login details were updated' : 'Your SalesPangea account' }}

Hello {{ $name }},

@if ($resent)
A new temporary password was created for your SalesPangea account.
@else
An account was created for you. Use these details to sign in.
@endif

**Login email:** {{ $email }}  
**Temporary password:** {{ $password }}

<x-mail::button :url="$loginUrl">
Sign in
</x-mail::button>

You can also choose a new password now:

<x-mail::button :url="$resetUrl">
Change password
</x-mail::button>

If you did not expect this email, contact your administrator.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
