<div style="font-family: -apple-system, Segoe UI, Roboto, sans-serif; color: #1e293b; max-width: 560px; margin: 0 auto;">
    <p style="margin: 0 0 24px;"><img src="{{ asset('images/gemura-logo.png') }}" alt="{{ __('auth_ui.app_name') }}" width="160" style="height: auto; border: 0;"></p>
    <p>{{ __('auth_ui.mail.greeting', ['name' => $name]) }}</p>
    <p>{{ __('auth_ui.mail.body', ['minutes' => $minutes]) }}</p>
    <p><a href="{{ $url }}" style="display: inline-block; background: #024bad; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-weight: 600;">{{ __('auth_ui.mail.action') }}</a></p>
    <p style="color: #64748b; font-size: 13px;">{{ __('auth_ui.mail.ignore') }}</p>
</div>
