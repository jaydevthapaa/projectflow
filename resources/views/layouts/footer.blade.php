<footer class="mt-auto border-t border-gray-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-center
                sm:flex-row sm:items-center sm:justify-between
                sm:px-6 sm:text-left lg:px-8">

        <p class="text-sm font-semibold text-gray-700">
            {{ config('app.name', 'ProjectFlow') }}
        </p>

        <p class="text-xs text-gray-500">
            Project &amp; Task Management System
        </p>

        <p class="text-xs text-gray-400">
            &copy; {{ date('Y') }}
            {{ config('app.name', 'ProjectFlow') }}.
            All rights reserved.
        </p>

    </div>
</footer>