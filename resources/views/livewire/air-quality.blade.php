<div class="mx-auto grid w-full justify-center gap-6 grid-cols-1">
    <flux:heading level="1" size="xl" class="text-4xl flex flex-wrap items-center justify-center gap-x-2">
        <flux:icon icon="cloud" class="size-10" />
        {{ __('Air Quality') }}
    </flux:heading>

    <div class="flex justify-center items-center gap-2">
        <div class="flex justify-center gap-2">
            <flux:button
                size="sm"
                :variant="$scope === 'all' ? 'primary' : 'outline'"
                :href="route('air-quality', ['hours' => $this->windowHours])"
            >
                {{ __('Throughout the week') }}
            </flux:button>
            <flux:button
                size="sm"
                :variant="$scope === 'events' ? 'primary' : 'outline'"
                :href="route('air-quality', ['scope' => 'events', 'hours' => $this->windowHours])"
            >
                {{ __('During events') }}
            </flux:button>
        </div>

        <flux:select size="xs" class="w-min" wire:model.live="hours">
            <flux:select.option value="1">{{ __('Past hour') }}</flux:select.option>
            <flux:select.option value="24">{{ __('Past day') }}</flux:select.option>
            <flux:select.option value="168">{{ __('Past week') }}</flux:select.option>
        </flux:select>
    </div>

    <flux:subheading class="text-center justify-self-center">
        @if($scope === 'events')
            {{ __('Samples recorded while an event was running. Showing the last :hours hours.', ['hours' => $this->windowHours]) }}
        @else
            {{ __('Measurements from the air quality sensors. Showing samples from the last :hours hours.', ['hours' => $this->windowHours]) }}
        @endif
    </flux:subheading>

    @if($this->chartData['count'] === 0)
        <flux:badge color="gray" class="justify-self-center whitespace-normal!">
            {{ __('No air quality samples have been recorded in this time range.') }}
        </flux:badge>
    @else
        @foreach($this->chartData['rooms'] as $roomName => $roomData)
            <div class="w-full">
                <flux:heading size="md" class="text-center">{{ $roomName }}</flux:heading>

                <div class="grid w-full grid-cols-1 gap-6 lg:grid-cols-2">
                    {{-- Temperature & Carbon monoxide --}}
                    <div class="w-full p-4">
                        <flux:heading size="sm">{{ __('Temperature & Carbon monoxide') }}</flux:heading>
                        <div
                            x-data="{
                                init() {
                                    const data = @js($roomData);
                                    const canvas = this.$refs.tempCo;

                                    // A Livewire re-render re-runs this init; destroy the previous chart instance
                                    // first (Chart.js throws on a canvas that is already in use) and destroy it
                                    // again if Livewire morphs this element away.
                                    Chart.getChart(canvas)?.destroy();
                                    Alpine.onElRemoved(canvas, () => Chart.getChart(canvas)?.destroy());

                                    const dataset = (label, key, color, yAxisId) => ({
                                        label,
                                        data: data[key],
                                        borderColor: color,
                                        backgroundColor: color + '22',
                                        yAxisId,
                                        pointRadius: 2,
                                        tension: 0.3,
                                        spanGaps: true,
                                    });

                                    new Chart(canvas, {
                                        type: 'line',
                                        data: {
                                            labels: data.labels,
                                            datasets: [
                                                dataset('{{ __('Temperature (°C)') }}', 'temp', '#fb923c', 'y'),
                                                dataset('{{ __('Carbon monoxide (ppm)') }}', 'co', '#f87171', 'y1'),
                                            ],
                                        },
                                        options: {
                                            responsive: true,
                                            maintainAspectRatio: false,
                                            interaction: { mode: 'index', intersect: false },
                                            plugins: {
                                                tooltip: {
                                                    callbacks: {
                                                        afterBody: (items) => {
                                                            const i = items[0].dataIndex;
                                                            const lines = [];
                                                            if (data.devices[i]) {
                                                                lines.push('{{ __('Device') }}: ' + data.devices[i]);
                                                            }
                                                            if (data.events[i]) {
                                                                lines.push('{{ __('Event') }}: ' + data.events[i]);
                                                            }
                                                            return lines;
                                                        },
                                                    },
                                                },
                                            },
                                            scales: {
                                                x: {
                                                    ticks: { maxTicksLimit: 12, maxRotation: 0 },
                                                },
                                                y: {
                                                    position: 'left',
                                                    beginAtZero: false,
                                                    title: { display: true, text: '{{ __('°C') }}' },
                                                },
                                                y1: {
                                                    position: 'right',
                                                    beginAtZero: false,
                                                    grid: { drawOnChartArea: false },
                                                    title: { display: true, text: '{{ __('ppm') }}' },
                                                },
                                            },
                                        },
                                    });
                                }
                            }"
                            class="relative mt-4 h-96 w-full"
                        >
                            <canvas id="tempCo-{{ $loop->index }}" x-ref="tempCo"></canvas>
                        </div>
                    </div>

                    {{-- Carbon dioxide & Pressure --}}
                    <div class="w-full p-4">
                        <flux:heading size="sm">{{ __('Carbon dioxide & Pressure') }}</flux:heading>
                        <div
                            x-data="{
                                init() {
                                    const data = @js($roomData);
                                    const canvas = this.$refs.co2Pressure;

                                    // A Livewire re-render re-runs this init; destroy the previous chart instance
                                    // first (Chart.js throws on a canvas that is already in use) and destroy it
                                    // again if Livewire morphs this element away.
                                    Chart.getChart(canvas)?.destroy();
                                    Alpine.onElRemoved(canvas, () => Chart.getChart(canvas)?.destroy());

                                    const dataset = (label, key, color, yAxisId) => ({
                                        label,
                                        data: data[key],
                                        borderColor: color,
                                        backgroundColor: color + '22',
                                        yAxisId,
                                        pointRadius: 2,
                                        tension: 0.3,
                                        spanGaps: true,
                                    });

                                    new Chart(canvas, {
                                        type: 'line',
                                        data: {
                                            labels: data.labels,
                                            datasets: [
                                                dataset('{{ __('Carbon dioxide (ppm)') }}', 'co2', '#60a5fa', 'y'),
                                                dataset('{{ __('Pressure (hPa)') }}', 'pressure', '#34d399', 'y1'),
                                            ],
                                        },
                                        options: {
                                            responsive: true,
                                            maintainAspectRatio: false,
                                            interaction: { mode: 'index', intersect: false },
                                            plugins: {
                                                tooltip: {
                                                    callbacks: {
                                                        afterBody: (items) => {
                                                            const i = items[0].dataIndex;
                                                            const lines = [];
                                                            if (data.devices[i]) {
                                                                lines.push('{{ __('Device') }}: ' + data.devices[i]);
                                                            }
                                                            if (data.events[i]) {
                                                                lines.push('{{ __('Event') }}: ' + data.events[i]);
                                                            }
                                                            return lines;
                                                        },
                                                    },
                                                },
                                            },
                                            scales: {
                                                x: {
                                                    ticks: { maxTicksLimit: 12, maxRotation: 0 },
                                                },
                                                y: {
                                                    position: 'left',
                                                    beginAtZero: false,
                                                    title: { display: true, text: '{{ __('ppm') }}' },
                                                },
                                                y1: {
                                                    position: 'right',
                                                    beginAtZero: false,
                                                    grid: { drawOnChartArea: false },
                                                    title: { display: true, text: '{{ __('hPa') }}' },
                                                },
                                            },
                                        },
                                    });
                                }
                            }"
                            class="relative mt-4 h-96 w-full"
                        >
                            <canvas id="co2Pressure-{{ $loop->index }}" x-ref="co2Pressure"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</div>
