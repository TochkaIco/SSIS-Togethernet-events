<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Events\Tabs\Donkenrun;

use App\Models\Event;
use App\Models\EventDonkenrunCategory;
use App\Models\EventDonkenrunPurchase;
use App\Models\GlobalLog;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;

class Donkenrun extends Component
{
    use WithFileUploads, WithPagination;

    public Event $event;

    #[Url]
    public string $subTab = 'articles';

    #[Url(except: '')]
    public string $search = '';

    public string $filterClassGroup = '';

    public string $swishNumber = '';

    public float $cartTotal = 0.00;

    public string $swishQrCodeData = '';

    public string $imagePath = '';

    public $image;

    public bool $showArticleModal = false;

    public bool $showCategoryModal = false;

    public bool $storeArticleImageUrl = false;

    public bool $showImportModal = false;

    public ?int $editingArticleId = null;

    public ?int $editingCategoryId = null;

    public ?int $editingDonkenrunId = null;

    public string $donkenrunStartsAt = '';

    public string $donkenrunEndsAt = '';

    public string $articleName = '';

    public ?int $articleCategoryId = null;

    public string $articleCost = '0';

    public string $articleImageUrl = '';

    public string $categoryName = '';

    public ?int $importEventId = null;

    public string $importStartsAt = '';

    public string $importEndsAt = '';

    public array $cart = [];

    public ?int $selectedPurchaseId = null;

    public ?int $deletingArticleId = null;

    public ?int $deletingCategoryId = null;

    public ?int $deletingPurchaseId = null;

    public ?int $selectedSellCategoryId = null;

    public string $receivedFilter = 'all';

    protected $listeners = [
        'refreshDonkenrun' => '$refresh',
    ];

    public function mount(): void
    {
        $this->authorize('manage donkenrun');
        $this->swishNumber = old('swishNumber', (string) ($this->event->donkenrun->swish_number ?? ''));
    }

    /**
     * Reset pagination when search or filters change.
     */
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterClassGroup(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function stats(): array
    {
        $donkenrun = $this->event->donkenrun;
        if (! $donkenrun) {
            return [];
        }

        $totalRevenue = $donkenrun->purchases()->sum('cost');

        $salesByCategory = DB::table('event_donkenrun_purchase_items')
            ->join('event_donkenrun_articles', 'event_donkenrun_purchase_items.article_id', '=', 'event_donkenrun_articles.id')
            ->join('event_donkenrun_categories', 'event_donkenrun_articles.category_id', '=', 'event_donkenrun_categories.id')
            ->join('event_donkenrun_purchases', 'event_donkenrun_purchase_items.purchase_id', '=', 'event_donkenrun_purchases.id')
            ->where('event_donkenrun_purchases.donkenrun_id', $donkenrun->id)
            ->selectRaw('event_donkenrun_categories.name as category_name, SUM(event_donkenrun_purchase_items.cost) as total')
            ->groupBy('event_donkenrun_categories.name')
            ->get();

        $topSellingArticles = DB::table('event_donkenrun_purchase_items')
            ->join('event_donkenrun_articles', 'event_donkenrun_purchase_items.article_id', '=', 'event_donkenrun_articles.id')
            ->join('event_donkenrun_purchases', 'event_donkenrun_purchase_items.purchase_id', '=', 'event_donkenrun_purchases.id')
            ->where('event_donkenrun_purchases.donkenrun_id', $donkenrun->id)
            ->selectRaw('event_donkenrun_articles.name as article_name, SUM(event_donkenrun_purchase_items.amount) as total_quantity, SUM(event_donkenrun_purchase_items.cost) as total_revenue')
            ->groupBy('event_donkenrun_articles.name')
            ->orderByDesc('total_quantity')
            ->take(10)
            ->get();

        $articlesSold = DB::table('event_donkenrun_purchase_items')
            ->join('event_donkenrun_purchases', 'event_donkenrun_purchase_items.purchase_id', '=', 'event_donkenrun_purchases.id')
            ->where('event_donkenrun_purchases.donkenrun_id', $donkenrun->id)
            ->selectRaw('SUM(event_donkenrun_purchase_items.amount) as total_quantity')
            ->groupBy('event_donkenrun_purchase_items.article_id')
            ->pluck('total_quantity')
            ->map(fn ($t) => (int) $t)
            ->toArray();

        $start = Carbon::parse($this->event->event_starts_at);
        $end = Carbon::parse($this->event->event_ends_at);

        $period = CarbonPeriod::create(
            $start->copy()->startOfHour(),
            '1 hour',
            $end->copy()->startOfHour()
        );

        $eventHours = [];
        foreach ($period as $date) {
            $eventHours[] = $date->format('Y-m-d H:00');
        }

        $rawHourlySales = DB::table('event_donkenrun_purchases')
            ->where('donkenrun_id', $donkenrun->id)
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m-%d %H:00") as hour, SUM(cost) as total')
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->keyBy('hour');

        $hourlySales = collect($eventHours)->map(function ($hour) use ($rawHourlySales): array {
            return [
                'hour' => Carbon::parse($hour)->format('H:00'),
                'total' => $rawHourlySales->get($hour)->total ?? 0,
            ];
        });

        return [
            'total_revenue' => $totalRevenue,
            'category_distribution' => [
                'labels' => $salesByCategory->pluck('category_name')->toArray(),
                'data' => $salesByCategory->pluck('total')->map(fn ($t) => (int) $t)->toArray(),
                'colors' => $salesByCategory->map(fn ($item) => '#'.substr(md5($item->category_name), 0, 6))->toArray(),
            ],
            'top_articles' => [
                'labels' => $topSellingArticles->pluck('article_name')->toArray(),
                'quantities' => $topSellingArticles->pluck('total_quantity')->map(fn ($t) => (int) $t)->toArray(),
                'revenues' => $topSellingArticles->pluck('total_revenue')->map(fn ($t) => (int) $t)->toArray(),
            ],
            'articles_sold' => array_sum($articlesSold),
            'hourly_sales' => [
                'labels' => $hourlySales->pluck('hour')->toArray(),
                'data' => $hourlySales->pluck('total')->map(fn ($t) => (int) $t)->toArray(),
            ],
        ];
    }

    public function setSubTab(string $tab): void
    {
        $this->subTab = $tab;
        $this->resetPage();
    }

    public function openDonkenrunModal(): void
    {
        $this->authorize('manage donkenrun');

        $donkenrun = $this->event->donkenrun;

        if ($donkenrun) {
            $this->editingDonkenrunId = $donkenrun->id;
            $this->donkenrunStartsAt = $donkenrun->donkenrun_starts_at->format('Y-m-d\TH:i');
            $this->donkenrunEndsAt = $donkenrun->donkenrun_ends_at->format('Y-m-d\TH:i');
        } else {
            $this->editingDonkenrunId = null;
            $this->reset(['donkenrunStartsAt', 'donkenrunEndsAt']);
        }

        $this->modal('donkenrun-create-modal')->show();
    }

    public function saveDonkenrun(): void
    {
        $this->authorize('manage donkenrun');

        $this->validate([
            'donkenrunStartsAt' => 'required|date',
            'donkenrunEndsAt' => ['required', 'date', 'after:donkenrunStartsAt'],
        ]);

        $donkenrun = $this->event->donkenrun;

        if ($donkenrun) {
            $donkenrun->update([
                'donkenrun_starts_at' => $this->donkenrunStartsAt,
                'donkenrun_ends_at' => $this->donkenrunEndsAt,
            ]);

            Flux::toast(__('Donkenrun updated successfully.'), variant: 'success');
        } else {
            $this->event->donkenrun()->create([
                'donkenrun_starts_at' => $this->donkenrunStartsAt,
                'donkenrun_ends_at' => $this->donkenrunEndsAt,
            ]);

            Flux::toast(__('Donkenrun created successfully.'), variant: 'success');
        }

        $this->modal('donkenrun-create-modal')->close();
        $this->reset(['donkenrunStartsAt', 'donkenrunEndsAt', 'editingDonkenrunId']);
        $this->dispatch('refreshdonkenrun');
    }

    public function openArticleModal(?int $articleId = null): void
    {
        $this->authorize('manage donkenrun');

        $this->reset(['articleName', 'articleCategoryId', 'articleCost', 'articleImageUrl', 'imagePath', 'storeArticleImageUrl']);
        $this->editingArticleId = $articleId;

        if ($articleId) {
            $article = $this->event->donkenrun?->articles()->find($articleId);
            if ($article) {
                $this->articleName = $article->name;
                $this->articleCategoryId = $article->category_id;
                $this->articleCost = (string) $article->cost;
                $this->articleImageUrl = $article->image_url ?? '';
                $this->imagePath = $article->image_path ?? '';
                $this->storeArticleImageUrl = ! empty($article->image_url);
            }
        }

        $this->showArticleModal = true;
    }

    public function removeImage(): void
    {
        $this->authorize('manage donkenrun');

        if ($this->editingArticleId) {
            $article = $this->event->donkenrun?->articles()->find($this->editingArticleId);
            if ($article && $article->image_path && Storage::disk('public')->exists($article->image_path)) {
                Storage::disk('public')->delete($article->image_path);
            }
        }

        $this->image = null;
        $this->imagePath = '';
        $this->articleImageUrl = '';
    }

    public function saveArticle(): void
    {
        $this->authorize('manage donkenrun');

        $donkenrun = $this->event->donkenrun;
        if (! $donkenrun) {
            Flux::toast(__('No donkenrun found.'), variant: 'warning');

            return;
        }

        $normalizedCost = (float) str_replace(',', '.', $this->articleCost);

        $this->validate([
            'articleName' => 'required|string|max:255',
            'articleCategoryId' => [
                'nullable',
                Rule::exists('event_donkenrun_categories', 'id')->where(function ($query) use ($donkenrun) {
                    $query->where('donkenrun_id', $donkenrun->id);
                }),
            ],
            'articleCost' => 'required|numeric|min:0',
            'articleImageUrl' => 'nullable|url|string|max:500',
            'image' => [
                'nullable',
                File::types(['avif', 'jpeg', 'jpg', 'png', 'webp'])
                    ->max(12288),
            ],
        ]);

        if ($this->image) {
            // Store original then convert to webp
            $originalPath = $this->image->store('donkenrun', 'public');
            $originalFull = Storage::disk('public')->path($originalPath);
            $webpPath = pathinfo($originalPath, PATHINFO_DIRNAME).'/'.pathinfo($originalPath, PATHINFO_FILENAME).'.webp';
            Image::load($originalFull)
                ->fit(Fit::Max, 800, 600)
                ->format('webp')
                ->save(Storage::disk('public')->path($webpPath));
            // Delete original
            Storage::disk('public')->delete($originalPath);
            $this->imagePath = $webpPath;
        }

        if ($this->editingArticleId) {
            $article = $donkenrun->articles()->findOrFail($this->editingArticleId);

            if ($this->image && $article->image_path && Storage::disk('public')->exists($article->image_path)) {
                Storage::disk('public')->delete($article->image_path);
            }

            $article->update([
                'name' => $this->articleName,
                'category_id' => $this->articleCategoryId,
                'cost' => $normalizedCost,
                'image_url' => $this->articleImageUrl ?: null,
                'image_path' => $this->imagePath ?: null,
            ]);
            Flux::toast(__('Article updated successfully.'), variant: 'success');
        } else {
            $donkenrun->articles()->create([
                'name' => $this->articleName,
                'category_id' => $this->articleCategoryId,
                'cost' => $this->articleCost,
                'image_url' => $this->articleImageUrl ?: null,
                'image_path' => $this->imagePath ?: null,
            ]);
            Flux::toast(__('Article created successfully.'), variant: 'success');
        }

        $this->showArticleModal = false;
        $this->reset('image');
        $this->dispatch('refreshdonkenrun');
    }

    public function confirmDeleteArticle(int $articleId): void
    {
        $this->authorize('manage donkenrun');

        $this->deletingArticleId = $articleId;
        $this->modal('delete-article-modal')->show();
    }

    public function deleteArticle(): void
    {
        $this->authorize('manage donkenrun');

        if ($this->deletingArticleId) {
            $article = $this->event->donkenrun?->articles()->findOrFail($this->deletingArticleId);
            $imagePath = $article->image_path;

            $article->delete();

            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }

            Flux::toast(__('Article deleted.'), variant: 'success');
            $this->deletingArticleId = null;
            $this->modal('delete-article-modal')->close();
            $this->dispatch('refreshdonkenrun');
        }
    }

    public function openCategoryModal(?int $categoryId = null): void
    {
        $this->authorize('manage donkenrun');

        $this->reset(['categoryName']);
        $this->editingCategoryId = $categoryId;

        if ($categoryId) {
            $category = $this->event->donkenrun?->categories()->find($categoryId);
            if ($category) {
                $this->categoryName = $category->name;
            }
        }

        $this->showCategoryModal = true;
    }

    public function saveCategory(): void
    {
        $this->authorize('manage donkenrun');

        $donkenrun = $this->event->donkenrun;
        if (! $donkenrun) {
            Flux::toast(__('No donkenrun found.'), variant: 'warning');

            return;
        }

        $this->validate([
            'categoryName' => 'required|string|max:255',
        ]);

        if ($this->editingCategoryId) {
            EventDonkenrunCategory::findOrFail($this->editingCategoryId)->update([
                'name' => $this->categoryName,
            ]);
            Flux::toast(__('Category updated.'), variant: 'success');
        } else {
            $donkenrun->categories()->create([
                'name' => $this->categoryName,
            ]);
            Flux::toast(__('Category created.'), variant: 'success');
        }

        $this->showCategoryModal = false;
        $this->dispatch('refreshdonkenrun');
    }

    public function confirmDeleteCategory(int $categoryId): void
    {
        $this->authorize('manage donkenrun');

        $this->deletingCategoryId = $categoryId;
        $this->modal('delete-category-modal')->show();
    }

    public function deleteCategory(): void
    {
        $this->authorize('manage donkenrun');

        $donkenrun = $this->event->donkenrun;
        if (! $donkenrun || ! $this->deletingCategoryId) {
            Flux::toast(__('No donkenrun found or no category selected.'), variant: 'warning');

            return;
        }

        $category = $donkenrun->categories()->findOrFail($this->deletingCategoryId);

        if ($category->articles()->exists()) {
            Flux::toast(__('Cannot delete category with articles.'), variant: 'warning');
            $this->deletingCategoryId = null;
            $this->modal('delete-category-modal')->close();

            return;
        }

        $category->delete();
        Flux::toast(__('Category deleted.'), variant: 'success');
        $this->deletingCategoryId = null;
        $this->modal('delete-category-modal')->close();
        $this->dispatch('refreshdonkenrun');
    }

    public function openImportModal(): void
    {
        $this->authorize('manage donkenrun');

        $donkenrun = $this->event->donkenrun;

        $this->reset(['importEventId']);
        $this->importStartsAt = $donkenrun?->donkenrun_starts_at->format('Y-m-d\TH:i') ?? $this->event->event_starts_at->format('Y-m-d\TH:i');
        $this->importEndsAt = $donkenrun?->donkenrun_ends_at->format('Y-m-d\TH:i') ?? $this->event->event_ends_at->format('Y-m-d\TH:i');
        $this->showImportModal = true;
    }

    /**
     * @throws \Throwable
     */
    public function importFromEvent(): void
    {
        $this->authorize('manage donkenrun');

        $sourceEvent = Event::findOrFail($this->importEventId);

        if (! $sourceEvent->donkenrun) {
            Flux::toast(__('Source event has no donkenrun.'), variant: 'warning');

            return;
        }

        $donkenrun = $this->event->donkenrun;
        if (! $donkenrun) {
            Flux::toast(__('No donkenrun found.'), variant: 'warning');

            return;
        }

        $this->validate([
            'importEventId' => ['required', 'integer', 'exists:events,id'],
            'importStartsAt' => 'required|date',
            'importEndsAt' => ['required', 'date', 'after:importStartsAt'],
        ]);

        DB::transaction(function () use ($sourceEvent, $donkenrun) {
            $categoryMapping = [];

            // Get all categories linked to articles in the source donkenrun
            $sourceCategories = $sourceEvent->donkenrun->articles->pluck('category')->filter()->unique('id');

            foreach ($sourceCategories as $sourceCategory) {
                $newCategory = $donkenrun->categories()->create([
                    'name' => $sourceCategory->name,
                ]);
                $categoryMapping[$sourceCategory->id] = $newCategory->id;
            }

            foreach ($sourceEvent->donkenrun->articles as $sourceArticle) {
                $newImagePath = null;

                if ($sourceArticle->image_path && Storage::disk('public')->exists($sourceArticle->image_path)) {
                    $extension = pathinfo($sourceArticle->image_path, PATHINFO_EXTENSION);

                    $newFileName = Str::uuid().'.'.$extension;
                    $newImagePath = 'donkenrun/'.$newFileName;

                    if (! Storage::disk('public')->copy($sourceArticle->image_path, $newImagePath)) {
                        // Fallback to null if the disk copy fails
                        $newImagePath = null;
                    }
                }

                $donkenrun->articles()->create([
                    'name' => $sourceArticle->name,
                    'category_id' => $sourceArticle->category_id ? ($categoryMapping[$sourceArticle->category_id] ?? null) : null,
                    'cost' => $sourceArticle->cost,
                    'image_url' => $sourceArticle->image_url,
                    'image_path' => $newImagePath,
                ]);
            }

            $donkenrun->update([
                'donkenrun_starts_at' => $this->importStartsAt,
                'donkenrun_ends_at' => $this->importEndsAt,
            ]);
        });

        Flux::toast(__('donkenrun imported successfully.'), variant: 'success');
        $this->showImportModal = false;
        $this->dispatch('refreshdonkenrun');
    }

    public function viewPurchase(int $purchaseId): void
    {
        $this->authorize('manage donkenrun');

        $this->selectedPurchaseId = $purchaseId;
        $this->modal('purchase-modal')->show();
    }

    public function viewPurchaseQrCode(int $purchaseId): void
    {
        $this->authorize('manage donkenrun');

        $purchase = EventDonkenrunPurchase::find($purchaseId);
        $this->cartTotal = (float) ($purchase->cost ?? 0.00);

        $this->swishQrCodeData = $this->event->donkenrun->getSwishQrCode($this->cartTotal);

        if ($this->swishQrCodeData !== '' && $this->swishQrCodeData !== '0') {
            $this->modal('swish-qr-code-modal')->show();
        } else {
            Flux::toast(__('Could not generate QR code. Please try again.'), variant: 'danger');
        }
    }

    /**
     * Toggle the received state of an order (mark it as received or unreceived).
     */
    public function toggleReceived(int $purchaseId): void
    {
        $this->authorize('manage donkenrun');

        $purchase = $this->event->donkenrun?->purchases()->find($purchaseId);

        if (! $purchase) {
            return;
        }

        $markAsReceived = ! $purchase->isReceived();

        $purchase->update(['received_at' => $markAsReceived ? now() : null]);

        GlobalLog::log($markAsReceived ? 'Donkenrun order marked as received' : 'Donkenrun order marked as not received', 'donkenrun', [
            'event_id' => $this->event->id,
            'purchase_id' => $purchase->id,
        ]);

        Flux::toast(text: $markAsReceived ? __('Order marked as received.') : __('Order marked as not received.'), heading: __('Success'), variant: 'success');
    }

    public function confirmDeletePurchase(int $purchaseId): void
    {
        $this->authorize('manage donkenrun');

        if ($this->event->hasFinishedOverAnHourAgo()) {
            Flux::toast(__('The event has already ended..'), variant: 'danger');

            return;
        }

        $this->deletingPurchaseId = $purchaseId;
        $this->modal('delete-purchase-modal')->show();
    }

    /**
     * @throws \Throwable
     */
    public function deletePurchase(): void
    {
        $this->authorize('manage donkenrun');

        if ($this->event->hasFinishedOverAnHourAgo()) {
            Flux::toast(__('The event has already ended..'), variant: 'danger');

            return;
        }

        if ($this->deletingPurchaseId) {
            $purchase = $this->event->donkenrun?->purchases()->findOrFail($this->deletingPurchaseId);

            $purchase->delete();

            Flux::toast(__('Purchase deleted.'), variant: 'success');
            GlobalLog::log('Purchase deleted.', 'donkenrun', ['event_id' => $this->event->id, 'event_title' => $this->event->title]);
            $this->deletingPurchaseId = null;
            $this->modal('delete-purchase-modal')->close();
            $this->dispatch('refreshdonkenrun');
        }
    }

    public function openSwishManagementModal(): void
    {
        $this->authorize('manage donkenrun');

        $this->modal('swish-management-modal')->show();
    }

    public function saveSwishNumber(): void
    {
        $this->authorize('manage donkenrun');

        $this->validate([
            'swishNumber' => 'required|integer',
        ]);
        $this->event->donkenrun->swish_number = $this->swishNumber;
        $this->event->donkenrun->update();
        $this->modal('swish-management-modal')->close();
    }

    public function render(): View
    {
        $donkenrun = $this->event->donkenrun;

        $categories = $donkenrun->categories ?? collect();

        $sellCategories = $categories->whereIn('id', $donkenrun?->articles->pluck('category_id')->filter()->unique() ?? []);

        $articles = $donkenrun?->articles()
            ->when($this->selectedSellCategoryId, fn ($query) => $query->where('category_id', $this->selectedSellCategoryId))
            ->get() ?? collect();

        $purchases = $donkenrun?->purchases()
            ->with(['operator', 'user', 'items.article'])
            ->when($this->search !== '' || $this->filterClassGroup !== '', function ($query) {
                return $query->whereHas('user', function (Builder $q) {
                    $q->when($this->search, function (Builder $q) {
                        $q->where(function (Builder $sub) {
                            $sub->where('name', 'like', '%'.$this->search.'%')
                                ->orWhere('email', 'like', '%'.$this->search.'%');
                        });
                    })
                        ->when($this->filterClassGroup, function ($q) {
                            $q->where('class', 'like', $this->filterClassGroup.'%');
                        });
                });
            })
            ->when($this->receivedFilter === 'received', fn ($query) => $query->whereNotNull('received_at'))
            ->when($this->receivedFilter === 'unreceived', fn ($query) => $query->whereNull('received_at'))
            ->orderBy('created_at', 'desc')
            ->paginate(15) ?? collect();

        $totalEarned = $donkenrun?->purchases()->sum('cost') ?? 0;

        $availableEvents = Event::where('id', '!=', $this->event->id)
            ->whereHas('donkenrun')
            ->get();

        return view('livewire.admin.events.tabs.donkenrun.donkenrun', [
            'donkenrun' => $donkenrun,
            'categories' => $categories,
            'sellCategories' => $sellCategories,
            'articles' => $articles,
            'purchases' => $purchases,
            'totalEarned' => $totalEarned,
            'availableEvents' => $availableEvents,
            'allClassGroups' => [
                'Personal',
                'Alumni',
                'TE'.now()->subMonths(6)->addDays(20)->format('y'),
                'TE'.now()->subMonths(6)->addDays(20)->subYear()->format('y'),
                'TE'.now()->subMonths(6)->addDays(20)->subYears(2)->format('y'),
            ],
        ]);
    }
}
