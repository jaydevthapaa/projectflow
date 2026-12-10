<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'ProjectFlow') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap"
        rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased text-gray-900">

    <div class="min-h-screen flex flex-col bg-gray-50">

        <main class="flex flex-1 flex-col items-center justify-center px-4 py-10 sm:px-6">

            <!-- ProjectFlow Branding -->
            <div class="mb-8 text-center">

                <a href="/" class="inline-flex items-center gap-3">

                    <div class="flex h-12 w-12 items-center justify-center
                                rounded-xl bg-indigo-600 text-2xl font-bold
                                text-white shadow-lg shadow-indigo-200">
                        P
                    </div>

                    <div class="text-left">
                        <h1 class="text-2xl font-bold tracking-tight text-gray-900">
                            ProjectFlow
                        </h1>

                        <p class="text-xs font-medium tracking-wide text-gray-500">
                            PROJECT & TASK MANAGEMENT
                        </p>
                    </div>

                </a>

            </div>

            <!-- Authentication Card -->
            <div class="w-full max-w-md overflow-hidden rounded-2xl
                        border border-gray-200 bg-white
                        shadow-xl shadow-gray-200/60">

                <div class="px-8 py-8 sm:px-10">
                    {{ $slot }}
                </div>

            </div>

            <p class="mt-6 text-center text-xs text-gray-400">
                Secure access to your ProjectFlow workspace.
            </p>

        </main>

        <!-- Common Footer -->
        @include('layouts.footer')

    </div>

</body>

</html>