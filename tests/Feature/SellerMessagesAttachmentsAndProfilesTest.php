<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Course;
use App\Models\Message;
use App\Models\Order;
use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\User;
use App\Services\SellerIdService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SellerMessagesAttachmentsAndProfilesTest extends TestCase
{
    use RefreshDatabase;

    protected function makeSeller(string $email = 'savita.seller@example.com'): array
    {
        $user = User::create([
            'name'     => 'Savita Maheswari',
            'email'    => $email,
            'phone'    => '9898989898',
            'password' => Hash::make('Secret123!'),
            'role'     => 'seller',
        ]);

        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => SellerIdService::generateTempCode(),
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'store_name'          => 'Savita Academy',
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        SellerBusinessDetail::create([
            'seller_id'     => $seller->id,
            'business_name' => 'Savita Academy',
            'city'          => 'Ahmedabad',
        ]);

        return [$user, $seller];
    }

    public function test_seller_and_customer_can_send_pdf_and_image_attachments_and_download_brochure(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();

        $customer = User::factory()->create([
            'name'  => 'Vaibhavi Shah',
            'email' => 'vaibhavi.attach@example.com',
            'phone' => '9123456780',
            'role'  => 'customer',
        ]);

        $course = Course::create([
            'seller_id'         => $seller->id,
            'title'             => 'Coding Bootcamp Mastery',
            'slug'              => 'coding-bootcamp-mastery-' . uniqid(),
            'category'          => 'Coding',
            'price'             => 2999,
            'short_description' => 'Hands-on full-stack coding course.',
            'status'            => 'approved',
        ]);

        Order::create([
            'seller_id'      => $seller->id,
            'order_number'   => '#DC' . rand(10000, 99999),
            'customer_name'  => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'customer_city'  => 'Ahmedabad',
            'order_type'     => 'Course',
            'item_title'     => $course->title,
            'amount'         => 2999,
            'subtotal'       => 2999,
            'status'         => 'completed',
            'placed_at'      => now(),
        ]);

        // Conversation with a broken local avatar to ensure fallback renders cleanly without crashing
        $conv = Conversation::create([
            'seller_id'       => $seller->id,
            'customer_name'   => $customer->name,
            'customer_email'  => $customer->email,
            'customer_phone'  => $customer->phone,
            'customer_avatar' => '/uploads/avatars/nonexistent-broken.png',
            'subject_title'   => 'Inquiry for ' . $course->title,
            'subject_type'    => 'Savita Academy',
            'category'        => 'inquiries',
            'status'          => 'Active',
            'last_message_at' => now(),
            'active_since'    => now()->toDateString(),
        ]);

        // 1. Seller attaches a real PDF
        $pdfFile = UploadedFile::fake()->create('course-guide.pdf', 64, 'application/pdf');
        $this->actingAs($sellerUser, 'web')
            ->post(route('seller.messages.send', $conv->id), [
                'message'    => 'Please find attached PDF syllabus.',
                'attachment' => $pdfFile,
            ])->assertRedirect();

        $pdfMsg = Message::where('conversation_id', $conv->id)->where('attachment_type', 'pdf')->first();
        $this->assertNotNull($pdfMsg);
        $this->assertStringStartsWith('/uploads/chat_attachments/', (string) $pdfMsg->attachment_url);

        // 2. Seller attaches a real PNG image without text (attachment-only send)
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $imgFile = UploadedFile::fake()->createWithContent('schedule-chart.png', $tinyPng);
        $this->actingAs($sellerUser, 'web')
            ->post(route('seller.messages.send', $conv->id), [
                'attachment' => $imgFile,
            ])->assertRedirect();

        $imgMsg = Message::where('conversation_id', $conv->id)->where('attachment_type', 'image')->first();
        $this->assertNotNull($imgMsg);
        $this->assertStringStartsWith('/uploads/chat_attachments/', (string) $imgMsg->attachment_url);

        // 3. Seller triggers Quick Action brochure -> creates downloadable PDF route
        $this->actingAs($sellerUser, 'web')
            ->post(route('seller.messages.quick-action', $conv->id), ['action' => 'brochure'])
            ->assertRedirect();

        $brochureResponse = $this->actingAs($sellerUser, 'web')
            ->get(route('messages.brochure.download', $conv->id));
        $brochureResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $brochureResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', $brochureResponse->getContent());

        // Customer is also authorized to download the brochure PDF
        $this->actingAs($customer, 'web')
            ->get(route('messages.brochure.download', $conv->id))
            ->assertStatus(200);

        // 4. Customer attaches a PDF screenshot/doc back
        $custPdf = UploadedFile::fake()->create('student-notes.pdf', 32, 'application/pdf');
        $this->actingAs($customer, 'web')
            ->post(route('customer.messages.send'), [
                'target'          => 'seller',
                'conversation_id' => $conv->id,
                'message'         => 'Attaching my project notes PDF.',
                'attachment'      => $custPdf,
            ])->assertRedirect();

        // Both Seller Messages and Customer Messages render attachment URLs & fallback avatars cleanly
        $this->actingAs($sellerUser, 'web')
            ->get(route('seller.messages.index', ['conversation_id' => $conv->id]))
            ->assertStatus(200)
            ->assertSee($pdfMsg->attachment_url, false)
            ->assertSee($imgMsg->attachment_url, false)
            ->assertSee('conv-avatar-fallback', false)
            ->assertSee('chatAttachmentInput', false);

        $this->actingAs($customer, 'web')
            ->get(route('customer.messages', ['tab' => 'sellers', 'chat_id' => $conv->id]))
            ->assertStatus(200)
            ->assertSee($pdfMsg->attachment_url, false)
            ->assertSee($imgMsg->attachment_url, false)
            ->assertSee('custAttachmentInput', false);
    }

    public function test_clicking_customer_profile_opens_seller_message_tab_directly_and_status_actions_work(): void
    {
        [$sellerUser, $seller] = $this->makeSeller('direct.open@example.com');

        Order::create([
            'seller_id'      => $seller->id,
            'order_number'   => '#DC' . rand(10000, 99999),
            'customer_name'  => 'Rohan Mehta',
            'customer_email' => 'rohan.mehta@example.com',
            'customer_phone' => '9988776655',
            'customer_city'  => 'Surat',
            'order_type'     => 'Course',
            'item_title'     => 'React Pro Course',
            'amount'         => 1999,
            'subtotal'       => 1999,
            'status'         => 'completed',
            'placed_at'      => now(),
        ]);

        // Profiles tab lists buyer profile with direct open-customer link
        $this->actingAs($sellerUser, 'web')
            ->get(route('seller.messages.index', ['tab' => 'profiles']))
            ->assertStatus(200)
            ->assertSee('Rohan Mehta')
            ->assertSee('open-customer', false);

        // Customers index renders profile link directly opening chat
        $this->actingAs($sellerUser, 'web')
            ->get(route('seller.customers.index'))
            ->assertStatus(200)
            ->assertSee('Rohan Mehta')
            ->assertSee('customers/open-chat', false);

        // Clicking profile opens conversation in Seller Messages directly
        $res = $this->actingAs($sellerUser, 'web')
            ->get(route('seller.messages.open-customer', [
                'name'    => 'Rohan Mehta',
                'email'   => 'rohan.mehta@example.com',
                'phone'   => '9988776655',
                'city'    => 'Surat',
                'subject' => 'React Pro Course',
            ]));

        $conv = Conversation::where('seller_id', $seller->id)
            ->where('customer_email', 'rohan.mehta@example.com')
            ->first();
        $this->assertNotNull($conv);

        $res->assertRedirect(route('seller.messages.index', [
            'conversation_id' => $conv->id,
            'tab'             => 'all',
        ]));

        // Status actions work reliably
        $this->actingAs($sellerUser, 'web')
            ->post(route('seller.messages.status', $conv->id), ['action' => 'resolve'])
            ->assertRedirect();
        $this->assertSame('Resolved', $conv->fresh()->status);

        $this->actingAs($sellerUser, 'web')
            ->post(route('seller.messages.status', $conv->id), ['action' => 'archive'])
            ->assertRedirect();
        $this->assertSame('Archived', $conv->fresh()->status);
    }
}
