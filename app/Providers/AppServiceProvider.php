<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        // 1. Ensure all essential storage directories exist with write permissions
        // (Critical on Coolify when a persistent volume is newly mounted over /app/storage)
        $storageDirs = [
            storage_path('framework'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('framework/cache'),
            storage_path('framework/cache/data'),
            storage_path('logs'),
            storage_path('app'),
            storage_path('app/public'),
        ];
        foreach ($storageDirs as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            @chmod($dir, 0777);
        }

        // 2. Ensure SQLite database file exists in storage if SQLite connection is used
        try {
            $storageDb = storage_path('database.sqlite');
            $defaultDb = database_path('database.sqlite');
            if (!file_exists($storageDb) || filesize($storageDb) === 0) {
                if (file_exists($defaultDb) && filesize($defaultDb) > 0) {
                    @copy($defaultDb, $storageDb);
                } else {
                    @touch($storageDb);
                }
            }
        } catch (\Throwable $e) {
            // Ignore during setup
        }

        // 3. Force HTTPS scheme on production or when behind reverse proxies (Coolify Traefik / SSL)
        if (
            app()->environment('production') ||
            str_starts_with((string) config('app.url'), 'https://') ||
            request()->header('X-Forwarded-Proto') === 'https' ||
            request()->isSecure()
        ) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // 4. Share Super Admin URL safely across all views on view composition
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            $superAdminUrl = config('app.super_admin_url') ?: url('/super/admin/login');
            $view->with('superAdminUrl', $superAdminUrl);
        });

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                if (!\Illuminate\Support\Facades\Cache::has('superadmin_verified_boot')) {
                    \App\Models\User::updateOrCreate(
                        ['email' => 'superadmin@gmail.com'],
                        [
                            'name'               => 'Super Admin',
                            'phone'              => '9876543210',
                            'password'           => \Illuminate\Support\Facades\Hash::make('Admin@123'),
                            'encrypted_password' => \App\Models\User::encryptPasswordForAdmin('Admin@123'),
                            'role'               => 'superadmin',
                            'email_verified_at'  => now(),
                        ]
                    );
                    \Illuminate\Support\Facades\Cache::put('superadmin_verified_boot', true, 300);
                }

                // Restore Meshwa Patel's account if it was wiped before persistent storage was mounted
                if (\App\Models\User::where('email', 'meshva@gmail.com')->doesntExist() && \Illuminate\Support\Facades\Schema::hasTable('sellers')) {
                    $mUser = \App\Models\User::create([
                        'name'               => 'Meshwa Patel',
                        'email'              => 'meshva@gmail.com',
                        'phone'              => '9876543210',
                        'password'           => \Illuminate\Support\Facades\Hash::make('Seller@123'),
                        'encrypted_password' => \App\Models\User::encryptPasswordForAdmin('Seller@123'),
                        'role'               => 'seller',
                        'email_verified_at'  => now(),
                    ]);

                    $mSeller = \App\Models\Seller::create([
                        'user_id'             => $mUser->id,
                        'seller_code'         => 'DC-SELL-000001',
                        'account_type'        => \App\Models\Seller::ACCOUNT_TYPE_INDIVIDUAL,
                        'seller_status'       => \App\Models\Seller::STATUS_ACTIVE,
                        'verification_status' => \App\Models\Seller::VERIFICATION_VERIFIED,
                        'registration_date'   => now()->subHours(2),
                        'approved_at'         => now(),
                        'approved_by'         => 1,
                    ]);

                    if (\Illuminate\Support\Facades\Schema::hasTable('seller_business_details')) {
                        \App\Models\SellerBusinessDetail::create([
                            'seller_id'      => $mSeller->id,
                            'business_name'  => "Meshwa Patel's Store",
                            'business_email' => 'meshva@gmail.com',
                            'business_phone' => '9876543210',
                            'city'           => 'Ahmedabad',
                            'state'          => 'Gujarat',
                        ]);
                    }
                }

                // Purge seeded dummy business listings so only real user-uploaded businesses appear
                if (\Illuminate\Support\Facades\Schema::hasTable('business_listings')) {
                    \App\Models\BusinessListing::whereIn('business_name', [
                        'VCEC - Vinayak Computer Education Center',
                        'VCEC Computer Education',
                        'Shree Coaching Classes',
                        'TechZone Coaching Institute',
                        'Kids Planet Play School',
                        'Little Angels Play School',
                        'FitZone Gym & Fitness',
                        'Digital World Laptop Repair',
                        'Tasty Bites Restaurant',
                        'Style Salon & Beauty Care',
                        'AutoCare Service Center',
                    ])->delete();
                }

                // Purge seeded demo blog posts & static category counts when dummy data is disabled
                if (!config('marketplace.show_dummy_data') && \Illuminate\Support\Facades\Schema::hasTable('posts')) {
                    $seededBlogSlugs = [
                        'top-10-ai-tools-for-students-2026',
                        'start-computer-institute-2026',
                        'digital-marketing-career-guide',
                        'online-vs-offline-classes',
                        'top-5-skills-job-2026',
                        'institute-erp-benefits',
                        'free-ai-tools-teachers',
                        'diwali-special-online-courses',
                        'choose-right-course-10th-12th',
                        'future-of-ai-in-education',
                    ];
                    $seededIds = \App\Models\Post::whereIn('slug', $seededBlogSlugs)->pluck('id');
                    if ($seededIds->isNotEmpty()) {
                        if (\Illuminate\Support\Facades\Schema::hasTable('post_comments')) {
                            \App\Models\PostComment::whereIn('post_id', $seededIds)->delete();
                        }
                        \App\Models\Post::whereIn('id', $seededIds)->delete();
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('categories')) {
                        \App\Models\Category::where('count', '>', 0)->update(['count' => 0]);
                    }
                }

                // Purge static demo conversations seeded by ChatMessagesSeeder
                if (\Illuminate\Support\Facades\Schema::hasTable('conversations')) {
                    \Illuminate\Support\Facades\Cache::rememberForever('purged_demo_chat_conversations_v2', function () {
                        $demoEmails = [
                            'rimsha.khan@gmail.com',
                            'amit.patel@gmail.com',
                            'neha.desai@gmail.com',
                            'pooja.patel@gmail.com',
                            'vikas.mehta@eduhub.in',
                            'sneha.shah@gmail.com',
                            'rahul.joshi@gmail.com',
                            'priya.singh@gmail.com',
                            'karan.mehta@studio.com',
                            'sunita.sharma@gmail.com',
                            'rohit.verma@techsolutions.in',
                            'raj.malhotra@gmail.com',
                        ];
                        $convIds = \App\Models\Conversation::whereIn('customer_email', $demoEmails)->pluck('id');
                        if ($convIds->isNotEmpty()) {
                            if (\Illuminate\Support\Facades\Schema::hasTable('messages')) {
                                \App\Models\Message::whereIn('conversation_id', $convIds)->delete();
                            }
                            \App\Models\Conversation::whereIn('id', $convIds)->delete();
                        }
                        return true;
                    });
                }

                // Populate Krisha Patel's showcase Services & Products idempotently once if her seller account exists
                if (!app()->runningUnitTests()
                    && \Illuminate\Support\Facades\Schema::hasTable('sellers')
                    && \Illuminate\Support\Facades\Schema::hasTable('services')
                    && \Illuminate\Support\Facades\Schema::hasTable('products')) {
                    \Illuminate\Support\Facades\Cache::rememberForever('krisha_patel_catalog_seeded_v1', function () {
                        $krishaSeller = \Database\Seeders\KrishaPatelCatalogSeeder::resolveKrishaSeller(false);
                        if ($krishaSeller) {
                            \Database\Seeders\KrishaPatelCatalogSeeder::seedForSeller($krishaSeller);
                            return true;
                        }
                        return null;
                    });
                }
            }
        } catch (\Throwable $e) {
            // Ignore during early migrations or db failures
        }
    }
}
