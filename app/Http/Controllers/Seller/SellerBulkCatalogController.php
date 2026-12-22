<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use App\Services\SellerLegacyDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SellerBulkCatalogController extends Controller
{
    private const ALLOWED_TYPES = ['courses', 'services', 'products'];

    private function getSeller(): ?Seller
    {
        return SellerLegacyDataService::resolveSellerForUser(Auth::user());
    }

    private function normalizeType(string $type): string
    {
        $clean = strtolower(trim($type));
        return in_array($clean, self::ALLOWED_TYPES, true) ? $clean : 'courses';
    }

    public function index(Request $request): View
    {
        $seller = $this->getSeller();
        $activeType = $this->normalizeType((string) $request->query('type', 'courses'));

        return view('seller.bulk-import', compact('seller', 'activeType'));
    }

    public function downloadTemplate(string $type): StreamedResponse
    {
        $type = $this->normalizeType($type);
        $filename = "digital-class-bulk-{$type}-template.csv";

        return response()->streamDownload(function () use ($type) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            if ($type === 'courses') {
                fputcsv($out, [
                    'title', 'category', 'level', 'language', 'price', 'discount_price',
                    'access_type', 'is_free', 'certificate_included', 'short_description',
                    'description', 'thumbnail', 'video_url',
                ]);
                fputcsv($out, [
                    'Python Automation Bootcamp', 'Programming', 'Beginner', 'English',
                    '4999', '2999', 'lifetime', '0', '1',
                    'Hands-on Python scripting & automation projects.',
                    'Learn Python from scratch with real automation scripts and assignments.',
                    '', '',
                ]);
            } elseif ($type === 'services') {
                fputcsv($out, [
                    'title', 'category', 'package_name', 'delivery_days', 'price',
                    'tags', 'short_description', 'description', 'buyer_requirements', 'thumbnail',
                ]);
                fputcsv($out, [
                    'SEO Website Audit & Setup', 'Digital Marketing', 'Standard Package',
                    '5', '3499', 'seo, audit, google-ranking',
                    'Complete technical SEO audit and keyword strategy.',
                    'Detailed site speed, meta tag, schema, and backlink roadmap.',
                    'Website URL and target keywords', '',
                ]);
            } else {
                fputcsv($out, [
                    'title', 'category', 'product_type', 'price', 'mrp',
                    'stock_quantity', 'sku', 'weight_grams', 'shipping_details', 'description', 'thumbnail',
                ]);
                fputcsv($out, [
                    'Complete UPSC Polity Notes PDF Bundle', 'Study Material', 'Digital',
                    '299', '599', '999', 'SKU-UPSC-001', '0', 'Instant digital download',
                    'Exam-ready notes with mind maps and chapter summaries.', '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $type = $this->normalizeType($type);

        $request->validate([
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:5120'],
            'csv_text' => ['nullable', 'string'],
            'items'    => ['nullable', 'array'],
        ]);

        $records = [];

        // 1. Interactive multi-row form items
        $formItems = $request->input('items', []);
        if (is_array($formItems)) {
            foreach ($formItems as $item) {
                if (is_array($item) && trim((string) ($item['title'] ?? '')) !== '') {
                    $records[] = array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $item);
                }
            }
        }

        // 2. Uploaded CSV file or pasted CSV rows
        $csvRaw = '';
        if ($request->hasFile('csv_file')) {
            $csvRaw = (string) file_get_contents($request->file('csv_file')->getRealPath());
        } elseif (trim((string) $request->input('csv_text', '')) !== '') {
            $csvRaw = (string) $request->input('csv_text');
        }

        if ($csvRaw !== '') {
            $csvRaw = preg_replace('/^\xEF\xBB\xBF/', '', $csvRaw);
            $rows = $this->parseCsvRows($csvRaw);
            if (count($rows) >= 2) {
                $headers = array_map(
                    fn ($h) => strtolower(trim((string) preg_replace('/[^a-zA-Z0-9_]+/', '_', trim((string) $h)), '_')),
                    $rows[0]
                );
                foreach (array_slice($rows, 1) as $row) {
                    $assoc = [];
                    foreach ($headers as $idx => $key) {
                        if ($key !== '') {
                            $assoc[$key] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
                        }
                    }
                    if (!empty($assoc['title']) || !empty($assoc['name'])) {
                        $assoc['title'] = $assoc['title'] ?? $assoc['name'];
                        $records[] = $assoc;
                    }
                }
            }
        }

        if (empty($records)) {
            return back()
                ->withInput()
                ->with('error', 'Please fill at least one item row or upload/paste valid CSV rows with a title column.');
        }

        $createdCount = 0;

        DB::beginTransaction();
        try {
            foreach ($records as $row) {
                $title = Str::limit(trim((string) ($row['title'] ?? '')), 250, '');
                if ($title === '') {
                    continue;
                }

                if ($type === 'courses') {
                    $priceRaw = preg_replace('/[^0-9.]/', '', (string) ($row['price'] ?? '0'));
                    $discRaw = preg_replace('/[^0-9.]/', '', (string) ($row['discount_price'] ?? ''));
                    $price = $priceRaw !== '' ? (float) $priceRaw : 0.0;
                    $discountPrice = $discRaw !== '' ? (float) $discRaw : null;
                    $isFreeFlag = strtolower((string) ($row['is_free'] ?? ''));
                    $isFree = in_array($isFreeFlag, ['1', 'true', 'yes', 'y'], true)
                        || ($price <= 0 && ($discountPrice === null || $discountPrice <= 0));
                    $certFlag = strtolower((string) ($row['certificate_included'] ?? '1'));
                    $certIncluded = !in_array($certFlag, ['0', 'false', 'no', 'n'], true);
                    $shortDesc = trim((string) ($row['short_description'] ?? ''));
                    $fullDesc = trim((string) ($row['description'] ?? ''));

                    $baseSlug = Str::slug($title) ?: 'course';
                    $slug = $baseSlug;
                    $suffix = 1;
                    while (Course::where('slug', $slug)->exists()) {
                        $slug = $baseSlug . '-' . $suffix++;
                    }

                    Course::create([
                        'seller_id'            => $seller->id,
                        'title'                => $title,
                        'slug'                 => $slug,
                        'category'             => Str::limit(trim((string) ($row['category'] ?? '')) ?: 'General', 100, ''),
                        'level'                => Str::limit(trim((string) ($row['level'] ?? '')) ?: 'Beginner', 50, ''),
                        'language'             => Str::limit(trim((string) ($row['language'] ?? '')) ?: 'English, Hindi', 50, ''),
                        'short_description'    => $shortDesc !== '' ? $shortDesc : null,
                        'description'          => $fullDesc !== '' ? $fullDesc : ($shortDesc !== '' ? $shortDesc : null),
                        'thumbnail'            => trim((string) ($row['thumbnail'] ?? '')) ?: null,
                        'video_url'            => trim((string) ($row['video_url'] ?? '')) ?: null,
                        'is_free'              => $isFree,
                        'price'                => $isFree ? 0.00 : $price,
                        'discount_price'       => $discountPrice,
                        'access_type'          => Str::limit(trim((string) ($row['access_type'] ?? '')) ?: 'lifetime', 50, ''),
                        'certificate_included' => $certIncluded,
                        'qa_enabled'           => true,
                        'status'               => 'pending',
                    ]);
                    $createdCount++;
                } elseif ($type === 'services') {
                    $priceRaw = preg_replace('/[^0-9.]/', '', (string) ($row['price'] ?? '0'));
                    $price = $priceRaw !== '' ? (float) $priceRaw : 0.0;
                    $deliveryDays = max(1, (int) preg_replace('/[^0-9]/', '', (string) ($row['delivery_days'] ?? '3')));
                    $rawTags = trim((string) ($row['tags'] ?? ''));
                    $tagsArr = $rawTags !== ''
                        ? array_values(array_filter(array_map('trim', explode(',', $rawTags))))
                        : null;
                    $shortDesc = trim((string) ($row['short_description'] ?? ''));
                    $fullDesc = trim((string) ($row['description'] ?? ''));

                    Service::create([
                        'seller_id'          => $seller->id,
                        'title'              => $title,
                        'slug'               => Service::generateUniqueSlug($title),
                        'category'           => Str::limit(trim((string) ($row['category'] ?? '')) ?: 'Consulting', 100, ''),
                        'package_name'       => Str::limit(trim((string) ($row['package_name'] ?? '')) ?: 'Standard Package', 100, ''),
                        'delivery_days'      => $deliveryDays,
                        'price'              => $price,
                        'tags'               => $tagsArr,
                        'short_description'  => $shortDesc !== '' ? $shortDesc : null,
                        'description'        => $fullDesc !== '' ? $fullDesc : ($shortDesc !== '' ? $shortDesc : null),
                        'buyer_requirements' => trim((string) ($row['buyer_requirements'] ?? '')) ?: null,
                        'thumbnail'          => trim((string) ($row['thumbnail'] ?? '')) ?: null,
                        'status'             => 'pending',
                    ]);
                    $createdCount++;
                } else {
                    $priceRaw = preg_replace('/[^0-9.]/', '', (string) ($row['price'] ?? '0'));
                    $mrpRaw = preg_replace('/[^0-9.]/', '', (string) ($row['mrp'] ?? ''));
                    $price = $priceRaw !== '' ? (float) $priceRaw : 0.0;
                    $mrp = $mrpRaw !== '' ? (float) $mrpRaw : $price;
                    $productType = ucfirst(strtolower((string) ($row['product_type'] ?? 'Digital')));
                    if (!in_array($productType, ['Digital', 'Physical'], true)) {
                        $productType = 'Digital';
                    }
                    $stockVal = trim((string) ($row['stock_quantity'] ?? ''));
                    $stock = max(0, (int) ($stockVal !== '' ? $stockVal : 10));
                    $weightRaw = preg_replace('/[^0-9]/', '', (string) ($row['weight_grams'] ?? ''));
                    $sku = trim((string) ($row['sku'] ?? ''));
                    if ($sku === '') {
                        $sku = 'SKU-' . strtoupper(Str::random(6));
                    }

                    Product::create([
                        'seller_id'        => $seller->id,
                        'title'            => $title,
                        'slug'             => Product::generateUniqueSlug($title),
                        'category'         => Str::limit(trim((string) ($row['category'] ?? '')) ?: 'Study Material', 100, ''),
                        'product_type'     => $productType,
                        'description'      => trim((string) ($row['description'] ?? '')) ?: null,
                        'sku'              => Str::limit($sku, 50, ''),
                        'mrp'              => $mrp,
                        'price'            => $price,
                        'stock_quantity'   => $stock,
                        'weight_grams'     => $weightRaw !== '' ? (int) $weightRaw : null,
                        'shipping_details' => trim((string) ($row['shipping_details'] ?? '')) ?: null,
                        'thumbnail'        => trim((string) ($row['thumbnail'] ?? '')) ?: null,
                        'status'           => 'pending',
                    ]);
                    $createdCount++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Bulk import failed: ' . $e->getMessage());
        }

        $label = match ($type) {
            'services' => $createdCount === 1 ? 'service' : 'services',
            'products' => $createdCount === 1 ? 'product' : 'products',
            default    => $createdCount === 1 ? 'course' : 'courses',
        };

        $redirectRoute = match ($type) {
            'services' => 'seller.services.index',
            'products' => 'seller.products.index',
            default    => 'seller.courses.index',
        };

        return redirect()
            ->route($redirectRoute)
            ->with('success', "Bulk uploaded {$createdCount} {$label} successfully! Submitted for Super Admin approval.");
    }

    private function parseCsvRows(string $content): array
    {
        $rows = [];
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        while (($data = fgetcsv($handle)) !== false) {
            if ($data === [null] || (count($data) === 1 && trim((string) $data[0]) === '')) {
                continue;
            }
            $rows[] = $data;
        }
        fclose($handle);
        return $rows;
    }
}
