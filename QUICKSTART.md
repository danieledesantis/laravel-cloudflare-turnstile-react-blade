# Quick Start Guide

Get up and running with Laravel Cloudflare Turnstile React Blade in 5 minutes.

## Step 1: Get Cloudflare Turnstile Keys

1. Go to [Cloudflare Dashboard](https://dash.cloudflare.com/)
2. Navigate to **Turnstile** in the sidebar
3. Click **Add Site**
4. Enter your domain name
5. Choose widget mode (recommended: **Managed**)
6. Copy your **Site Key** and **Secret Key**

## Step 2: Install Package

```bash
composer require danieledesantis/laravel-cloudflare-turnstile-react-blade
php artisan vendor:publish --tag=turnstile-config
```

## Step 3: Configure

Add to your `.env` file:

```env
TURNSTILE_SITEKEY=your-site-key
TURNSTILE_SECRETKEY=your-secret-key
```

## Step 4: Use in Your App

### Add validation

```php
use DanieleDeSantis\LaravelTurnstile\Http\Rules\TurnstileValidation;

$request->validate([
    'cf-turnstile-response' => ['required', new TurnstileValidation()],
    // ... other fields
]);
```

### Add Cloudflare Turnstile widget to your forms

#### Option A: React + Inertia

**Pass sitekey to your component:**

```php
return Inertia::render('Auth/Login', [
    'turnstile_sitekey' => config('turnstile.sitekey'),
]);
```

**Use in React:**

```bash
php artisan vendor:publish --tag=turnstile-components
```

```tsx
import { useTurnstile } from '@/Components/Turnstile';
import { useForm } from '@inertiajs/react';

export default function Login({ turnstile_sitekey }) {
    const { data, setData, post } = useForm({
        // Your form fields
        'cf-turnstile-response': '',
    });

    const { turnstileRef } = useTurnstile({
        sitekey: turnstile_sitekey,
        onSuccess: (token: string) => setData('cf-turnstile-response', token),
    });

    const submit = e => {
        e.preventDefault();
        post(route('login'));
    };

    return (
        <form onSubmit={submit}>
            <input type='email' value={data.email} onChange={e => setData('email', e.target.value)} />
            <input type='password' value={data.password} onChange={e => setData('password', e.target.value)} />
            <div ref={turnstileRef}></div>
            <button type='submit'>Login</button>
        </form>
    );
}
```

#### Option B: Blade

```bash
php artisan vendor:publish --tag=turnstile-views
```

```blade
<form method="POST" action="/login">
    @csrf
    <!-- Your form fields -->
    <x-turnstile />
    <button type="submit">Submit</button>
</form>
```

## Step 5: Test

Visit your form and you should see the Turnstile widget. Submit the form to verify it works.

## Common Issues

### Widget not showing

- Check browser console for errors
- Verify your site key is correct
- Make sure you are not blocking Cloudflare domains

### Validation failing

- Check your secret key is correct
- Verify the field name is `cf-turnstile-response`
- Check server can reach Cloudflare's API

### Testing

Set in your `.env.testing`:

```env
TURNSTILE_TESTING=true
```

## Customization

### Change Theme

```blade
<x-turnstile theme="dark" />
```

### Change Size

```blade
<x-turnstile size="compact" />
```

### Custom Error Messages

Edit `config/turnstile.php`:

```php
'error_messages' => [
    'verification_failed' => 'Your custom error message',
],
```

## Next Steps

- Read the full [README.md](README.md) for advanced usage
- Check out [EXAMPLES.md](EXAMPLES.md) for more integration examples
- Review [configuration options](config/turnstile.php)

## Need Help?

- Read the [full documentation](README.md)
- Open an issue on GitHub
