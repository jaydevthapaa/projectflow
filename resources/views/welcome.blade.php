<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="ProjectFlow brings project management, task coordination, work reviews and reporting together in one workspace.">
    <title>{{ config('app.name', 'ProjectFlow') }} - Project &amp; Task Management</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased bg-gray-100 text-gray-900">
    <div class="min-h-screen flex flex-col">
        <header class="bg-white border-b border-gray-200 shadow-sm">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <a href="{{ url('/') }}" class="flex items-center gap-3 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-600 text-lg font-bold text-white shadow-sm">P</span>
                    <span>
                        <span class="block text-lg font-semibold leading-tight text-gray-900">{{ config('app.name', 'ProjectFlow') }}</span>
                        <span class="block text-xs text-gray-500">Project &amp; Task Management</span>
                    </span>
                </a>

                <nav aria-label="Main navigation" class="flex items-center gap-3 sm:gap-6">
                    <a href="#features" class="hidden text-sm font-medium text-gray-600 transition hover:text-indigo-700 sm:inline">Features</a>
                    <a href="#workflow" class="hidden text-sm font-medium text-gray-600 transition hover:text-indigo-700 sm:inline">Workflow</a>
                    @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Go to dashboard</a>
                    @else
                    <a href="{{ route('login') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Login</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="flex-1">
            <section class="bg-white">
                <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-2 lg:px-8 lg:py-24">
                    <div>
                        <span class="inline-flex items-center rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-indigo-700">Project coordination workspace</span>
                        <h1 class="mt-6 max-w-2xl text-4xl font-bold tracking-tight text-gray-900 sm:text-5xl lg:text-6xl">Bring your projects and tasks into focus.</h1>
                        <p class="mt-6 max-w-xl text-base leading-7 text-gray-600 sm:text-lg">
                            {{ config('app.name', 'ProjectFlow') }} provides one organized workspace to manage projects, assign tasks, review submitted work, track time and monitor progress.
                        </p>
                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            @auth
                            <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Open dashboard <span aria-hidden="true" class="ml-2">&rarr;</span></a>
                            @else
                            <a href="{{ route('login') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Login to your workspace <span aria-hidden="true" class="ml-2">&rarr;</span></a>
                            @endauth
                            <a href="#features" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-5 py-3 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Explore features</a>
                        </div>
                        <p class="mt-5 text-sm text-gray-500">Role-aware access for Super Admins, Managers, Employees and Viewers.</p>
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 shadow-sm sm:p-6">
                        <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                            <div class="flex items-start justify-between gap-4 border-b border-gray-100 pb-4">
                                <div>
                                    <p class="text-sm font-semibold text-gray-900">Workspace overview</p>
                                    <p class="mt-1 text-xs text-gray-500">Key areas of project coordination</p>
                                </div>
                                <span class="rounded-lg border border-indigo-100 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">ProjectFlow</span>
                            </div>
                            <div class="mt-4 space-y-3">
                                <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h10.5" />
                                        </svg></span>
                                    <span class="min-w-0 flex-1"><span class="block text-sm font-semibold text-gray-900">Project management</span><span class="block text-xs text-gray-500">Projects, managers and members</span></span>
                                    <span class="text-xs font-medium text-gray-400">01</span>
                                </div>
                                <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 12.75 2.25 2.25 5.25-5.25M4.75 5.75h14.5v13.5H4.75z" />
                                        </svg></span>
                                    <span class="min-w-0 flex-1"><span class="block text-sm font-semibold text-gray-900">Task management</span><span class="block text-xs text-gray-500">Assignments, priorities and deadlines</span></span>
                                    <span class="text-xs font-medium text-gray-400">02</span>
                                </div>
                                <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75v5.5l3.5 2M20.25 12a8.25 8.25 0 1 1-16.5 0 8.25 8.25 0 0 1 16.5 0Z" />
                                        </svg></span>
                                    <span class="min-w-0 flex-1"><span class="block text-sm font-semibold text-gray-900">Submission and review</span><span class="block text-xs text-gray-500">Work submission and approval history</span></span>
                                    <span class="text-xs font-medium text-gray-400">03</span>
                                </div>
                                <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.75 19.25V13.5m4.75 5.75V8.75m4.75 10.5V4.75M19 19.25V11" />
                                        </svg></span>
                                    <span class="min-w-0 flex-1"><span class="block text-sm font-semibold text-gray-900">Dashboards and reports</span><span class="block text-xs text-gray-500">Project, task and workload information</span></span>
                                    <span class="text-xs font-medium text-gray-400">04</span>
                                </div>
                            </div>
                            <p class="mt-4 border-t border-gray-100 pt-4 text-xs leading-5 text-gray-500">Access to projects and information is controlled by the permissions assigned to each user role.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section id="features" class="py-16 sm:py-20">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
 @include('layouts.footer')