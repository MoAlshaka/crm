<?php

use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\InvoicePdfController;
use App\Http\Controllers\QuotePdfController;
use App\Livewire;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

Route::get('/', fn () => redirect()->route(
    auth()->check() ? 'dashboard' : 'login',
    ['locale' => app()->getLocale()]
));

Route::group([
    'prefix' => '{locale}',
    'where' => ['locale' => 'ar|en'],
    'middleware' => ['localize'],
], function () {

    Route::get('/', fn () => redirect()->route('dashboard'));

    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->name('login.attempt');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

    /*
    |--------------------------------------------------------------------------
    | Platform admin area (separate guard)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('login', [AdminLoginController::class, 'show'])->name('login');
        Route::post('login', [AdminLoginController::class, 'login'])->name('login.attempt');
        Route::post('logout', [AdminLoginController::class, 'logout'])->name('logout');

        Route::middleware('admin.auth')->group(function () {
            Route::get('/', Livewire\Admin\Dashboard::class)->name('dashboard');
            Route::get('companies', Livewire\Admin\Companies::class)->name('companies');
            Route::get('plans', Livewire\Admin\Plans::class)->name('plans');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Tenant application
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth', 'tenant', 'tenant.active'])->group(function () {

        Route::get('dashboard', Livewire\Dashboard::class)->name('dashboard')->middleware('permission:dashboard.view');
        Route::get('my-day', Livewire\Activities\MyDay::class)->name('my-day')->middleware('permission:activities.view');

        // Leads
        Route::middleware('permission:leads.view')->group(function () {
            Route::get('leads', Livewire\Leads\Index::class)->name('leads.index');
            Route::get('leads/create', Livewire\Leads\Form::class)->name('leads.create')->middleware('permission:leads.create');
            Route::get('leads/{lead}', Livewire\Leads\Show::class)->name('leads.show');
            Route::get('leads/{lead}/edit', Livewire\Leads\Form::class)->name('leads.edit')->middleware('permission:leads.edit');
        });

        // Contacts
        Route::middleware('permission:contacts.view')->group(function () {
            Route::get('contacts', Livewire\Contacts\Index::class)->name('contacts.index');
            Route::get('contacts/create', Livewire\Contacts\Form::class)->name('contacts.create')->middleware('permission:contacts.create');
            Route::get('contacts/{contact}', Livewire\Contacts\Show::class)->name('contacts.show');
            Route::get('contacts/{contact}/edit', Livewire\Contacts\Form::class)->name('contacts.edit')->middleware('permission:contacts.edit');
        });

        // Companies
        Route::middleware('permission:companies.view')->group(function () {
            Route::get('companies', Livewire\Companies\Index::class)->name('companies.index');
            Route::get('companies/create', Livewire\Companies\Form::class)->name('companies.create')->middleware('permission:companies.create');
            Route::get('companies/{company}', Livewire\Companies\Show::class)->name('companies.show');
            Route::get('companies/{company}/edit', Livewire\Companies\Form::class)->name('companies.edit')->middleware('permission:companies.edit');
        });

        // Deals
        Route::middleware('permission:deals.view')->group(function () {
            Route::get('deals', Livewire\Deals\Board::class)->name('deals.board');
            Route::get('deals/create', Livewire\Deals\Form::class)->name('deals.create')->middleware('permission:deals.create');
            Route::get('deals/{deal}/edit', Livewire\Deals\Form::class)->name('deals.edit')->middleware('permission:deals.edit');
        });

        // Activities
        Route::middleware('permission:activities.view')->group(function () {
            Route::get('activities', Livewire\Activities\Index::class)->name('activities.index');
        });

        // Quotes
        Route::middleware('permission:quotes.view')->group(function () {
            Route::get('quotes', Livewire\Quotes\Index::class)->name('quotes.index');
            Route::get('quotes/create', Livewire\Quotes\Form::class)->name('quotes.create')->middleware('permission:quotes.create');
            Route::get('quotes/{quote}/edit', Livewire\Quotes\Form::class)->name('quotes.edit')->middleware('permission:quotes.edit');
            Route::get('quotes/{quote}/pdf', [QuotePdfController::class, 'show'])->name('quotes.pdf');
        });

        // Invoices
        Route::middleware('permission:invoices.view')->group(function () {
            Route::get('invoices', Livewire\Invoices\Index::class)->name('invoices.index');
            Route::get('invoices/create', Livewire\Invoices\Form::class)->name('invoices.create')->middleware('permission:invoices.create');
            Route::get('invoices/{invoice}', Livewire\Invoices\Show::class)->name('invoices.show');
            Route::get('invoices/{invoice}/edit', Livewire\Invoices\Form::class)->name('invoices.edit')->middleware('permission:invoices.edit');
            Route::get('invoices/{invoice}/pdf', [InvoicePdfController::class, 'show'])->name('invoices.pdf');
        });

        // Products
        Route::get('products', Livewire\Products\Index::class)->name('products.index')->middleware('permission:products.view');

        // WhatsApp inbox
        Route::get('inbox', Livewire\Inbox\Index::class)->name('inbox.index')->middleware('permission:inbox.view');

        // Orders
        Route::middleware('permission:orders.view')->group(function () {
            Route::get('orders', Livewire\Orders\Index::class)->name('orders.index');
            Route::get('orders/create', Livewire\Orders\Form::class)->name('orders.create')->middleware('permission:orders.create');
            Route::get('orders/{order}', Livewire\Orders\Show::class)->name('orders.show');
            Route::get('orders/{order}/edit', Livewire\Orders\Form::class)->name('orders.edit')->middleware('permission:orders.edit');
        });

        // Settings
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('company', Livewire\Settings\Company::class)->name('company')->middleware('permission:settings.view');
            Route::get('users', Livewire\Settings\Users::class)->name('users')->middleware('permission:users.manage');
            Route::get('roles', Livewire\Settings\Roles::class)->name('roles')->middleware('permission:roles.manage');
            Route::get('teams', Livewire\Settings\Teams::class)->name('teams')->middleware('permission:teams.manage');
            Route::get('custom-fields', Livewire\Settings\CustomFields::class)->name('custom-fields')->middleware('permission:custom_fields.manage');
            Route::get('pipelines', Livewire\Settings\Pipelines::class)->name('pipelines')->middleware('permission:pipelines.manage');
            Route::get('import-export', Livewire\Settings\ImportExport::class)->name('import-export')->middleware('permission:import.execute');
            Route::get('export/{entity}', \App\Http\Controllers\ExportController::class)->name('export')->middleware('permission:export.execute');
            Route::get('audit', Livewire\Settings\Audit::class)->name('audit')->middleware('permission:audit.view');
            Route::get('whatsapp', Livewire\Settings\WhatsApp::class)->name('whatsapp')->middleware('permission:whatsapp.manage');
        });
    });
});


