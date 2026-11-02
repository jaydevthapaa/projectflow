<div
    class="relative w-full max-w-sm"
    x-data="{
        endpoint: @js(route('global-search.index')),
        query: '',
        groups: { projects: [], tasks: [], users: [], documents: [] },
        open: false,
        loading: false,
        failed: false,
        requestVersion: 0,
        get total() { return Object.values(this.groups).reduce((sum, items) => sum + items.length, 0); },
        label(type) {
            return ({ projects: 'Projects', tasks: 'Tasks', users: 'Users', documents: 'Documents' })[type] || type;
        },
        async search() {
            const term = this.query.trim();
            const version = ++this.requestVersion;

            if (term.length < 2) {
                this.groups = { projects: [], tasks: [], users: [], documents: [] };
                this.open = false;
                this.loading = false;
                this.failed = false;
                return;
            }

            this.loading = true;
            this.failed = false;
            this.open = true;

            try {
                const response = await fetch(`${this.endpoint}?q=${encodeURIComponent(term)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });

                if (!response.ok) throw new Error('Search request failed.');
                const payload = await response.json();

                if (version === this.requestVersion) {
                    this.groups = payload.groups || { projects: [], tasks: [], users: [], documents: [] };
                }
            } catch (error) {
                if (version === this.requestVersion) {
                    this.groups = { projects: [], tasks: [], users: [], documents: [] };
                    this.failed = true;
                }
            } finally {
                if (version === this.requestVersion) this.loading = false;
            }
        },
        close() { this.open = false; },
        reset() {
            this.query = '';
            this.groups = { projects: [], tasks: [], users: [], documents: [] };
            this.open = false;
            this.loading = false;
            this.failed = false;
            this.requestVersion++;
        }
    }"
    @click.outside="close()"
    @keydown.escape.window="close()"
>
    <label for="global-search" class="sr-only">Search projects, tasks, users and documents</label>
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400" aria-hidden="true">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path>
            </svg>
        </span>
        <input
            id="global-search"
            type="search"
            x-model="query"
            @input.debounce.300ms="search()"
            @focus="if (query.trim().length >= 2) open = true"
            @keydown.enter.prevent="if (total > 0) { const first = Object.values(groups).flat()[0]; if (first) window.location.href = first.url; }"
            placeholder="Search everything…"
            autocomplete="off"
            class="block w-full rounded-md border-gray-300 py-2 pl-9 pr-9 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >
        <button
            type="button"
            x-show="query.length > 0"
            @click="reset()"
            class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-700"
            aria-label="Clear search"
        >
            <span aria-hidden="true">×</span>
        </button>
    </div>

    <div
        x-cloak
        x-show="open"
        x-transition.origin.top.left
        class="absolute right-0 z-50 mt-2 max-h-[70vh] w-[min(92vw,28rem)] overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-xl"
        role="region"
        aria-label="Global search results"
    >
        <div x-show="loading" class="px-4 py-3 text-sm text-gray-500">Searching…</div>
        <div x-show="failed && !loading" class="px-4 py-3 text-sm text-red-600">Search is temporarily unavailable. Please try again.</div>
        <div x-show="!loading && !failed && total === 0" class="px-4 py-4 text-sm text-gray-500">
            No accessible results found.
        </div>

        <template x-for="(items, type) in groups" :key="type">
            <section x-show="items.length > 0" class="border-b border-gray-100 last:border-b-0">
                <h3 class="bg-gray-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500" x-text="label(type)"></h3>
                <template x-for="item in items" :key="item.url">
                    <a
                        :href="item.url"
                        class="block px-4 py-3 hover:bg-indigo-50 focus:bg-indigo-50 focus:outline-none"
                        @click="close()"
                    >
                        <span class="block truncate text-sm font-medium text-gray-900" x-text="item.title"></span>
                        <span class="mt-0.5 block truncate text-xs text-gray-500" x-text="item.subtitle"></span>
                    </a>
                </template>
            </section>
        </template>
        <div class="px-4 py-2 text-xs text-gray-400" x-show="!loading && total > 0">
            Showing the first results in each category. Press Enter to open the first result.
        </div>
    </div>
</div>
