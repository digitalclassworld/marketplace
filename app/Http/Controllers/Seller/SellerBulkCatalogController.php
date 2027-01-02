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
        $previewData = session("bulk_import_preview_{$activeType}");
        $uploadedItems = session("bulk_import_uploaded_{$activeType}");

        return view('seller.bulk-import', compact('seller', 'activeType', 'previewData', 'uploadedItems'));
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
                    'description', 'img_url', 'video_url',
                ]);
                fputcsv($out, [
                    'Python Automation Bootcamp', 'Programming', 'Beginner', 'English',
                    '4999', '2999', 'lifetime', '0', '1',
                    'Hands-on Python scripting & automation projects.',
                    'Learn Python from scratch with real automation scripts and assignments.',
                    'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800&auto=format&fit=crop&q=80', '',
                ]);
            } elseif ($type === 'services') {
                fputcsv($out, [
                    'title', 'category', 'package_name', 'delivery_days', 'price',
                    'tags', 'short_description', 'description', 'buyer_requirements', 'img_url',
                ]);
                fputcsv($out, [
                    'SEO Website Audit & Setup', 'Digital Marketing', 'Standard Package',
                    '5', '3499', 'seo, audit, google-ranking',
                    'Complete technical SEO audit and keyword strategy.',
                    'Detailed site speed, meta tag, schema, and backlink roadmap.',
                    'Website URL and target keywords',
                    'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800&auto=format&fit=crop&q=80',
                ]);
            } else {
                fputcsv($out, [
                    'title', 'category', 'product_type', 'price', 'mrp',
                    'stock_quantity', 'sku', 'weight_grams', 'shipping_details', 'description', 'img_url',
                ]);
                fputcsv($out, [
                    'Complete UPSC Polity Notes PDF Bundle', 'Study Material', 'Digital',
                    '299', '599', '999', 'SKU-UPSC-001', '0', 'Instant digital download',
                    'Exam-ready notes with mind maps and chapter summaries.',
                    'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=800&auto=format&fit=crop&q=80',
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
        $action = (string) $request->input('action', 'preview');

        if ($action === 'discard') {
            session()->forget("bulk_import_preview_{$type}");
            return redirect()
                ->route('seller.bulk-import.index', ['type' => $type])
                ->with('info', 'CSV preview discarded. You can upload a new file.');
        }

        if ($action !== 'confirm') {
            $request->validate([
                'csv_file' => ['required', 'file', 'max:5120'],
            ], [
                'csv_file.required' => 'Please upload a .csv file. Only CSV files are accepted.',
            ]);

            $file = $request->file('csv_file');
            $extension = strtolower((string) $file->getClientOriginalExtension());
            if ($extension !== 'csv') {
                return back()
                    ->withErrors(['csv_file' => 'Only .csv files are accepted. Uploaded .' . ($extension ?: 'unknown') . ' file is not allowed.'])
                    ->with('error', 'Only .csv files are accepted. Please upload a valid .csv file.');
            }

            $csvRaw = (string) file_get_contents($file->getRealPath());
            $csvRaw = (string) preg_replace('/^\xEF\xBB\xBF/', '', $csvRaw);
            $rows = $this->parseCsvRows($csvRaw);

            if (count($rows) < 2) {
                return back()
                    ->withErrors(['csv_file' => 'Your CSV file must contain a header row and at least one data row.'])
                    ->with('error', 'Your CSV file must contain column headers and at least one data row. Download the sample CSV to check the format.');
            }

            $headers = array_map(
                fn ($h) => strtolower(trim((string) preg_replace('/[^a-zA-Z0-9_]+/', '_', trim((string) $h)), '_')),
                $rows[0]
            );

            $hasTitleHeader = count(array_intersect($headers, ['title', 'course_title', 'course_name', 'name'])) > 0;
            if (!$hasTitleHeader) {
                return back()
                    ->withErrors(['csv_file' => 'CSV header must include a "title" column.'])
                    ->with('error', 'Invalid CSV columns: header row must include a "title" column.');
            }

            $records = [];
            foreach (array_slice($rows, 1) as $row) {
                $assoc = [];
                foreach ($headers as $idx => $key) {
                    if ($key !== '') {
                        $assoc[$key] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
                    }
                }
                $rowTitle = trim((string) ($assoc['title'] ?? ($assoc['course_title'] ?? ($assoc['course_name'] ?? ($assoc['name'] ?? '')))));
                if ($rowTitle !== '') {
                    $assoc['title'] = $rowTitle;
                    $records[] = $assoc;
                }
            }

            if (empty($records)) {
                return back()
                    ->withErrors(['csv_file' => 'No valid data rows found with a non-empty title in the uploaded CSV file.'])
                    ->with('error', 'No valid rows with a title were found in the uploaded CSV file.');
            }

            session()->put("bulk_import_preview_{$type}", [
                'file_name' => $file->getClientOriginalName(),
                'records'   => $records,
            ]);
            session()->forget("bulk_import_uploaded_{$type}");

            return redirect()
                ->route('seller.bulk-import.index', ['type' => $type])
                ->with('success', 'CSV parsed (' . count($records) . ' items). Please review them below and click Confirm & Submit.');
        }

        // Confirm & import from session preview
        $preview = session("bulk_import_preview_{$type}");
        $allRecords = $preview['records'] ?? [];
        if (empty($allRecords)) {
            return redirect()
                ->route('seller.bulk-import.index', ['type' => $type])
                ->with('error', 'Preview session expired or empty. Please upload your CSV file again.');
        }

        $selectedIndices = $request->input('selected_indices');
        if (is_array($selectedIndices)) {
            $selectedMap = array_flip(array_map('intval', $selectedIndices));
            $records = [];
            foreach ($allRecords as $idx => $rec) {
                if (isset($selectedMap[$idx])) {
                    $records[] = $rec;
                }
            }
        } else {
            $records = $allRecords;
        }

        if (empty($records)) {
            return redirect()
                ->route('seller.bulk-import.index', ['type' => $type])
                ->with('error', 'Please select at least one row to submit.');
        }

        $createdCount = 0;
        $uploadedSummary = [];

        DB::beginTransaction();
        try {
            foreach ($records as $row) {
                $title = Str::limit(trim((string) ($row['title'] ?? '')), 250, '');
                if ($title === '') {
                    continue;
                }

                $imgUrl = $this->resolveImageUrl($row);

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
                    $coverImgUrl = trim((string) ($row['cover_img_url'] ?? ($row['cover_image'] ?? ''))) ?: $imgUrl;

                    $baseSlug = Str::slug($title) ?: 'course';
                    $slug = $baseSlug;
                    $suffix = 1;
                    while (Course::where('slug', $slug)->exists()) {
                        $slug = $baseSlug . '-' . $suffix++;
                    }

                    $created = Course::create([
                        'seller_id'            => $seller->id,
                        'title'                => $title,
                        'slug'                 => $slug,
                        'category'             => Str::limit(trim((string) ($row['category'] ?? '')) ?: 'General', 100, ''),
                        'level'                => Str::limit(trim((string) ($row['level'] ?? '')) ?: 'Beginner', 50, ''),
                        'language'             => Str::limit(trim((string) ($row['language'] ?? '')) ?: 'English, Hindi', 50, ''),
                        'short_description'    => $shortDesc !== '' ? $shortDesc : null,
                        'description'          => $fullDesc !== '' ? $fullDesc : ($shortDesc !== '' ? $shortDesc : null),
                        'thumbnail'            => $imgUrl,
                        'cover_image'          => $coverImgUrl,
                        'video_url'            => trim((string) ($row['video_url'] ?? '')) ?: null,
                        'is_free'              => $isFree,
                        'price'                => $isFree ? 0.00 : $price,
                        'discount_price'       => $discountPrice,
                        'access_type'          => Str::limit(trim((string) ($row['access_type'] ?? '')) ?: 'lifetime', 50, ''),
                        'certificate_included' => $certIncluded,
                        'qa_enabled'           => true,
                        'status'               => 'pending',
                    ]);
                    $uploadedSummary[] = [
                        'id'         => $created->id,
                        'title'      => $created->title,
                        'category'   => $created->category,
                        'meta'       => $created->level,
                        'price'      => $created->is_free ? 'Free' : '₹' . number_format((float) ($created->discount_price ?? $created->price), 2),
                        'thumbnail'  => $created->thumbnail,
                        'status'     => 'Pending Approval',
                        'created_at' => now()->format('d M Y, h:i A'),
                    ];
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

                    $created = Service::create([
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
                        'thumbnail'          => $imgUrl,
                        'cover_image'        => $imgUrl,
                        'status'             => 'pending',
                    ]);
                    $uploadedSummary[] = [
                        'id'         => $created->id,
                        'title'      => $created->title,
                        'category'   => $created->category,
                        'meta'       => $created->package_name,
                        'price'      => '₹' . number_format((float) $created->price, 2),
                        'thumbnail'  => $created->thumbnail,
                        'status'     => 'Pending Approval',
                        'created_at' => now()->format('d M Y, h:i A'),
                    ];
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

                    $created = Product::create([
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
                        'thumbnail'        => $imgUrl,
                        'cover_image'      => $imgUrl,
                        'status'           => 'pending',
                    ]);
                    $uploadedSummary[] = [
                        'id'         => $created->id,
                        'title'      => $created->title,
                        'category'   => $created->category,
                        'meta'       => $created->product_type,
                        'price'      => '₹' . number_format((float) $created->price, 2),
                        'thumbnail'  => $created->thumbnail,
                        'status'     => 'Pending Approval',
                        'created_at' => now()->format('d M Y, h:i A'),
                    ];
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

        session()->forget("bulk_import_preview_{$type}");
        session()->put("bulk_import_uploaded_{$type}", $uploadedSummary);

        return redirect()
            ->route('seller.bulk-import.index', ['type' => $type])
            ->with('success', "Bulk uploaded {$createdCount} {$label} successfully! Submitted for Super Admin approval.");
    }

    private function resolveImageUrl(array $row): ?string
    {
        foreach (['img_url', 'course_img_url', 'image_url', 'service_img_url', 'product_img_url', 'thumbnail', 'image'] as $key) {
            $val = trim((string) ($row[$key] ?? ''));
            if ($val !== '') {
                return Str::limit($val, 500, '');
            }
        }
        return null;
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
