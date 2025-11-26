# Example Integration

This guide shows how to integrate Cloudflare Turnstile into a fresh Laravel application.

## Installation

1. Install the package:

```bash
composer require danieledesantis/laravel-cloudflare-turnstile-react-blade
```

2. Publish configuration:
```bash
php artisan vendor:publish --tag=turnstile-config
```

3. Publish React/TypeScript Components (Optional - for React/Inertia.js projects)

```bash
php artisan vendor:publish --tag=turnstile-components
```

3. Add to `.env`:

```env
TURNSTILE_SITEKEY=your-site-key
TURNSTILE_SECRETKEY=your-secret-key
```

## Example 1: Login Form (Blade)

### Controller: `app/Http/Controllers/Auth/LoginController.php`

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'cf-turnstile-response' => ['required', new \DanieleDeSantis\LaravelTurnstile\Http\Rules\TurnstileValidation()],
        ]);

        if (Auth::attempt($request->only('email', 'password'))) {
            return redirect()->intended('dashboard');
        }

        return back()->withErrors(['email' => 'Invalid credentials']);
    }
}
```

### View: `resources/views/auth/login.blade.php`

```blade
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
</head>
<body>
    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <label>Email</label>
            <input type="email" name="email" required>
            @error('email')
                <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label>Password</label>
            <input type="password" name="password" required>
            @error('password')
                <span>{{ $message }}</span>
            @enderror
        </div>

        <x-turnstile />
        @error('cf-turnstile-response')
            <span>{{ $message }}</span>
        @enderror

        <button type="submit">Login</button>
    </form>
</body>
</html>
```

## Example 2: Registration Form (Inertia + React)

### Controller: `app/Http/Controllers/Auth/RegisterController.php`

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class RegisterController extends Controller
{
    public function create()
    {
        return Inertia::render('Auth/Register', [
            'turnstile_sitekey' => config('turnstile.sitekey'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8|confirmed',
            'cf-turnstile-response' => ['required', new \DanieleDeSantis\LaravelTurnstile\Http\Rules\TurnstileValidation()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        auth()->login($user);

        return redirect()->route('dashboard');
    }
}
```

### React Component: `resources/js/Pages/Auth/Register.tsx`

```tsx
import { useForm } from '@inertiajs/react';
import { useTurnstile } from '@/Components/Turnstile';

interface Props {
    turnstile_sitekey: string;
}

export default function Register({ turnstile_sitekey }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        'cf-turnstile-response': '',
    });

    const { turnstileRef } = useTurnstile({
        sitekey: turnstile_sitekey,
        onSuccess: (token: string) => setData('cf-turnstile-response', token),
        onError: () => setData('cf-turnstile-response', ''),
        onExpire: () => setData('cf-turnstile-response', ''),
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('register'));
    };

    return (
        <form onSubmit={submit}>
            <div>
                <label>Name</label>
                <input type='text' value={data.name} onChange={e => setData('name', e.target.value)} />
                {errors.name && <span>{errors.name}</span>}
            </div>

            <div>
                <label>Email</label>
                <input type='email' value={data.email} onChange={e => setData('email', e.target.value)} />
                {errors.email && <span>{errors.email}</span>}
            </div>

            <div>
                <label>Password</label>
                <input type='password' value={data.password} onChange={e => setData('password', e.target.value)} />
                {errors.password && <span>{errors.password}</span>}
            </div>

            <div>
                <label>Confirm Password</label>
                <input
                    type='password'
                    value={data.password_confirmation}
                    onChange={e => setData('password_confirmation', e.target.value)}
                />
            </div>

            <div ref={turnstileRef}></div>
            {errors['cf-turnstile-response'] && <span>{errors['cf-turnstile-response']}</span>}

            <button type='submit' disabled={processing}>
                Register
            </button>
        </form>
    );
}
```

## Example 3: Contact Form with Middleware

### Route: `routes/web.php`

```php
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('turnstile');
```

### Controller: `app/Http/Controllers/ContactController.php`

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function create()
    {
        return view('contact');
    }

    public function store(Request $request)
    {
        // Turnstile verification happens automatically via middleware

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'message' => 'required|string|max:1000',
        ]);

        // Send email
        Mail::to('admin@example.com')->send(new ContactMail($validated));

        return back()->with('success', 'Message sent successfully!');
    }
}
```

### View: `resources/views/contact.blade.php`

```blade
<form method="POST" action="{{ route('contact.store') }}">
    @csrf

    <input type="text" name="name" placeholder="Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <textarea name="message" placeholder="Message" required></textarea>

    <x-turnstile theme="dark" size="compact" />

    <button type="submit">Send Message</button>
</form>
```

## Example 4: API Endpoint Protection

### Route: `routes/api.php`

```php
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
    ->middleware('turnstile:turnstile_token');
```

### Controller: `app/Http/Controllers/Api/NewsletterController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function subscribe(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|unique:newsletter_subscribers',
        ]);

        // Subscribe logic

        return response()->json([
            'message' => 'Successfully subscribed',
        ]);
    }
}
```

### Frontend (JavaScript/React)

```javascript
// Get the Turnstile token
turnstile.render('#turnstile-widget', {
    sitekey: 'your-site-key',
    callback: async token => {
        const response = await fetch('/api/newsletter/subscribe', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                email: 'user@example.com',
                turnstile_token: token,
            }),
        });

        const data = await response.json();
        console.log(data.message);
    },
});
```

## Testing Examples

### Feature Test

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        // Turnstile is automatically disabled in testing
        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
            'cf-turnstile-response' => 'test-token',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }
}
```

## Tips

1. **Always validate on the server** - Never rely only on client-side verification
2. **Use testing mode** - Set `TURNSTILE_TESTING=true` in test environments
3. **Customize error messages** - Update error messages in `config/turnstile.php`
4. **Monitor failed verifications** - Check logs for suspicious activity
5. **Use IP whitelisting** - Skip verification for trusted IPs in development

## Troubleshooting

### Issue: Widget not appearing

**Solution**: Check browser console for errors and verify your site key is correct.

### Issue: Validation always fails

**Solution**: Verify the token field name matches in your form and validation rules.

### Issue: Tests fail with Turnstile errors

**Solution**: Ensure `APP_ENV=testing` or `TURNSTILE_TESTING=true` is set.
