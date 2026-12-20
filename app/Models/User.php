<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\EventType;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Lab404\Impersonate\Models\Impersonate;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property-read EventUser $pivot
 */
#[Fillable([
    'name',
    'email',
    'locale',
    'class',
    'profile_picture',
    'last_activity_at',
    'inactivity_warning_sent_at',
    'google_id',
    'google_token',
    'google_refresh_token',
    'elevkar_id',
    'elevkar_token',
    'elevkar_refresh_token',
    'anonymized_at',
    'tos_accepted_at',
    'tos_warning_sent_at',
])]
#[Hidden(['two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Impersonate, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'inactivity_warning_sent_at' => 'datetime',
            'anonymized_at' => 'datetime',
            'tos_accepted_at' => 'datetime',
            'tos_warning_sent_at' => 'datetime',
            // 'password' => 'hashed',
        ];
    }

    public function anonymize(): void
    {
        $this->update([
            'name' => 'Anonymized',
            'email' => 'anonymized_'.$this->id.'@anonymized.com',
            'profile_picture' => null,
            'google_id' => null,
            'google_token' => null,
            'google_refresh_token' => null,
            'elevkar_id' => null,
            'elevkar_token' => null,
            'elevkar_refresh_token' => null,
            'anonymized_at' => now(),
        ]);

        $this->syncRoles([]);
        $this->syncPermissions([]);

        $this->sessions()->delete();
    }

    #[Scope]
    protected function notAnonymized($query)
    {
        return $query->whereNull('anonymized_at');
    }

    public function isAnonymized(): bool
    {
        return $this->anonymized_at !== null;
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class)->orderBy('last_activity', 'desc');
    }

    /**
     * @return HasMany<EventUser, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventUser::class);
    }

    public function activeQrTagRegistration()
    {
        return $this->registrations()
            ->whereHas('event', function ($query) {
                $query->where('event_type', EventType::QR_TAG)
                    ->where('event_ends_at', '>=', now());
            })
            ->whereNull('qr_tag_tagged_at')
            ->where('is_disabled', false)
            ->whereNotNull('qr_tag_token')
            ->latest()
            ->first();
    }

    public function kioskPurchases(): HasMany
    {
        return $this->hasMany(EventKioskPurchase::class, 'operator_id');
    }

    /**
     * @return HasMany<EventDonkenrunPurchase, $this>
     */
    public function donkenrunPurchases(): HasMany
    {
        return $this->hasMany(EventDonkenrunPurchase::class, 'user_id');
    }

    /**
     * Find a donkenrun that is currently open for an event the user is registered for.
     */
    public function activeDonkenrun(): ?EventDonkenrun
    {
        $now = now();

        $registration = $this->registrations()
            ->participants()
            ->whereHas('event.donkenrun', function (Builder $query) use ($now): void {
                $query->where('donkenrun_starts_at', '<=', $now)
                    ->where('donkenrun_ends_at', '>=', $now);
            })
            ->with('event')
            ->first();

        return $registration?->event?->donkenrun;
    }

    /**
     * Get the LAN events the user is registered for where seat booking is open
     * but the user cannot book a seat yet because the event has not been paid for.
     */
    public function seatBookingNeedsPaymentEvents(): Collection
    {
        $now = now();

        return $this->registrations()
            ->where('in_waitinglist', false)
            ->where('is_without_seat_place', false)
            ->where('has_paid', false)
            ->whereHas('event', function (Builder $query) use ($now): void {
                $query->where('event_type', EventType::LAN)
                    ->where('paid_entry', 1)
                    ->where(function (Builder $query) use ($now): void {
                        $query->whereNull('seat_booking_starts_at')
                            ->orWhere('seat_booking_starts_at', '<=', $now);
                    });
            })
            ->with('event')
            ->get()
            ->map(fn (EventUser $registration) => $registration->event)
            ->filter()
            ->values();
    }

    public function meetingAttendances(): HasMany
    {
        return $this->hasMany(MeetingAttendant::class, 'attendant_id');
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_users')
            ->withPivot(['id', 'is_working', 'in_waitinglist', 'has_paid', 'has_arrived', 'event_period_id'])
            ->withTimestamps();
    }

    /**
     * Check if the user has any activity in the system.
     */
    public function hasActivity(): bool
    {
        if ($this->registrations()->exists()) {
            return true;
        }
        if ($this->kioskPurchases()->exists()) {
            return true;
        }
        if ($this->meetingAttendances()->where('has_attended', true)->exists()) {
            return true;
        }
        if ($this->feedback()->exists()) {
            return true;
        }

        return $this->created_at < now()->subDays(30);
    }

    /**
     * Remove the user by either deleting them (if no activity) or anonymizing them.
     *
     * @throws ConnectionException
     */
    public function remove(): void
    {
        $tokenToRevoke = $this->elevkar_refresh_token ?? $this->elevkar_token;

        if ($tokenToRevoke) {
            $response = Http::asForm()
                ->withHeaders([
                    'Origin' => 'https://elevkar-auth.ssis.nu',
                ])
                ->post('https://elevkar-auth.ssis.nu/api/auth/oauth2/revoke', [
                    'token' => $tokenToRevoke,
                    'client_id' => config('services.elevkar.client_id'),
                    'client_secret' => config('services.elevkar.client_secret'),
                ]);

            if (! $response->successful()) {
                GlobalLog::log('Failed revoking elevkar-auth token for removed user', 'system', [$response->body(), $response->status()]);
                GlobalLog::discord_log('red', 'Failed revoking elevkar-auth token for removed user', 'system', [$response->body(), $response->status()]);
            }
        }

        if ($this->hasActivity()) {
            $this->anonymize();

            return;
        }

        $this->sessions()->delete();
        $this->syncRoles([]);
        $this->syncPermissions([]);
        $this->delete();
    }

    public function validClasses(): array
    {
        return [
            'Personal',
            'Alumni',
            'TE'.now()->subMonths(6)->addDays(20)->format('y').'A',
            'TE'.now()->subMonths(6)->addDays(20)->format('y').'B',
            'TE'.now()->subMonths(6)->addDays(20)->format('y').'C',
            'TE'.now()->subMonths(6)->addDays(20)->format('y').'D',
            'TE'.now()->subMonths(6)->addDays(20)->subYear()->format('y').'A',
            'TE'.now()->subMonths(6)->addDays(20)->subYear()->format('y').'B',
            'TE'.now()->subMonths(6)->addDays(20)->subYear()->format('y').'C',
            'TE'.now()->subMonths(6)->addDays(20)->subYear()->format('y').'D',
            'TE'.now()->subMonths(6)->addDays(20)->subYears(2)->format('y').'A',
            'TE'.now()->subMonths(6)->addDays(20)->subYears(2)->format('y').'B',
            'TE'.now()->subMonths(6)->addDays(20)->subYears(2)->format('y').'C',
            'TE'.now()->subMonths(6)->addDays(20)->subYears(2)->format('y').'D',
        ];
    }

    public function canImpersonate(): bool
    {
        return $this->hasPermissionTo('impersonate users');
    }

    public function canBeImpersonated(): bool
    {
        // Let maintainer impersonate whoever besides themselve
        if (auth()->check() && auth()->user()->hasRole('maintainer')) {
            return $this->id !== auth()->id();
        }

        return ! $this->hasAnyRole('admin|super-admin|maintainer');
    }

    /**
     * Check if the user has an external email domain.
     */
    public function isExternal(): bool
    {
        $hd = config('services.google.hd');

        if (empty($hd)) {
            return false;
        }

        return ! str_ends_with($this->email, '@'.$hd);
    }
}
