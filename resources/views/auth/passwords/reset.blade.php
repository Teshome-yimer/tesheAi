@extends('layouts.app')
@section('title', 'Set New Password')
@section('content')
<div class="auth-wrap" style="background-color: #0b0f19; min-height: 80vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px;">
    <div class="auth-card" style="background: #ffffff; padding: 32px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2); width: 100%; max-width: 420px; border: 1px solid #1e293b;">
        
        <h1 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 8px; color: #1e293b;">Choose a new password</h1>
        <p style="color: #64748b; margin-bottom: 24px; font-size: 0.95rem;">Please enter your email and set a new password for your account.</p>

        @if(session('status'))
            <div class="flash" style="background: #f0fdf4; color: #166534; padding: 14px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; border: 1px solid #bbf7d0; text-align: center;">
                <strong>ፓስወርዱ በተሳካ ሁኔታ ተቀይሯል!</strong><br>
                እባክዎ አዲሱን ፓስወርድ በመጠቀም ወደ መለያዎ ይግቡ።
            </div>

            <div style="text-align: center; margin-top: 20px;">
                <a href="{{ route('login') }}" class="btn btn-cyan" style="display: inline-block; background: #0ea5e9; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; font-size: 0.95rem; transition: background 0.2s;">
                    Sign in to your account
                </a>
            </div>
        @else
            @if($errors->any())
                <div class="flash flash-error" style="background: #fef2f2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem; border: 1px solid #fecaca;">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="form-group" style="margin-bottom: 18px;">
                    <label class="form-label" style="display: block; font-weight: 600; margin-bottom: 8px; color: #334155; font-size: 0.9rem;">Email Address</label>
                    <input type="email" name="email" class="form-control" required value="{{ $email ?? old('email') }}"
                        style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; background: #ffffff; color: #0f172a; transition: border-color 0.2s;">
                </div>

                <div class="form-group" style="margin-bottom: 18px;">
                    <label class="form-label" style="display: block; font-weight: 600; margin-bottom: 8px; color: #334155; font-size: 0.9rem;">New Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="••••••••"
                        style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; background: #ffffff; color: #0f172a; transition: border-color 0.2s;">
                </div>

                <div class="form-group" style="margin-bottom: 24px;">
                    <label class="form-label" style="display: block; font-weight: 600; margin-bottom: 8px; color: #334155; font-size: 0.9rem;">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control" required placeholder="••••••••"
                        style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; background: #ffffff; color: #0f172a; transition: border-color 0.2s;">
                </div>

                <button type="submit" class="btn btn-cyan" style="background: #0ea5e9; color: #ffffff; border: none; padding: 10px 22px; border-radius: 8px; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: background 0.2s;">
                    Reset password
                </button>
            </form>

            <p style="text-align: center; color: #64748b; margin-top: 20px; font-size: 0.9rem;">
                Back to <a href="{{ route('login') }}" style="color: #0284c7; font-weight: 600; text-decoration: none;">Sign in</a>
            </p>
        @endif

    </div>
</div>
@endsection
