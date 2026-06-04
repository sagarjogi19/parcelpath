@extends('layouts.app')

@section('title', 'Login')

@section('content')
<div class="card" style="max-width:420px;margin:4rem auto;">
    <h2>Merchant Login</h2>
    <p class="text-muted">Demo: merchant@acme.test / password</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" class="form-control" required>
        </div>
        <div class="form-group">
            <label>
                <input type="checkbox" name="remember" value="1"> Remember me
            </label>
        </div>
        <button type="submit" class="btn btn-primary">Sign In</button>
    </form>
</div>
@endsection
