<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\AirQualitySample;
use App\Models\Event;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class AirQuality extends Component
{
    #[Url]
    public int $hours = 168;

    #[Url]
    public string $scope = 'all';

    /**
     * The query-provided hours value, clamped to a sane window.
     */
    #[Computed]
    public function windowHours(): int
    {
        return max(1, min(168, $this->hours));
    }

    /**
     * The chart payload, grouped per room: one entry per room with
     * labels + one series per measured value, in sample order.
     *
     * @return array{rooms: array<string, array{labels: list<string>, temp: list<float|null>, co: list<float|null>, co2: list<float|null>, pressure: list<float|null>, devices: list<string|null>, events: list<string|null>}>, count: int}
     */
    #[Computed]
    public function chartData(): array
    {
        $since = now()->subHours($this->windowHours());

        $samples = AirQualitySample::query()
            ->where('sample_taken_at', '>=', $since)
            ->when($this->scope === 'events', fn ($query) => $query->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('events')
                    ->whereColumn('events.event_starts_at', '<=', 'air_quality_samples.sample_taken_at')
                    ->whereColumn('events.event_ends_at', '>', 'air_quality_samples.sample_taken_at');
            }))
            ->orderBy('sample_taken_at')
            ->limit(1000)
            ->with('device')
            ->get();

        $events = Event::where('event_starts_at', '<', now())
            ->where('event_ends_at', '>', $since)
            ->get();

        $rooms = $samples
            ->groupBy(fn (AirQualitySample $sample) => data_get($sample, 'device.room_name') ?? __('Unassigned'))
            ->sortKeys()
            ->map(fn (Collection $roomSamples) => $this->roomChartData($roomSamples, $events))
            ->all();

        return [
            'rooms' => $rooms,
            'count' => $samples->count(),
        ];
    }

    /**
     * The per-series chart data for a set of samples.
     *
     * @param  Collection<int, AirQualitySample>  $samples
     * @param  Collection<int, Event>  $events
     * @return array{labels: list<string>, temp: list<float|null>, co: list<float|null>, co2: list<float|null>, pressure: list<float|null>, devices: list<string|null>, events: list<string|null>}
     */
    private function roomChartData(Collection $samples, Collection $events): array
    {
        $points = $samples
            ->map(function (AirQualitySample $sample) use ($events): array {
                $event = $events->first(fn (Event $candidate) => $candidate->event_starts_at <= $sample->sample_taken_at
                    && $sample->sample_taken_at < $candidate->event_ends_at);

                return [
                    'label' => $sample->sample_taken_at->format('Y-m-d H:i'),
                    'temp' => $sample->temp,
                    'co' => $sample->carbon_monoxide,
                    'co2' => $sample->carbon_dioxide,
                    'pressure' => $sample->pressure,
                    'device' => $sample->device?->name,
                    'event' => $event?->title,
                ];
            })->values();

        return [
            'labels' => $points->pluck('label')->all(),
            'temp' => $points->pluck('temp')->all(),
            'co' => $points->pluck('co')->all(),
            'co2' => $points->pluck('co2')->all(),
            'pressure' => $points->pluck('pressure')->all(),
            'devices' => $points->pluck('device')->all(),
            'events' => $points->pluck('event')->all(),
        ];
    }

    public function render(): View
    {
        return view('livewire.air-quality')
            ->layout('layouts.app', ['title' => __('Air Quality')]);
    }
}
