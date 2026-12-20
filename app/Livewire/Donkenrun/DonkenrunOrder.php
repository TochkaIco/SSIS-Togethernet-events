<?php

declare(strict_types=1);

namespace App\Livewire\Donkenrun;

use App\Models\EventDonkenrun;
use App\Models\EventDonkenrunPurchase;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Public donkenrun view where registered participants can browse the menu,
 * place an order and edit it later (until the order has been received).
 */
class DonkenrunOrder extends Component
{
    public EventDonkenrun $donkenrun;

    /**
     * Pending cart, keyed by article id. Seeded from the user's existing
     * order so the order can be edited later.
     *
     * @var array<int, int>
     */
    public array $cart = [];

    public function mount(): void
    {
        $order = $this->userOrder();

        if ($order instanceof EventDonkenrunPurchase) {
            $this->cart = $order->items
                ->mapWithKeys(fn ($item) => [$item->article_id => $item->amount])
                ->all();
        }
    }

    /**
     * Check whether the donkenrun is open (between its start and end times).
     */
    public function isDonkenrunOpen(): bool
    {
        return $this->donkenrun->donkenrun_starts_at <= now() && $this->donkenrun->donkenrun_ends_at >= now();
    }

    /**
     * Check whether the current user is allowed to add, edit or place items in an order.
     */
    public function canModifyOrder(): bool
    {
        if (! Auth::check() || ! $this->isDonkenrunOpen()) {
            return false;
        }

        if ($this->userOrder()?->isReceived()) {
            return false;
        }

        return $this->isRegisteredParticipant();
    }

    /**
     * Get a human readable reason why the current user cannot modify an order, or null if they can.
     */
    public function orderBlockReason(): ?string
    {
        if (! Auth::check()) {
            return __('Please log in to place an order.');
        }

        if (! $this->isRegisteredParticipant()) {
            return __('You need to be registered for this event to place an order.');
        }

        if (! $this->isDonkenrunOpen()) {
            return $this->donkenrun->donkenrun_starts_at > now()
                ? __('The donkenrun has not started yet.')
                : __('The donkenrun has closed.');
        }

        if ($this->userOrder()?->isReceived()) {
            return __('Your order has been received and can no longer be edited.');
        }

        return null;
    }

    public function addToCart(int $articleId): void
    {
        if (! $this->canModifyOrder()) {
            return;
        }

        $article = $this->donkenrun->articles()->find($articleId);

        if (! $article) {
            return;
        }

        $this->cart[$articleId] = ($this->cart[$articleId] ?? 0) + 1;
    }

    public function decrementCart(int $articleId): void
    {
        if (! $this->canModifyOrder() || ! isset($this->cart[$articleId])) {
            return;
        }

        $this->cart[$articleId]--;

        if ($this->cart[$articleId] <= 0) {
            unset($this->cart[$articleId]);
        }
    }

    /**
     * Create the user's order, or update it if one already exists.
     *
     * @throws \Throwable
     */
    public function placeOrder(): void
    {
        if (! $this->canModifyOrder()) {
            if ($reason = $this->orderBlockReason()) {
                Flux::toast(text: $reason, heading: __('Error'), variant: 'danger');
            }

            return;
        }

        if ($this->cartCount() === 0) {
            Flux::toast(text: __('Your order is empty.'), heading: __('Error'), variant: 'danger');

            return;
        }

        $order = $this->userOrder();
        $total = $this->cartTotal();

        DB::transaction(function () use ($order, $total): void {
            if ($order instanceof EventDonkenrunPurchase) {
                $order->items()->delete();

                $order->update(['cost' => $total]);
            } else {
                $order = $this->donkenrun->purchases()->create([
                    'donkenrun_id' => $this->donkenrun->id,
                    'user_id' => Auth::id(),
                    'cost' => $total,
                ]);
            }

            foreach ($this->cart as $articleId => $amount) {
                $article = $this->donkenrun->articles()->findOrFail($articleId);

                $order->items()->create([
                    'article_id' => $article->id,
                    'amount' => $amount,
                    'cost' => $article->cost * $amount,
                ]);
            }
        });

        Flux::toast(text: $order instanceof EventDonkenrunPurchase ? __('Your order has been updated.') : __('Your order has been placed.'), heading: __('Success'), variant: 'success');
    }

    /**
     * Get the authenticated user's latest order for this donkenrun, if any.
     */
    #[Computed]
    public function userOrder(): ?EventDonkenrunPurchase
    {
        if (! Auth::check()) {
            return null;
        }

        return $this->donkenrun->purchases()
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->with('items.article')
            ->first();
    }

    #[Computed]
    public function cartCount(): int
    {
        return array_sum($this->cart);
    }

    #[Computed]
    public function cartTotal(): float
    {
        $total = 0.0;

        foreach ($this->cart as $articleId => $amount) {
            $article = $this->donkenrun->articles->firstWhere('id', $articleId);

            if ($article) {
                $total += (float) $article->cost * $amount;
            }
        }

        return $total;
    }

    /**
     * Swish QR code data uri for the user's current order, or null when there is
     * nothing to pay (no order, already received or no swish number configured).
     */
    #[Computed]
    public function swishQrCode(): ?string
    {
        $order = $this->userOrder();

        if (! $order instanceof EventDonkenrunPurchase || $order->isReceived() || ! $this->donkenrun->swish_number) {
            return null;
        }

        return $this->donkenrun->getSwishQrCode((float) $order->cost);
    }

    protected function isRegisteredParticipant(): bool
    {
        $user = Auth::user();

        if (! $user || ! $this->donkenrun->event) {
            return false;
        }

        return $this->donkenrun->event
            ->registrations()
            ->participants()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function render(): View
    {
        $this->donkenrun->load(['articles.category', 'event']);

        $articles = $this->donkenrun->articles->groupBy(
            fn ($article) => $article->category->name ?? __('No category')
        );

        return view('livewire/donkenrun/order', [
            'articles' => $articles,
        ]);
    }
}
