<?php

declare(strict_types=1);

namespace App\Models;

use App\EventType;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Casts\ArrayObject;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * @method static create(mixed[] $data)
 *
 * @property EventType $event_type
 * @property Carbon $event_starts_at
 * @property Carbon $event_ends_at
 * @property Carbon $display_starts_at
 * @property Carbon|null $seat_booking_starts_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property ArrayObject<string, mixed>|null $seating_settings
 */
#[Fillable([
    'title',
    'room_name',
    'description',
    'event_type',
    'image_path',
    'meta_image_path',
    'num_of_seats',
    'seating_settings',
    'paid_entry',
    'entry_fee',
    'one_hour_periods',
    'interval_length',
    'one_hour_periods_number',
    'display_starts_at',
    'seat_booking_starts_at',
    'event_starts_at',
    'event_ends_at',
    'links',
    'allow_external_domains',
    'is_hidden_event',
])]
#[RouteKey('slug')]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, HasSlug;

    protected function casts(): array
    {
        return [
            'event_type' => EventType::class,
            'links' => AsArrayObject::class,
            'one_hour_periods' => 'boolean',
            'one_hour_periods_number' => 'integer',
            'interval_length' => 'integer',
            'display_starts_at' => 'datetime',
            'seat_booking_starts_at' => 'datetime',
            'seating_settings' => AsArrayObject::class,
            'event_starts_at' => 'datetime',
            'event_ends_at' => 'datetime',
            'allow_external_domains' => 'boolean',
            'is_hidden_event' => 'boolean',
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug');
    }

    protected function formattedDescription(): Attribute
    {
        return Attribute::get(fn (mixed $value, array $attributes) => str($attributes['description'])->markdown());
    }

    public function descriptionWithoutTags(): string
    {
        return html_entity_decode(strip_tags(Str::markdown($this->description)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * @return HasMany<EventUser, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventUser::class);
    }

    /**
     * @return HasMany<QrTagLog, $this>
     */
    public function qrTagLogs(): HasMany
    {
        return $this->hasMany(QrTagLog::class)->latest();
    }

    public function qrTagActiveParticipantsCount(): int
    {
        return $this->registrations()
            ->whereNull('qr_tag_tagged_at')
            ->where('is_disabled', false)
            ->count();
    }

    /**
     * @return HasMany<EventPeriod, $this>
     */
    public function periods(): HasMany
    {
        return $this->hasMany(EventPeriod::class)->orderBy('starts_at');
    }

    /**
     * @return HasMany<EventUser, $this>
     */
    public function participants(): HasMany
    {
        return $this->registrations()->where(function ($query) {
            $query->where('in_waitinglist', false)
                ->orWhereNull('in_waitinglist');
        });
    }

    /**
     * @return HasMany<EventUser, $this>
     */
    public function seatedParticipants(): HasMany
    {
        return $this->participants()->where('is_without_seat_place', false);
    }

    /**
     * @return HasMany<EventUser, $this>
     */
    public function waitingList(): HasMany
    {
        return $this->registrations()->where('in_waitinglist', true);
    }

    public function previous(): ?Event
    {
        return self::where('event_starts_at', '<', $this->event_starts_at)
            ->orderBy('event_starts_at', 'desc')
            ->first();
    }

    /**
     * Number of participants who are eligible for (and holding) a seat place.
     */
    public function seatsTaken(?int $periodId = null): int
    {
        if ($periodId !== null) {
            $period = $this->periods()->find($periodId);

            return $period ? $period->seatsTaken() : 0;
        }

        return $this->seatedParticipants()->count();
    }

    /**
     * Total number of participants, including those without a seat place.
     */
    public function participantsCount(): int
    {
        return $this->participants()->count();
    }

    public function seatsLeft(?int $periodId = null): int
    {
        if ($periodId !== null) {
            $period = $this->periods()->find($periodId);

            return $period ? $period->seatsLeft() : 0;
        }

        if ($this->one_hour_periods) {
            return $this->periods()->where('type', 'period')->get()->sum(fn (EventPeriod $p) => $p->seatsLeft());
        }

        return max(0, $this->num_of_seats - $this->seatsTaken());
    }

    public function hasSeatsLeft(?int $periodId = null): bool
    {
        if ($periodId !== null) {
            $period = $this->periods()->find($periodId);

            return $period && $period->hasSeatsLeft();
        }

        if ($this->one_hour_periods) {
            return $this->periods()->where('type', 'period')->get()->contains(fn (EventPeriod $p) => $p->hasSeatsLeft());
        }

        return $this->seatsLeft() > 0;
    }

    /**
     * @return HasOne<EventKiosk, $this>
     */
    public function kiosk(): HasOne
    {
        return $this->hasOne(EventKiosk::class, 'event_id');
    }

    /**
     * @return HasOne<EventDonkenrun, $this>
     */
    public function donkenrun(): HasOne
    {
        return $this->hasOne(EventDonkenrun::class, 'event_id');
    }

    /**
     * @return HasOne<EventChecklist, $this>
     */
    public function checklist(): HasOne
    {
        return $this->hasOne(EventChecklist::class, 'event_id');
    }

    public function eventPeriods(): Collection
    {
        if (! $this->one_hour_periods) {
            return collect();
        }

        return $this->periods;
    }

    public function canRegister(): bool
    {
        return $this->display_starts_at <= now() && $this->event_ends_at >= now() && ! $this->is_hidden_event;
    }

    public function canUnregister(): bool
    {
        return $this->event_starts_at > now();
    }

    public function isLan(): bool
    {
        return $this->event_type === EventType::LAN;
    }

    /**
     * Check whether the event does not require a payment to attend.
     */
    public function isFree(): bool
    {
        return ! $this->paid_entry;
    }

    /**
     * Check whether seat booking is open for this event.
     *
     * If no seat booking start date is set, booking is always open.
     */
    public function seatBookingOpen(): bool
    {
        if ($this->seat_booking_starts_at === null) {
            return true;
        }

        return $this->seat_booking_starts_at <= now();
    }

    public const int SEATING_ROW_COUNT = 5;

    public const int SEATS_PER_TABLE_CELL = 2;

    public const int DEFAULT_SEATS_PER_ROW = 10;

    /**
     * Letter used to identify each of the 5 seating rows.
     *
     * @return list<string>
     */
    public static function seatingRowLetters(): array
    {
        return ['A', 'B', 'C', 'D', 'E'];
    }

    /**
     * Default number of table cells for each of the 5 rows.
     *
     * @return list<int>
     */
    public static function defaultSeatingRowLengths(): array
    {
        return array_fill(0, self::SEATING_ROW_COUNT, self::DEFAULT_SEATS_PER_ROW);
    }

    /**
     * The seating layout stored on the event, as 5 rows of table cells.
     *
     * Occupancy is not stored here; seats are taken by participants whose
     * event_users.seat_location matches the seat id.
     *
     * @return list<list<list<array{seat: string}>>>
     */
    public function seatingRows(): array
    {
        $settings = $this->seating_settings;

        if (! $settings) {
            return [];
        }

        $rows = $settings['rows'] ?? [];

        return is_array($rows) ? $rows : [];
    }

    /**
     * Number of table cells currently configured for each of the 5 rows.
     *
     * @return list<int>
     */
    public function currentSeatingRowLengths(): array
    {
        $lengths = collect($this->seatingRows())
            ->map(fn (array $row) => count($row))
            ->values();

        return $lengths->isNotEmpty() ? $lengths->all() : self::defaultSeatingRowLengths();
    }

    /**
     * Build the seating settings payload from the wanted number of table cells per row.
     *
     * @param  list<int>  $rowLengths  Number of table cells for each of the 5 rows.
     * @return array{rows: list<list<list<array{seat: string}>>>}
     */
    public static function makeSeatingSettings(array $rowLengths): array
    {
        $rows = [];

        foreach (self::seatingRowLetters() as $index => $letter) {
            $cells = [];
            $numberOfCells = max(0, (int) ($rowLengths[$index] ?? 0));

            for ($cellNumber = 1; $cellNumber <= $numberOfCells; $cellNumber++) {
                $cells[] = [
                    ['seat' => "{$letter}{$cellNumber}-1"],
                    ['seat' => "{$letter}{$cellNumber}-2"],
                ];
            }

            $rows[] = $cells;
        }

        return ['rows' => $rows];
    }

    /**
     * Check if the given user is allowed to register for this event.
     */
    public function allowsUser(User $user): bool
    {
        if ($this->allow_external_domains) {
            return true;
        }

        return ! $user->isExternal();
    }

    public function isQrTagGameStarted(): bool
    {
        return $this->registrations()->whereNotNull('qr_tag_token')->exists();
    }

    public function hasParticipants(): bool
    {
        return $this->registrations()->exists();
    }

    public function canDelete(): bool
    {
        if ($this->created_at > now()->subMinutes(30)) {
            return true;
        }

        return ! $this->hasParticipants();
    }

    public function canEditCriticalFields(): bool
    {
        return ! $this->hasParticipants();
    }

    public function isFinished(): bool
    {
        return $this->event_ends_at < now();
    }

    /**
     * Check whether the event is currently ongoing.
     */
    public function isOngoing(): bool
    {
        return $this->event_starts_at <= now() && $this->event_ends_at >= now();
    }

    public function hasFinishedOverAnHourAgo(): bool
    {
        return Carbon::parse($this->event_ends_at)->addHour() < now();
    }

    /**
     * @return Collection<int, EventUser>
     */
    public function qrTagLeaderboard(): Collection
    {
        return $this->participants()
            ->with('user')
            ->where('is_disabled', false)
            ->orderByDesc('qr_tag_count')
            ->where('qr_tag_count', '>', 0)
            ->take(5)
            ->get();
    }

    #[Scope]
    protected function upcoming($query)
    {
        return $query->where('event_starts_at', '>', now());
    }

    #[Scope]
    protected function active($query)
    {
        return $query->where('event_starts_at', '<=', now())
            ->where('event_ends_at', '>=', now());
    }

    /**
     * Upcoming events that are visible and still open for registration.
     */
    #[Scope]
    protected function registrationOpen($query)
    {
        return $query->where('display_starts_at', '<=', now())
            ->where('event_starts_at', '>', now())
            ->where('event_ends_at', '>=', now())
            ->where('is_hidden_event', false);
    }

    #[Scope]
    protected function finished($query)
    {
        return $query->where('event_ends_at', '<', now());
    }

    #[Scope]
    protected function ofType($query, string|EventType $type)
    {
        return $query->where('event_type', $type);
    }

    #[Scope]
    protected function search($query, string $search)
    {
        return $query->where('title', 'like', '%'.$search.'%');
    }
}
