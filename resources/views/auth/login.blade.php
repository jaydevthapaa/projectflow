<x-guest-layout>

    <!-- Login Heading -->
    <div class="mb-8">

        <h2 class="text-2xl font-bold tracking-tight text-gray-900">
            Welcome back
        </h2>

        <p class="mt-2 text-sm leading-relaxed text-gray-500">
            Sign in to your account to continue managing your projects and tasks.
        </p>

    </div>

    <!-- Session Status -->
    <x-auth-session-status
        class="mb-5 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700"
        :status="session('status')" />

    <!-- Login Form -->
    <form method="POST" action="{{ route('login') }}">

        @csrf

        <!-- Email -->
        <div>

            <x-input-label
                for="email"
                value="Email Address"
                class="mb-2 text-sm font-semibold text-gray-700" />

            <x-text-input
                id="email"
                class="block w-full rounded-lg border-gray-300 px-4 py-3
                       text-sm shadow-sm placeholder:text-gray-400
                       focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                type="email"
                name="email"
                :value="old('email')"
                placeholder="Enter your email address"
                required
                autofocus
                autocomplete="username" />

            <x-input-error
                :messages="$errors->get('email')"
                class="mt-2" />

        </div>

        <!-- Password -->
        <div class="mt-5">

            <x-input-label
                for="password"
                value="Password"
                class="mb-2 text-sm font-semibold text-gray-700" />

            <x-text-input
                id="password"
                class="block w-full rounded-lg border-gray-300 px-4 py-3
                       text-sm shadow-sm placeholder:text-gray-400
                       focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                type="password"
                name="password"
                placeholder="Enter your password"
                required
                autocomplete="current-password" />

            <x-input-error
                :messages="$errors->get('password')"
                class="mt-2" />

        </div>

        <!-- Remember Me -->
        <div class="mt-5 flex items-center justify-between">

            <label for="remember_me"
                class="inline-flex cursor-pointer items-center gap-2">

                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    @checked(old('remember'))
                    class="rounded border-gray-300 text-indigo-600
                           shadow-sm focus:ring-indigo-500">

                <span class="text-sm text-gray-600">
                    Remember me
                </span>

            </label>

            @if (Route::has('password.request'))

            <a href="{{ route('password.request') }}"
                class="text-sm font-medium text-indigo-600
                          hover:text-indigo-800 hover:underline">

                Forgot password?

            </a>

            @endif

        </div>

        <!-- Login Button -->
        <div class="mt-7">

            <button
                type="submit"
                class="flex w-full items-center justify-center
                       rounded-lg bg-indigo-600 px-5 py-3
                       text-sm font-semibold text-white shadow-sm
                       transition duration-200
                       hover:-translate-y-0.5 hover:bg-indigo-700
                       hover:shadow-md
                       focus:outline-none focus:ring-2
                       focus:ring-indigo-500 focus:ring-offset-2
                       active:translate-y-0">

                Log In to ProjectFlow

                <span class="ml-2">→</span>

            </button>

        </div>

    </form>

    <!-- Account Information -->
    <div class="mt-7 border-t border-gray-100 pt-5 text-center">

        <p class="text-xs leading-relaxed text-gray-500">
            Your account is managed by your organization's administrator.
            Contact your administrator if you need access.
        </p>

    </div>

</x-guest-layout>