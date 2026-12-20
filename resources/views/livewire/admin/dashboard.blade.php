<div class=" md:p-6">
    <div class="mb-6 flex flex-col gap-4">
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('home') }}" icon="home">{{ __('Home') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item href="{{ route('admin.dashboard') }}" icon="chart-pie">{{ __('Dashboard Overview') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>
    </div>

    <flux:card class="mb-8 flex items-center justify-center">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            {{-- Total Users --}}
            <div class="flex flex-col gap-2">
                <div class="flex items-center gap-3">
                    <flux:icon.users variant="outline" class="size-6" />
                    <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Total Users') }}</span>
                </div>
                <div class="text-3xl mt-1 font-bold">{{ $this->totalUsers }}</div>
            </div>

            {{-- Active Events --}}
            <div class="flex flex-col gap-2">
                <div class="flex items-center gap-3">
                    <flux:icon.calendar variant="outline" class="size-6" />
                    <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Active Events') }}</span>
                </div>
                <div class="text-3xl mt-1 font-bold">{{ $this->activeEventsCount }}</div>
            </div>

            {{-- Upcoming Events --}}
            <div class="flex flex-col gap-2">
                <div class="flex items-center gap-3">
                    <flux:icon.clock variant="outline" class="size-6" />
                    <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Upcoming Events') }}</span>
                </div>
                <div class="text-3xl mt-1 font-bold">{{ $this->upcomingEventsCount }}</div>
            </div>

            {{-- Kiosk Revenue --}}
            <div class="flex flex-col gap-2">
                <div class="flex items-center gap-3">
                    <flux:icon.banknotes variant="outline" class="size-6" />
                    <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Kiosk Revenue') }}</span>
                </div>
                <div class="text-3xl mt-1 font-bold">{{ $this->totalRevenue }} kr</div>
            </div>
        </div>
    </flux:card>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Latest Event Stats --}}
        <flux:card>
            <div class="flex-col space-y-2 md:flex-row md:space-y-0 items-center justify-between mb-4">
                <h2 class="text-lg font-bold">{{ __('Latest Event Stats') }}</h2>
                @if($this->latestEvent)
                    <flux:badge color="orange" variant="outline">{{ $this->latestEvent->title }}</flux:badge>
                @endif
            </div>

            @if($this->latestEvent)
                <div class="space-y-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="p-4 bg-zinc-50 dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-800">
                            <span class="block text-sm text-zinc-500 dark:text-zinc-400 mb-1">{{ __('Registrations') }}</span>
                            <span class="text-2xl font-bold">{{ $this->latestEventStats['registrations'] }}</span>
                        </div>
                        <div class="p-4 bg-zinc-50 dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-800">
                            <span class="block text-sm text-zinc-500 dark:text-zinc-400 mb-1">{{ __('Attendance') }}</span>
                            <span class="text-2xl font-bold">{{ $this->latestEventStats['attendance'] }}</span>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium">{{ __('Attendance Rate') }}</span>
                            <span class="text-sm font-bold text-orange-500">{{ $this->latestEventStats['attendance_rate'] }}%</span>
                        </div>
                        <div class="w-full bg-zinc-100 dark:bg-zinc-800 rounded-full h-2.5">
                            <div class="bg-orange-500 h-2.5 rounded-full" style="width: {{ $this->latestEventStats['attendance_rate'] }}%"></div>
                        </div>
                    </div>

                    {{--- User Class Distribution For This Event ---}}
                    @if($this->latestEvent()->event_starts_at <= now())
                        <div class="flex flex-col">
                            <h2 class="text-lg font-bold mb-4">{{ __('Class Breakdown') }}</h2>
                            <div
                                x-data="{
                                init() {
                                    const isMobile = window.innerWidth < 768;
                                    const dist = @js($this->latestEventStats['class_distribution']);
                                    const canvas = this.$refs.eventClassChart;
                                    // A Livewire re-render re-runs this init; destroy the previous chart instance
                                    // first (Chart.js throws on a canvas that is already in use) and destroy it
                                    // again if Livewire morphs this element away.
                                    Chart.getChart(canvas)?.destroy();
                                    Alpine.onElRemoved(canvas, () => Chart.getChart(canvas)?.destroy());
                                    new Chart(canvas, {
                                        type: 'doughnut',
                                        data: {
                                            labels: dist.labels,
                                            datasets: [{
                                                data: dist.data,
                                                backgroundColor: dist.colors,
                                                borderWidth: 2,
                                                hoverOffset: 5
                                            }]
                                        },
                                        options: {
                                            responsive: true,
                                            maintainAspectRatio: false,
                                            cutout: '0%',
                                            plugins: {
                                                legend: {
                                                    position: 'bottom',
                                                    labels: {
                                                        usePointStyle: true,
                                                        padding: isMobile ? 10 : 20,
                                                        font: { size: isMobile ? 10 : 12 }
                                                    }
                                                },
                                                tooltip: {
                                                    callbacks: {
                                                        label: function(context) {
                                                            const label = context.label || '';
                                                            const value = context.raw || 0;
                                                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                                            const percentage = Math.round((value / total) * 100);
                                                            return `${label}: ${value} (${percentage}%)`;
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    });
                                }
                            }"
                                class="h-40 md:h-48"
                            >
                                <canvas id="eventClassChart" x-ref="eventClassChart"></canvas>
                            </div>
                        </div>
                    @endif

                    <flux:separator />

                    <flux:button href="{{ route('admin.event.show', $this->latestEvent) }}" variant="ghost" size="sm" class="w-full">
                        {{ __('View Event Details') }}
                    </flux:button>
                </div>
            @else
                <div class="flex flex-col items-center justify-center py-12 text-zinc-400">
                    <flux:icon.calendar class="size-12 mb-4 opacity-20" />
                    <p>{{ __('No event data available.') }}</p>
                </div>
            @endif
        </flux:card>

        {{-- Quick Links --}}
        <flux:card>
            <h2 class="text-lg font-bold mb-4">{{ __('Quick Actions') }}</h2>
            <div class="grow gap-3">
                @can('create articles')
                    <flux:button x-on:click="$flux.modal('create-event').show()" icon="plus" variant="subtle" class="justify-start cursor-pointer">
                        {{ __('Create Event') }}
                    </flux:button>
                @endcan
                @can('view articles')
                        <flux:button href="{{ route('admin.events') }}" icon="layout-grid" variant="subtle" class="justify-start">
                            {{ __('Manage Events') }}
                        </flux:button>
                @endcan
                <flux:button href="{{ route('admin.meetings.index') }}" icon="calendar" variant="subtle" class="justify-start">
                    {{ __('Manage Meetings') }}
                </flux:button>
                @can('manage users')
                        <flux:button href="{{ route('admin.users') }}" icon="users" variant="subtle" class="justify-start">
                            {{ __('Manage Users') }}
                        </flux:button>
                @endcan
                @can('dev')
                    <flux:button href="/admin/pulse" icon="command-line" variant="subtle" class="justify-start">
                        {{ __('Laravel Pulse') }}
                    </flux:button>
                @endcan
            </div>

            @can('dev')
                <div class="mt-8">
                    <h3 class="text-sm font-medium text-zinc-500 dark:text-zinc-400 mb-4">{{ __('System Health') }}</h3>
                    <div class="space-y-4">
                        {{-- Database & PHP --}}
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex items-center gap-2">
                                <flux:icon.server variant="outline" class="size-4 text-zinc-400" />
                                <span>{{ __('Database & PHP') }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <flux:badge color="green" size="sm" inset="top bottom">{{ strtoupper($this->systemStats['db_driver']) }}</flux:badge>
                                <span class="font-mono text-xs">{{ phpversion() }}</span>
                            </div>
                        </div>

                        {{-- Environment --}}
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex items-center gap-2">
                                <flux:icon.cpu-chip variant="outline" class="size-4 text-zinc-400" />
                                <span>{{ __('Environment') }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <flux:badge :color="$this->systemStats['env'] === 'production' ? 'red' : 'blue'" size="sm" inset="top bottom">{{ strtoupper($this->systemStats['env']) }}</flux:badge>
                                @if($this->systemStats['debug'])
                                    <flux:badge color="yellow" size="sm" inset="top bottom">{{ __('DEBUG') }}</flux:badge>
                                @endif
                            </div>
                        </div>

                        {{-- Laravel Version --}}
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex items-center gap-2">
                                <flux:icon.check-badge variant="outline" class="size-4 text-zinc-400" />
                                <span>{{ __('Laravel Version') }}</span>
                            </div>
                            <span class="font-mono text-xs">v{{ $this->systemStats['laravel_version'] }}</span>
                        </div>

                        {{-- Failed Jobs --}}
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex items-center gap-2">
                                <flux:icon.exclamation-triangle variant="outline" class="size-4 text-zinc-400" />
                                <span>{{ __('Failed Jobs') }}</span>
                            </div>
                            @if($this->systemStats['failed_jobs'] > 0)
                                <flux:badge color="red" size="sm" inset="top bottom">{{ $this->systemStats['failed_jobs'] }}</flux:badge>
                            @else
                                <flux:badge color="green" size="sm" inset="top bottom">0</flux:badge>
                            @endif
                        </div>

                        <flux:separator />

                        {{-- Timezone --}}
                        <div class="flex items-center justify-between text-xs pt-2 border-zinc-100 dark:border-zinc-800 text-zinc-500">
                            <span>{{ __('Timezone') }}</span>
                            <span>{{ $this->systemStats['timezone'] }}</span>
                        </div>
                    </div>
                </div>
            @endcan
            @cannot('dev')
                <div class="mt-8">
                    {{-- Placeholder Header --}}
                    <h3 class="text-sm font-medium text-zinc-500 dark:text-zinc-400 mb-4">{{ __('System Health') }}</h3>

                    <div class="space-y-4">
                        {{-- Generic Row 1 --}}
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="size-4 rounded-full bg-zinc-100 dark:bg-zinc-800 animate-pulse"></div>
                                <div class="h-3 w-32 bg-zinc-100 dark:bg-zinc-800 rounded animate-pulse"></div>
                            </div>
                            <div class="h-5 w-12 bg-zinc-100 dark:bg-zinc-800 rounded animate-pulse"></div>
                        </div>

                        {{-- Generic Row 2 --}}
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="size-4 rounded-full bg-zinc-100 dark:bg-zinc-800 animate-pulse"></div>
                                <div class="h-3 w-24 bg-zinc-100 dark:bg-zinc-800 rounded animate-pulse"></div>
                            </div>
                            <div class="h-5 w-16 bg-zinc-100 dark:bg-zinc-800 rounded animate-pulse"></div>
                        </div>

                        {{-- Generic Row 3 --}}
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="size-4 rounded-full bg-zinc-100 dark:bg-zinc-800 animate-pulse"></div>
                                <div class="h-3 w-28 bg-zinc-100 dark:bg-zinc-800 rounded animate-pulse"></div>
                            </div>
                            <div class="h-3 w-8 bg-zinc-100 dark:bg-zinc-800 rounded animate-pulse"></div>
                        </div>

                        {{-- Progress Bar Placeholder --}}
                        <div class="space-y-2 pt-2">
                            <div class="flex justify-between">
                                <div class="h-3 w-20 bg-zinc-100 dark:bg-zinc-800 rounded animate-pulse"></div>
                                <div class="h-3 w-12 bg-zinc-100 dark:bg-zinc-800 rounded animate-pulse"></div>
                            </div>
                            <div class="w-full bg-zinc-100 dark:bg-zinc-800 rounded-full h-1.5 overflow-hidden">
                                <div class="h-full bg-zinc-200 dark:bg-zinc-700 w-1/4 animate-pulse"></div>
                            </div>
                        </div>

                        {{-- Footer Placeholder --}}
                        <div class="flex items-center justify-between pt-2 border-t border-zinc-100 dark:border-zinc-800">
                            <div class="h-3 w-16 bg-zinc-50 dark:bg-zinc-900 rounded animate-pulse"></div>
                            <div class="h-3 w-20 bg-zinc-50 dark:bg-zinc-900 rounded animate-pulse"></div>
                        </div>
                    </div>
                </div>
            @endcannot
        </flux:card>

        <flux:card class="lg:col-span-2">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Attendance History Chart --}}
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold">{{ __('Event Attendance Trends') }}</h2>
                    <flux:badge color="zinc" variant="outline">{{ __('Past 10 Events') }}</flux:badge>
                </div>
                <div
                    x-data="{
                        init() {
                            const isMobile = window.innerWidth < 768;
                            const canvas = this.$refs.attendanceChart;
                            // A Livewire re-render re-runs this init; destroy the previous chart instance
                            // first (Chart.js throws on a canvas that is already in use) and destroy it
                            // again if Livewire morphs this element away.
                            Chart.getChart(canvas)?.destroy();
                            Alpine.onElRemoved(canvas, () => Chart.getChart(canvas)?.destroy());
                            new Chart(canvas, {
                                type: 'bar',
                                data: {
                                    labels: @js($this->attendanceHistory['labels']),
                                    datasets: [
                                        {
                                            label: '{{ __('Registrations') }}',
                                            data: @js($this->attendanceHistory['registrations']),
                                            backgroundColor: '#fb923c',
                                            borderRadius: 6,
                                            order: 2
                                        },
                                        {
                                            label: '{{ __('Attendance') }}',
                                            data: @js($this->attendanceHistory['attendance']),
                                            backgroundColor: '#f87171',
                                            borderRadius: 6,
                                            order: 3
                                        },
                                        {
                                            label: '{{ __('Rate (%)') }}',
                                            data: @js($this->attendanceHistory['rates']),
                                            borderColor: '#3b82f6',
                                            type: 'line',
                                            yAxisID: 'y1',
                                            order: 1,
                                            tension: 0,
                                            pointRadius: 4
                                        }
                                    ]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            position: 'bottom',
                                            labels: { boxWidth: 12, padding: 15, font: { size: isMobile ? 10 : 12 } }
                                        },
                                        tooltip: {
                                            mode: 'index',
                                            intersect: false
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            title: { display: !isMobile, text: '{{ __('Count') }}' },
                                            ticks: { font: { size: isMobile ? 10 : 12 } }
                                        },
                                        y1: {
                                            beginAtZero: true,
                                            max: 100,
                                            position: 'right',
                                            title: { display: !isMobile, text: '{{ __('Rate (%)') }}' },
                                            grid: { drawOnChartArea: false },
                                            ticks: { font: { size: isMobile ? 10 : 12 } }
                                        },
                                        x: {
                                            grid: { display: false },
                                            ticks: {
                                                maxTicksLimit: isMobile ? 5 : 10,
                                                font: { size: isMobile ? 10 : 12 }
                                            }
                                        }
                                    }
                                }
                            });
                        }
                    }"
                    class="h-64 md:h-72"
                >
                    <canvas id="attendanceChart" x-ref="attendanceChart"></canvas>
                </div>
            </div>

            {{-- Meeting Attendance Trends --}}
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold">{{ __('Meeting Attendance Trends') }}</h2>
                    <flux:badge color="zinc" variant="outline">{{ __('Past 10 Meetings') }}</flux:badge>
                </div>
                <div
                    x-data="{
                        init() {
                            const isMobile = window.innerWidth < 768;
                            const canvas = this.$refs.meetingChart;
                            // A Livewire re-render re-runs this init; destroy the previous chart instance
                            // first (Chart.js throws on a canvas that is already in use) and destroy it
                            // again if Livewire morphs this element away.
                            Chart.getChart(canvas)?.destroy();
                            Alpine.onElRemoved(canvas, () => Chart.getChart(canvas)?.destroy());
                            new Chart(canvas, {
                                type: 'bar',
                                data: {
                                    labels: @js($this->meetingAttendanceHistory['labels']),
                                    datasets: [
                                        {
                                            label: '{{ __('Attendees') }}',
                                            data: @js($this->meetingAttendanceHistory['data']),
                                            backgroundColor: '#10b981',
                                            borderRadius: 6,
                                            order: 2
                                        },
                                        {
                                            label: '{{ __('Rate (%)') }}',
                                            data: @js($this->meetingAttendanceHistory['rates']),
                                            borderColor: '#14b8a6',
                                            type: 'line',
                                            yAxisID: 'y1',
                                            order: 1,
                                            tension: 0
                                        }
                                    ]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            position: 'bottom',
                                            labels: { boxWidth: 12, padding: 15, font: { size: isMobile ? 10 : 12 } }
                                        },
                                        tooltip: {
                                            mode: 'index',
                                            intersect: false
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            title: { display: !isMobile, text: '{{ __('Count') }}' },
                                            ticks: { font: { size: isMobile ? 10 : 12 } }
                                        },
                                        y1: {
                                            beginAtZero: true,
                                            max: 100,
                                            position: 'right',
                                            title: { display: !isMobile, text: '{{ __('Rate (%)') }}' },
                                            grid: { drawOnChartArea: false },
                                            ticks: { font: { size: isMobile ? 10 : 12 } }
                                        },
                                        x: {
                                            grid: { display: false },
                                            ticks: {
                                                maxTicksLimit: isMobile ? 5 : 10,
                                                font: { size: isMobile ? 10 : 12 }
                                            }
                                        }
                                    }
                                }
                            });
                        }
                    }"
                    class="h-64 md:h-72"
                >
                    <canvas id="meetingChart" x-ref="meetingChart"></canvas>
                </div>
            </div>

            {{-- Yearly Meeting Attendance --}}
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold">{{ __('Avg. Monthly Meeting Attendance') }}</h2>
                    <flux:badge color="zinc" variant="outline">{{ __('Last 12 Months') }}</flux:badge>
                </div>
                <div
                    x-data="{
                        init() {
                            const isMobile = window.innerWidth < 768;
                            const canvas = this.$refs.yearlyMeetingChart;
                            // A Livewire re-render re-runs this init; destroy the previous chart instance
                            // first (Chart.js throws on a canvas that is already in use) and destroy it
                            // again if Livewire morphs this element away.
                            Chart.getChart(canvas)?.destroy();
                            Alpine.onElRemoved(canvas, () => Chart.getChart(canvas)?.destroy());
                            new Chart(canvas, {
                                type: 'line',
                                data: {
                                    labels: @js($this->meetingAttendanceYearly['labels']),
                                    datasets: [{
                                        label: '{{ __('Avg. Attendees') }}',
                                        data: @js($this->meetingAttendanceYearly['data']),
                                        borderColor: '#14b8a6',
                                        backgroundColor: 'rgba(20, 184, 166, 0.1)',
                                        fill: true,
                                        tension: 0,
                                        pointRadius: 3,
                                        pointHoverRadius: 6
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    interaction: {
                                        intersect: false,
                                        mode: 'index',
                                    },
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: {
                                            mode: 'index',
                                            intersect: false
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            grid: { color: 'rgba(0,0,0,0.05)' },
                                            ticks: { font: { size: isMobile ? 10 : 12 } }
                                        },
                                        x: {
                                            grid: { display: false },
                                            ticks: {
                                                maxTicksLimit: isMobile ? 6 : 12,
                                                font: { size: isMobile ? 10 : 12 }
                                            }
                                        }
                                    }
                                }
                            });
                        }
                    }"
                    class="h-56 md:h-64"
                >
                    <canvas id="yearlyMeetingChart" x-ref="yearlyMeetingChart"></canvas>
                </div>
            </div>

            {{-- Meeting Duration Trends --}}
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold">{{ __('Meeting Duration Trends') }}</h2>
                    <flux:badge color="zinc" variant="outline">{{ __('Minutes') }}</flux:badge>
                </div>
                <div
                    x-data="{
                        init() {
                            const isMobile = window.innerWidth < 768;
                            const canvas = this.$refs.durationChart;
                            // A Livewire re-render re-runs this init; destroy the previous chart instance
                            // first (Chart.js throws on a canvas that is already in use) and destroy it
                            // again if Livewire morphs this element away.
                            Chart.getChart(canvas)?.destroy();
                            Alpine.onElRemoved(canvas, () => Chart.getChart(canvas)?.destroy());
                            new Chart(canvas, {
                                type: 'bar',
                                data: {
                                    labels: @js($this->meetingDurationHistory['labels']),
                                    datasets: [{
                                        label: '{{ __('Minutes') }}',
                                        data: @js($this->meetingDurationHistory['data']),
                                        backgroundColor: '#a855f7',
                                        borderRadius: 6,
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: {
                                            mode: 'index',
                                            intersect: false
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            title: { display: !isMobile, text: '{{ __('Minutes') }}' },
                                            ticks: { font: { size: isMobile ? 10 : 12 } }
                                        },
                                        x: {
                                            grid: { display: false },
                                            ticks: {
                                                maxTicksLimit: isMobile ? 5 : 10,
                                                font: { size: isMobile ? 10 : 12 }
                                            }
                                        }
                                    }
                                }
                            });
                        }
                    }"
                    class="h-56 md:h-64"
                >
                    <canvas id="durationChart" x-ref="durationChart"></canvas>
                </div>
            </div>

            {{-- Yearly Meeting Duration --}}
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold">{{ __('Avg. Monthly Meeting Duration') }}</h2>
                    <flux:badge color="zinc" variant="outline">{{ __('Last 12 Months') }}</flux:badge>
                </div>
                <div
                    x-data="{
                        init() {
                            const isMobile = window.innerWidth < 768;
                            const canvas = this.$refs.yearlyDurationChart;
                            // A Livewire re-render re-runs this init; destroy the previous chart instance
                            // first (Chart.js throws on a canvas that is already in use) and destroy it
                            // again if Livewire morphs this element away.
                            Chart.getChart(canvas)?.destroy();
                            Alpine.onElRemoved(canvas, () => Chart.getChart(canvas)?.destroy());
                            new Chart(canvas, {
                                type: 'line',
                                data: {
                                    labels: @js($this->meetingDurationYearly['labels']),
                                    datasets: [{
                                        label: '{{ __('Avg. Minutes') }}',
                                        data: @js($this->meetingDurationYearly['data']),
                                        borderColor: '#9333ea',
                                        backgroundColor: 'rgba(147, 51, 234, 0.1)',
                                        fill: true,
                                        tension: 0,
                                        pointRadius: 3,
                                        pointHoverRadius: 6
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    interaction: {
                                        intersect: false,
                                        mode: 'index',
                                    },
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: {
                                            mode: 'index',
                                            intersect: false
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            title: { display: !isMobile, text: '{{ __('Minutes') }}' },
                                            ticks: { font: { size: isMobile ? 10 : 12 } }
                                        },
                                        x: {
                                            grid: { display: false },
                                            ticks: {
                                                maxTicksLimit: isMobile ? 6 : 12,
                                                font: { size: isMobile ? 10 : 12 }
                                            }
                                        }
                                    }
                                }
                            });
                        }
                    }"
                    class="h-56 md:h-64"
                >
                    <canvas id="yearlyDurationChart" x-ref="yearlyDurationChart"></canvas>
                </div>
            </div>

            {{-- Kiosk Revenue Chart --}}
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold">{{ __('Kiosk Revenue Trends') }}</h2>
                    <flux:badge color="zinc" variant="outline">{{ __('Last 12 Months') }}</flux:badge>
                </div>
                <div
                    x-data="{
                        init() {
                            const isMobile = window.innerWidth < 768;
                            const canvas = this.$refs.revenueChart;
                            // A Livewire re-render re-runs this init; destroy the previous chart instance
                            // first (Chart.js throws on a canvas that is already in use) and destroy it
                            // again if Livewire morphs this element away.
                            Chart.getChart(canvas)?.destroy();
                            Alpine.onElRemoved(canvas, () => Chart.getChart(canvas)?.destroy());
                            new Chart(canvas, {
                                type: 'line',
                                data: {
                                    labels: @js($this->monthlyRevenue['labels']),
                                    datasets: [{
                                        label: '{{ __('Monthly Revenue (kr)') }}',
                                        data: @js($this->monthlyRevenue['data']),
                                        borderColor: '#8b5cf6',
                                        backgroundColor: 'rgba(139, 92, 246, 0.1)',
                                        fill: true,
                                        tension: 0,
                                        pointRadius: 3,
                                        pointHoverRadius: 6
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    interaction: {
                                        intersect: false,
                                        mode: 'index',
                                    },
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: {
                                            mode: 'index',
                                            intersect: false
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            grid: { color: 'rgba(0,0,0,0.05)' },
                                            ticks: { font: { size: isMobile ? 10 : 12 } }
                                        },
                                        x: {
                                            grid: { display: false },
                                            ticks: {
                                                maxTicksLimit: isMobile ? 6 : 12,
                                                font: { size: isMobile ? 10 : 12 }
                                            }
                                        }
                                    }
                                }
                            });
                        }
                    }"
                    class="h-56 md:h-64"
                >
                    <canvas id="revenueChart" x-ref="revenueChart"></canvas>
                </div>
            </div>

            {{-- User Growth Chart --}}
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold">{{ __('Total User Growth') }}</h2>
                    <flux:badge color="zinc" variant="outline">{{ __('Last 3 Months') }}</flux:badge>
                </div>
                <div
                    x-data="{
                        init() {
                            const isMobile = window.innerWidth < 768;
                            const canvas = this.$refs.growthChart;
                            // A Livewire re-render re-runs this init; destroy the previous chart instance
                            // first (Chart.js throws on a canvas that is already in use) and destroy it
                            // again if Livewire morphs this element away.
                            Chart.getChart(canvas)?.destroy();
                            Alpine.onElRemoved(canvas, () => Chart.getChart(canvas)?.destroy());
                            new Chart(canvas, {
                                type: 'line',
                                data: {
                                    labels: @js($this->userGrowth['labels']),
                                    datasets: [{
                                        label: '{{ __('Total Users') }}',
                                        data: @js($this->userGrowth['data']),
                                        borderColor: '#3b82f6',
                                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                        fill: true,
                                        tension: 0,
                                        pointRadius: 3,
                                        pointHoverRadius: 6,
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    interaction: {
                                        intersect: false,
                                        mode: 'index',
                                    },
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: {
                                            mode: 'index',
                                            intersect: false
                                        }
                                    },
                                    scales: {
                                        y: { beginAtZero: false, ticks: { stepSize: 5 } },
                                        x: {
                                            ticks: {
                                                maxTicksLimit: isMobile ? 5 : 7,
                                                font: { size: isMobile ? 10 : 12 }
                                            },
                                            grid: { display: false }
                                        }
                                    }
                                }
                            });
                        }
                    }"
                    class="h-56 md:h-64"
                >
                    <canvas id="growthChart" x-ref="growthChart"></canvas>
                </div>
            </div>

            {{--- User Class Distribution ---}}
            <div>
                <h2 class="text-lg font-bold mb-4">{{ __('User Distribution by Class') }}</h2>
                <div
                    x-data="{
                        init() {
                            const isMobile = window.innerWidth < 768;
                            const distributionData = @js($this->userClassDistribution());
                            const canvas = this.$refs.classChart;
                            // A Livewire re-render re-runs this init; destroy the previous chart instance
                            // first (Chart.js throws on a canvas that is already in use) and destroy it
                            // again if Livewire morphs this element away.
                            Chart.getChart(canvas)?.destroy();
                            Alpine.onElRemoved(canvas, () => Chart.getChart(canvas)?.destroy());
                            new Chart(canvas, {
                                type: 'doughnut',
                                data: {
                                    labels: distributionData.labels,
                                    datasets: [{
                                        data: distributionData.data,
                                        backgroundColor: distributionData.colors,
                                        borderWidth: 2,
                                        hoverOffset: 5
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    cutout: '0%',
                                    plugins: {
                                        legend: {
                                            position: 'bottom',
                                            labels: {
                                                usePointStyle: true,
                                                padding: isMobile ? 10 : 20,
                                                font: { size: isMobile ? 10 : 12 }
                                            }
                                        },
                                        tooltip: {
                                            callbacks: {
                                                label: function(context) {
                                                    const label = context.label || '';
                                                    const value = context.raw || 0;
                                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                                    const percentage = Math.round((value / total) * 100);
                                                    return `${label}: ${value} (${percentage}%)`;
                                                }
                                            }
                                        }
                                    }
                                }
                            });
                        }
                    }"
                    class="h-64 md:h-72"
                >
                    <canvas id="classChart" x-ref="classChart"></canvas>
                </div>
            </div>
            </div>
        </flux:card>
    </div>

    <x-admin.event.modal />
</div>
