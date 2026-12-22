@extends('layouts.app')

@section('title', 'Sign in — SprintLab')

@section('content')
    <div class="card card-narrow mx-auto mt-12 max-w-md rounded-xl border border-slate-200 bg-white p-7 shadow-sm">
        <h1 style="margin: 0 0 0.25rem; font-size: 1.5rem; font-weight: 700;">SprintLab</h1>
        <p class="muted" style="margin: 0 0 1.5rem;">Sign in to your team workspace.</p>

        @if ($errors->any())
            <div class="alert-error mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="field mb-4">
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
            </div>

            <div class="field mb-4">
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
            </div>

            <label class="checkbox-row mb-5 flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Remember me</span>
            </label>

            <button type="submit" class="btn btn-primary w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                Sign in
            </button>
        </form>
    </div>
@endsection
