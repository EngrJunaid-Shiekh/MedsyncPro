<x-mail::message>
# Security Verification

Hello,

A login attempt for your account requires a verification code. Please use the following code to complete your sign-in:

<x-mail::panel>
# {{ $code }}
</x-mail::panel>

This code will expire in 15 minutes. If you did not attempt to log in, please secure your account immediately.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
