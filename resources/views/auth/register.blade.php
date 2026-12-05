<x-guest-layout>
<div>
    <div class="mb-4">
        <div class="auth-kicker">GET STARTED</div>
        <h2 class="auth-title">Create your account</h2>
        <p class="text-muted mb-0">Register an account to access SolarManage.</p>
    </div>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="mb-3">
            <label for="name" class="form-label">Full name</label>
            <input id="name" class="form-control" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="SolarManage Admin">
            @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="admin@example.com">
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password" placeholder="At least 8 characters">
            @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirm password</label>
            <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Repeat your password">
        </div>
        <button class="btn btn-solar btn-lg w-100" type="submit">Create account</button>
    </form>
    <div class="auth-switch">Already registered? <a href="{{ route('login') }}">Log in</a></div>
</div>

</x-guest-layout>
