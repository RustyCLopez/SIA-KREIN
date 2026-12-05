<x-guest-layout>
<div>
    <div class="mb-4">
        <div class="auth-kicker">WELCOME BACK</div>
        <h2 class="auth-title">Log in to SolarManage</h2>
        <p class="text-muted mb-0">Access your solar operations workspace.</p>
    </div>
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input id="email" class="form-control form-control-lg" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="admin@example.com">
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input id="password" class="form-control form-control-lg" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
            @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <label class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="remember"><span class="form-check-label">Remember me</span></label>
            @if(Route::has('password.request'))<a class="small auth-link" href="{{ route('password.request') }}">Forgot password?</a>@endif
        </div>
        <button class="btn btn-solar btn-lg w-100" type="submit">Log in</button>
    </form>
    <div class="auth-switch">Don't have an account? <a href="{{ route('register') }}">Create an account</a></div>
</div>

</x-guest-layout>
