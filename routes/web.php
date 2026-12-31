<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LanguageController as AdminLanguageController;
use App\Http\Controllers\Admin\CurrencyController as AdminCurrencyController;
use App\Http\Controllers\Admin\PricingRuleController as AdminPricingRuleController;
use App\Http\Controllers\Admin\QuoteDraftController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\SeoPageController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\QuoteRequestController as AdminQuoteRequestController;
use App\Http\Controllers\Admin\QuoteRequestDocumentController as AdminQuoteRequestDocumentController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\OrderDeliveryController as AdminOrderDeliveryController;
use App\Http\Controllers\Admin\PhysicalDeliveryController;
use App\Http\Controllers\Admin\PaymentReconciliationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\CalculatorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerQuoteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderDeliveryDocumentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\MpesaCallbackController;
use App\Http\Controllers\PayHeroCallbackController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\QuoteRequestDocumentController;
use App\Models\Language;
use App\Models\Service;
use App\Models\SeoPage;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

Route::get('/sitemap.xml', function () {
    $seoPages = SeoPage::query()->where('is_indexable', true)->get();
    $urls = collect();

    $homepage = $seoPages->firstWhere('page_key', 'home');
    $homeRecordExists = SeoPage::query()->where('page_key', 'home')->exists();

    if ($homepage || ! $homeRecordExists) {
        $urls->push([
            'loc' => $homepage?->canonical_url ?: route('home'),
            'lastmod' => $homepage?->updated_at?->toAtomString(),
        ]);
    }

    foreach ($seoPages as $page) {
        if (! str_starts_with($page->page_key, 'service:')) {
            continue;
        }

        $slug = substr($page->page_key, strlen('service:'));
        $service = Service::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (! $service) {
            continue;
        }

        $urls->push([
            'loc' => $page->canonical_url ?: route('services.show', ['service' => $service->slug]),
            'lastmod' => $page->updated_at?->toAtomString(),
        ]);
    }

    return response()
        ->view('sitemap', ['urls' => $urls])
        ->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

Route::get('/', function () {
    $seo = SeoPage::query()->where('page_key', 'home')->first();

    $services = Service::query()
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->get(['id', 'name', 'slug', 'description']);

    $languages = Language::query()
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->get(['id', 'name', 'native_name', 'region']);

    $testimonials = Testimonial::query()
        ->where('is_published', true)
        ->orderByDesc('is_featured')
        ->orderBy('sort_order')
        ->get(['id', 'customer_name', 'company', 'service', 'quote', 'rating', 'avatar_path', 'is_featured'])
        ->map(static fn (Testimonial $testimonial): array => [
            'id' => $testimonial->id,
            'customer_name' => $testimonial->customer_name,
            'company' => $testimonial->company,
            'service' => $testimonial->service,
            'quote' => $testimonial->quote,
            'rating' => $testimonial->rating,
            'avatar_url' => $testimonial->avatar_path
                ? Storage::disk('public')->url($testimonial->avatar_path)
                : null,
            'is_featured' => $testimonial->is_featured,
        ])
        ->values();

    return Inertia::render('welcome', [
        'services' => $services,
        'languages' => $languages,
        'testimonials' => $testimonials,
        'seo' => $seo,
        'canonicalUrl' => rtrim(config('app.url'), '/') . '/',
    ]);
})->name('home');

Route::get('/services/{service:slug}', function (Service $service) {
    abort_unless($service->is_active, 404);

    $seo = SeoPage::query()
        ->where('page_key', 'service:' . $service->slug)
        ->first();

    return Inertia::render('services/show', [
        'service' => $service->only(['id', 'name', 'slug', 'description', 'details', 'highlights']),
        'seo' => $seo,
        'canonicalUrl' => route('services.show', ['service' => $service->slug]),
        'siteUrl' => rtrim(config('app.url'), '/') . '/',
    ]);
})->name('services.show');

Route::get('/calculator/options', [CalculatorController::class, 'options'])->name('calculator.options');
Route::get('/calculator/calculate', [CalculatorController::class, 'calculate'])->name('calculator.calculate');

Route::middleware('auth')->group(function () {
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/quote-requests/create', [QuoteRequestController::class, 'create'])->name('quote-requests.create');
    Route::get('/quotes/{quote}', [CustomerQuoteController::class, 'show'])->name('quotes.show');
    Route::post('/quotes/{quote}/accept', [CustomerQuoteController::class, 'accept'])->name('quotes.accept');
    Route::post('/quotes/{quote}/reject', [CustomerQuoteController::class, 'reject'])->name('quotes.reject');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/documents/{document}/preview', [OrderDeliveryDocumentController::class, 'preview'])->name('orders.documents.preview');
    Route::get('/orders/{order}/documents/{document}/download', [OrderDeliveryDocumentController::class, 'download'])->name('orders.documents.download');
    Route::post('/orders/{order}/payments', [PaymentController::class, 'store'])->name('orders.payments.store');
    Route::post('/orders/{order}/refund-requests', [OrderController::class, 'requestRefund'])->name('orders.refund-requests.store');
    Route::post('/quote-requests', [QuoteRequestController::class, 'store'])->name('quote-requests.store');
    Route::get('/quote-requests/{quoteRequest}', [QuoteRequestController::class, 'show'])->name('quote-requests.show');
    Route::post('/quote-requests/{quoteRequest}/documents', [QuoteRequestDocumentController::class, 'store'])->name('quote-requests.documents.store');
});

Route::middleware('auth')->get('/dashboard', DashboardController::class)->name('dashboard');

Route::middleware(['auth', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/seo', [SeoPageController::class, 'index'])->name('seo.index');
    Route::put('/seo/{seoPage}', [SeoPageController::class, 'update'])->name('seo.update');
    Route::get('/quote-requests', [AdminQuoteRequestController::class, 'index'])->name('quote-requests.index');
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/payments/reconciliation', [PaymentReconciliationController::class, 'index'])->name('payments.reconciliation');
    Route::get('/payments/reconciliation/export', [PaymentReconciliationController::class, 'export'])->name('payments.reconciliation.export');
    Route::post('/payments/{payment}/reconciliation/resolve', [PaymentReconciliationController::class, 'resolve'])->name('payments.reconciliation.resolve');
    Route::post('/payments/{payment}/reconciliation/reopen', [PaymentReconciliationController::class, 'reopen'])->name('payments.reconciliation.reopen');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reconciliation', [RefundController::class, 'index'])->name('reconciliation.index');
    Route::post('/refunds', [RefundController::class, 'request'])->name('refunds.request');
    Route::post('/refunds/{refund}/{action}', [RefundController::class, 'transition'])->whereIn('action', ['approve', 'process', 'complete', 'fail'])->name('refunds.transition');
    Route::post('/orders/{order}/start-processing', [AdminOrderController::class, 'startProcessing'])->name('orders.start-processing');
    Route::post('/orders/{order}/complete', [AdminOrderController::class, 'complete'])->name('orders.complete');
    Route::post('/orders/{order}/delivery-documents', [AdminOrderDeliveryController::class, 'store'])->name('orders.delivery-documents.store');
    Route::post('/orders/{order}/dispatch', [PhysicalDeliveryController::class, 'dispatch'])->name('orders.dispatch');
    Route::post('/orders/{order}/mark-delivered', [PhysicalDeliveryController::class, 'delivered'])->name('orders.mark-delivered');
    Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/services', [AdminServiceController::class, 'index'])->name('services.index');
    Route::post('/services', [AdminServiceController::class, 'store'])->name('services.store');
    Route::put('/services/{service}', [AdminServiceController::class, 'update'])->name('services.update');
    Route::get('/testimonials', [AdminTestimonialController::class, 'index'])->name('testimonials.index');
    Route::get('/languages', [AdminLanguageController::class, 'index'])->name('languages.index');
    Route::post('/languages', [AdminLanguageController::class, 'store'])->name('languages.store');
    Route::put('/languages/{language}', [AdminLanguageController::class, 'update'])->name('languages.update');
    Route::get('/currencies', [AdminCurrencyController::class, 'index'])->name('currencies.index');
    Route::post('/currencies', [AdminCurrencyController::class, 'store'])->name('currencies.store');
    Route::put('/currencies/{currency}', [AdminCurrencyController::class, 'update'])->name('currencies.update');
    Route::get('/pricing-rules', [AdminPricingRuleController::class, 'index'])->name('pricing-rules.index');
    Route::post('/pricing-rules', [AdminPricingRuleController::class, 'store'])->name('pricing-rules.store');
    Route::put('/pricing-rules/{pricingRule}', [AdminPricingRuleController::class, 'update'])->name('pricing-rules.update');
    Route::delete('/pricing-rules/{pricingRule}', [AdminPricingRuleController::class, 'destroy'])->name('pricing-rules.destroy');
    Route::post('/testimonials', [AdminTestimonialController::class, 'store'])->name('testimonials.store');
    Route::put('/testimonials/{testimonial}', [AdminTestimonialController::class, 'update'])->name('testimonials.update');
    Route::delete('/testimonials/{testimonial}', [AdminTestimonialController::class, 'destroy'])->name('testimonials.destroy');
    Route::get('/quote-requests/{quoteRequest}', [AdminQuoteRequestController::class, 'show'])->name('quote-requests.show');
    Route::post('/quote-requests/{quoteRequest}/review', [AdminQuoteRequestController::class, 'markUnderReview'])->name('quote-requests.review');
    Route::post('/quote-requests/{quoteRequest}/quotes', [QuoteDraftController::class, 'store'])->name('quote-requests.quotes.store');
    Route::post('/quotes/{quote}/send', [QuoteDraftController::class, 'send'])->name('quotes.send');
    Route::get('/quote-request-documents/{document}/preview', [AdminQuoteRequestDocumentController::class, 'preview'])->name('quote-request-documents.preview');
    Route::get('/quote-request-documents/{document}/download', [AdminQuoteRequestDocumentController::class, 'download'])->name('quote-request-documents.download');
});

Route::post('/mpesa/callback', [MpesaCallbackController::class, 'handle'])->name('mpesa.callback');
Route::post('/payhero/callback', [PayHeroCallbackController::class, 'handle'])->name('payhero.callback');

require __DIR__ . '/settings.php';
