@extends('layouts.app')
@section('title', 'Reset Password')
@section('content')
<div class="auth-wrap" style="background-color: #0b0f19; min-height: 80vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px;">
    <div class="auth-card" style="background: #ffffff; padding: 32px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2); width: 100%; max-width: 420px; border: 1px solid #1e293b;">
        
        <h1 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 8px; color: #1e293b;">Reset your password</h1>
        <p style="color: #64748b; margin-bottom: 24px; font-size: 0.95rem;">Enter your email and we will send a password reset link.</p>

        @if(session('status'))
            <div class="flash" style="background: #f0fdf4; color: #166534; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem; border: 1px solid #bbf7d0;">
                {{ session('status') }}  የፓስወርድ ማስተካከያ ሊንክ ወደ ኢሜይልዎ ተልኳል!(Check Your Email Inbox)
            </div>

            <!-- Resend Button -->
            <form method="POST" action="{{ route('password.email') }}" style="margin-top: 15px;">
                @csrf
                <input type="hidden" name="email" value="{{ old('email', session('email')) }}">
                <button type="submit" style="background: transparent; border: none; color: #0ea5e9; font-weight: 600; font-size: 0.9rem; cursor: pointer; padding: 0; text-decoration: underline;">
                    ኢሜይሉ አልደረሰዎትም? Resend link
                </button>
            </form>
        @else
            <!-- Normal Send Form -->
            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label" style="display: block; font-weight: 600; margin-bottom: 8px; color: #334155; font-size: 0.9rem;">Email</label>
                    <input type="email" name="email" class="form-control" required value="{{ old('email') }}" autofocus 
                        style="width: 100%; padding: 12px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; background: #ffffff; color: #0f172a; transition: border-color 0.2s;">
                </div>

                <button type="submit" class="btn btn-cyan" style="background: #0ea5e9; color: #ffffff; border: none; padding: 10px 22px; border-radius: 8px; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: background 0.2s;">
                    Send reset link
                </button>
            </form>
        @endif

        <p style="text-align: center; color: #64748b; margin-top: 20px; font-size: 0.9rem;">
            Remembered? <a href="{{ route('login') }}" style="color: #0284c7; font-weight: 600; text-decoration: none;">Sign in</a>
        </p>

    </div>
</div>
@endsection
