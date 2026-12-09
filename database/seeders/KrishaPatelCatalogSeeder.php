<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KrishaPatelCatalogSeeder extends Seeder
{
    /**
     * Resolve Krisha Patel's Seller profile (krisha123@gmail.com / DC-SELL-023114).
     */
    public static function resolveKrishaSeller(bool $createIfMissing = true): ?Seller
    {
        $seller = Seller::query()
            ->where('seller_code', 'DC-SELL-023114')
            ->orWhereHas('user', fn ($q) => $q->whereRaw("LOWER(TRIM(email)) = 'krisha123@gmail.com'"))
            ->orWhereHas('businessDetail', fn ($q) => $q->whereRaw("LOWER(TRIM(business_name)) = 'krisha patel'"))
            ->first();

        if ($seller || !$createIfMissing) {
            return $seller;
        }

        $user = User::firstOrCreate(
            ['email' => 'krisha123@gmail.com'],
            [
                'name'               => 'Krisha',
                'phone'              => '9876543210',
                'role'               => 'seller',
                'city'               => 'Ahmedabad',
                'state'              => 'Gujarat',
                'password'           => Hash::make('krisha@123'),
                'encrypted_password' => User::encryptPasswordForAdmin('krisha@123'),
                'email_verified_at'  => now(),
            ]
        );

        $seller = Seller::firstOrCreate(
            ['user_id' => $user->id],
            [
                'seller_code'         => 'DC-SELL-023114',
                'account_type'        => Seller::ACCOUNT_TYPE_INDIVIDUAL,
                'seller_status'       => Seller::STATUS_ACTIVE,
                'verification_status' => Seller::VERIFICATION_VERIFIED,
                'registration_date'   => now(),
                'approved_at'         => now(),
            ]
        );

        SellerBusinessDetail::firstOrCreate(
            ['seller_id' => $seller->id],
            [
                'business_name'  => 'Krisha Patel',
                'business_email' => 'krisha123@gmail.com',
                'business_phone' => '9876543210',
                'city'           => 'Ahmedabad',
                'state'          => 'Gujarat',
                'country'        => 'India',
                'pincode'        => '382350',
            ]
        );

        return $seller;
    }

    /**
     * Populate Krisha Patel's Services and Products when her account exists.
     */
    public static function seedForSeller(Seller $seller): void
    {
        $services = [
            [
                'title'              => 'Custom Business Website & Landing Page',
                'category'           => 'Website Development',
                'short_description'  => 'Fast, responsive, SEO-ready website design built for coaching institutes and growing businesses.',
                'description'        => 'Complete responsive multi-page website or high-converting landing page tailored to your academy or brand, including mobile optimization, contact inquiry forms, and speed tuning.',
                'tags'               => ['Website Design', 'Laravel', 'Responsive UI', 'SEO'],
                'delivery_days'      => 5,
                'package_name'       => 'Standard Launch',
                'price'              => 4999.00,
                'package_features'   => ['Up to 5 Custom Pages', 'Mobile & Tablet Responsive', 'Inquiry Form Integration', 'On-Page SEO Setup'],
                'buyer_requirements' => 'Share your business name, logo, brand colors, and reference website links.',
                'thumbnail'          => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'              => 'Social Media & Instagram Growth Kit',
                'category'           => 'Digital Marketing',
                'short_description'  => 'High-converting ad creatives, content calendar, and Meta campaign setup for student leads.',
                'description'        => 'Monthly social media creative pack and targeted Meta lead generation setup designed specifically for educators, coaching centers, and D2C brands.',
                'tags'               => ['Digital Marketing', 'Meta Ads', 'Lead Generation'],
                'delivery_days'      => 4,
                'package_name'       => 'Growth Starter',
                'price'              => 2499.00,
                'package_features'   => ['12 Branded Post Creatives', 'Ad Campaign Funnel Setup', 'Audience Targeting Sheet', 'Lead Form Copy'],
                'buyer_requirements' => 'Share your target city, course/offer details, and brand logo.',
                'thumbnail'          => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'              => 'Mobile App UI/UX Prototype in Figma',
                'category'           => 'Logo & Branding',
                'short_description'  => 'Modern Figma wireframes and clickable UI prototype for iOS, Android, and e-learning apps.',
                'description'        => 'Clean, intuitive Figma design system covering onboarding, dashboard, catalog, and checkout screens ready for developer handoff.',
                'tags'               => ['UI/UX', 'Figma', 'App Design'],
                'delivery_days'      => 6,
                'package_name'       => 'Pro UI Screens',
                'price'              => 3999.00,
                'package_features'   => ['Up to 15 Mobile Screens', 'Interactive Clickable Prototype', 'Figma Auto-Layout File', 'Design Style Guide'],
                'buyer_requirements' => 'Share app screens list, target audience, and brand palette.',
                'thumbnail'          => 'https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'              => 'Course Promo Video Editing & Reels',
                'category'           => 'Digital Marketing',
                'short_description'  => 'Engaging vertical reels and YouTube course trailers with captions, motion titles, and music.',
                'description'        => 'Professional video editing package turning raw classroom recordings or talking-head clips into high-retention course teasers and Instagram Reels.',
                'tags'               => ['Video Editing', 'Reels', 'Motion Graphics'],
                'delivery_days'      => 3,
                'package_name'       => '5 Reels Bundle',
                'price'              => 1799.00,
                'package_features'   => ['5 Edited Vertical Reels', 'Dynamic Subtitles & Captions', 'Color Grading & Sound Mix', 'Custom Cover Frames'],
                'buyer_requirements' => 'Upload raw video clips and provide your course key highlights.',
                'thumbnail'          => 'https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'              => 'SEO Blog & Course Content Writing',
                'category'           => 'Digital Marketing',
                'short_description'  => 'Search-optimized articles, syllabus descriptions, and persuasive landing copy.',
                'description'        => 'Well-researched SEO blog posts and landing page copy tailored to rank coaching institutes, ed-tech courses, and local services on Google.',
                'tags'               => ['SEO Writing', 'Copywriting', 'Content Strategy'],
                'delivery_days'      => 3,
                'package_name'       => '4 Articles Pack',
                'price'              => 1499.00,
                'package_features'   => ['4 Long-Form Articles (1000+ words)', 'Keyword & Meta Tag Research', 'Plagiarism-Free Drafts', '2 Free Revisions'],
                'buyer_requirements' => 'Share target keywords, business profile URL, and tone preference.',
                'thumbnail'          => 'https://images.unsplash.com/photo-1455390582262-044cdead277a?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'              => 'Complete Brand Identity & Visiting Card',
                'category'           => 'Logo & Branding',
                'short_description'  => 'Cohesive logo suite, letterhead, brochure cover, and print-ready visiting card design.',
                'description'        => 'Give your institute or business a memorable visual identity with clean vector logos, social banners, letterhead, and print-ready business cards.',
                'tags'               => ['Branding', 'Logo', 'Print Design'],
                'delivery_days'      => 3,
                'package_name'       => 'Brand Kit Pro',
                'price'              => 1999.00,
                'package_features'   => ['3 Logo Concepts + Vector Files', 'Visiting Card Front & Back', 'WhatsApp & YouTube Banner', 'Brand Typography Sheet'],
                'buyer_requirements' => 'Share business name, tagline, contact details, and style references.',
                'thumbnail'          => 'https://images.unsplash.com/photo-1626785774573-4b799315345d?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'              => 'Google Business Profile & Local SEO Setup',
                'category'           => 'Website Development',
                'short_description'  => 'Optimize Google Maps ranking, institute categories, service catalog, and review growth.',
                'description'        => 'Boost local walk-ins and direct phone calls by optimizing your Google Business Profile, local citation consistency, and high-intent search keywords.',
                'tags'               => ['Local SEO', 'Google Maps', 'Lead Growth'],
                'delivery_days'      => 4,
                'package_name'       => 'Local Top Rank',
                'price'              => 2199.00,
                'package_features'   => ['Complete Profile Audit & Cleanup', 'Local Keyword Optimization', 'Service & Course Catalog Setup', 'Review QR Poster Kit'],
                'buyer_requirements' => 'Share your business address, city, phone number, and primary categories.',
                'thumbnail'          => 'https://images.unsplash.com/photo-1551434678-e076c223a692?w=600&auto=format&fit=crop&q=80',
            ],
        ];

        foreach ($services as $svc) {
            Service::firstOrCreate(
                [
                    'seller_id' => $seller->id,
                    'title'     => $svc['title'],
                ],
                [
                    'slug'               => Service::generateUniqueSlug($svc['title']),
                    'category'           => $svc['category'],
                    'short_description'  => $svc['short_description'],
                    'description'        => $svc['description'],
                    'tags'               => $svc['tags'],
                    'delivery_days'      => $svc['delivery_days'],
                    'package_name'       => $svc['package_name'],
                    'price'              => $svc['price'],
                    'package_features'   => $svc['package_features'],
                    'buyer_requirements' => $svc['buyer_requirements'],
                    'thumbnail'          => $svc['thumbnail'],
                    'is_featured'        => true,
                    'status'             => 'approved',
                    'approved_at'        => now(),
                ]
            );
        }

        $products = [
            [
                'title'            => 'Full-Stack Web Development Interview Notes PDF',
                'category'         => 'Study Guides & Notes',
                'product_type'     => 'Digital',
                'sku'              => 'KP-DIGI-101',
                'mrp'              => 1299.00,
                'price'            => 599.00,
                'stock_quantity'   => 999,
                'weight_grams'     => null,
                'shipping_details' => 'Instant digital download via order library',
                'description'      => '240+ page illustrated revision guide covering HTML5, CSS3, JavaScript ES6+, React, Laravel, SQL queries, and 150 top technical interview Q&As.',
                'thumbnail'        => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'            => 'Figma UI Design System & Academy Wireframes Kit',
                'category'         => 'Design Templates & Assets',
                'product_type'     => 'Digital',
                'sku'              => 'KP-FIG-102',
                'mrp'              => 1999.00,
                'price'            => 899.00,
                'stock_quantity'   => 500,
                'weight_grams'     => null,
                'shipping_details' => 'Instant Figma file link + commercial license',
                'description'      => '120+ reusable auto-layout components, course marketplace cards, checkout flows, and mobile UI templates built cleanly for designers and agencies.',
                'thumbnail'        => 'https://images.unsplash.com/photo-1586717791821-3f44a563fa4c?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'            => 'Competitive Exam Quantitative & Reasoning Workbook',
                'category'         => 'Question Banks & Tests',
                'product_type'     => 'Physical',
                'sku'              => 'KP-BOOK-103',
                'mrp'              => 799.00,
                'price'            => 449.00,
                'stock_quantity'   => 120,
                'weight_grams'     => 480,
                'shipping_details' => 'Dispatched within 24 hours across India',
                'description'      => 'Spiral-bound practice workbook with 1,500+ solved aptitude, data interpretation, and logical reasoning problems plus shortcut formula sheets.',
                'thumbnail'        => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'            => 'Digital Marketing Agency SOP & Canva Pack',
                'category'         => 'Software & Scripts',
                'product_type'     => 'Digital',
                'sku'              => 'KP-MKT-104',
                'mrp'              => 1499.00,
                'price'            => 699.00,
                'stock_quantity'   => 999,
                'weight_grams'     => null,
                'shipping_details' => 'Instant download ZIP + editable Canva links',
                'description'      => 'Includes 80 editable Canva social templates, client proposal decks, Meta ad copy frameworks, and monthly ROI reporting spreadsheets.',
                'thumbnail'        => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'            => 'Python & Data Science Cheat Sheets Bundle',
                'category'         => 'Study Guides & Notes',
                'product_type'     => 'Digital',
                'sku'              => 'KP-PY-105',
                'mrp'              => 999.00,
                'price'            => 399.00,
                'stock_quantity'   => 999,
                'weight_grams'     => null,
                'shipping_details' => 'Instant printable high-res PDF bundle',
                'description'      => 'Quick visual reference cards covering NumPy, Pandas, Matplotlib, Scikit-Learn pipelines, and SQL window functions for fast exam & project prep.',
                'thumbnail'        => 'https://images.unsplash.com/photo-1526379095098-d400fd0bf935?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'            => 'Ergonomic Aluminum Laptop Stand & Desk Riser',
                'category'         => 'Study Electronics & Gear',
                'product_type'     => 'Physical',
                'sku'              => 'KP-GEAR-106',
                'mrp'              => 1899.00,
                'price'            => 1099.00,
                'stock_quantity'   => 45,
                'weight_grams'     => 650,
                'shipping_details' => 'Free tracked courier delivery in 3-5 days',
                'description'      => 'Foldable 6-level adjustable aluminum laptop riser with anti-slip silicone pads—ideal for coding, online lectures, and long study sessions.',
                'thumbnail'        => 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'title'            => 'GST, Tally Prime & Accounting Practical Handbook',
                'category'         => 'Study Guides & Notes',
                'product_type'     => 'Physical',
                'sku'              => 'KP-ACC-107',
                'mrp'              => 850.00,
                'price'            => 499.00,
                'stock_quantity'   => 80,
                'weight_grams'     => 410,
                'shipping_details' => 'Standard doorstep shipping with tracking',
                'description'      => 'Step-by-step GST return filing, e-invoicing, voucher entry, TDS compliance, and Tally Prime shortcut guide for commerce learners.',
                'thumbnail'        => 'https://images.unsplash.com/photo-1554224155-6726b3ff858f?w=600&auto=format&fit=crop&q=80',
            ],
        ];

        foreach ($products as $prd) {
            Product::firstOrCreate(
                [
                    'seller_id' => $seller->id,
                    'title'     => $prd['title'],
                ],
                [
                    'slug'             => Product::generateUniqueSlug($prd['title']),
                    'category'         => $prd['category'],
                    'product_type'     => $prd['product_type'],
                    'description'      => $prd['description'],
                    'sku'              => $prd['sku'],
                    'mrp'              => $prd['mrp'],
                    'price'            => $prd['price'],
                    'stock_quantity'   => $prd['stock_quantity'],
                    'weight_grams'     => $prd['weight_grams'],
                    'shipping_details' => $prd['shipping_details'],
                    'thumbnail'        => $prd['thumbnail'],
                    'is_featured'      => true,
                    'status'           => 'approved',
                    'approved_at'      => now(),
                ]
            );
        }
    }

    public function run(): void
    {
        $seller = static::resolveKrishaSeller(true);
        if ($seller) {
            static::seedForSeller($seller);
        }
    }
}
