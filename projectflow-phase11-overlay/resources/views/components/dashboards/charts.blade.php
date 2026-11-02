@props(['charts' => []])

<div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
    @foreach($charts as $key => $chart)
        @if(!empty($chart['labels']))
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-sm font-semibold text-gray-800">{{ $chart['title'] }}</h3>
                <div class="relative h-64">
                    <canvas
                        aria-label="{{ $chart['title'] }}"
                        role="img"
                        data-analytics-chart="{{ base64_encode(json_encode($chart, JSON_THROW_ON_ERROR)) }}"
                    ></canvas>
                </div>
            </section>
        @endif
    @endforeach
</div>
