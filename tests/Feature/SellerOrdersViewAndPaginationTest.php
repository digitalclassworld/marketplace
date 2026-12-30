<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SellerOrdersViewAndPaginationTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedSeller(): array
    {
        $user = User::create([
            'name'     => 'Krisha Seller',
            'email'    => 'krisha.orders@example.com',
            'password' => Hash::make('secret123'),
            'role'     => 'seller',
            'status'   => 'active',
        ]);

        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-SELL-023114',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
            'approved_at'         => now(),
        ]);

        return [$user, $seller];
    }

    public function test_seller_orders_shows_real_pagination_for_single_and_multiple_orders_and_working_view_links(): void
    {
        [$sellerUser, $seller] = $this->createVerifiedSeller();

        $course = Course::create([
            'seller_id' => $seller->id,
            'title'     => 'Complete Digital Marketing Course',
            'slug'      => 'complete-digital-marketing-course',
            'category'  => 'Marketing',
            'level'     => 'All Levels',
            'price'     => 1999,
            'status'    => 'approved',
        ]);

        $order = Order::create([
            'seller_id'      => $seller->id,
            'order_number'   => '#DC89474',
            'customer_name'  => 'vaibhavi shah',
            'customer_email' => 'vaibhavi@gmail.com',
            'customer_phone' => '5874142536',
            'customer_city'  => 'Ahmedabad',
            'order_type'     => 'Course',
            'item_title'     => 'Complete Digital Marketing Course',
            'item_subtext'   => 'Course (Qty: 1)',
            'amount'         => 1999,
            'subtotal'       => 1999,
            'discount'       => 0,
            'status'         => 'confirmed',
            'placed_at'      => now()->subDay(),
        ]);

        $res = $this->actingAs($sellerUser, 'web')
            ->get(route('seller.orders.index', ['tab' => 'courses']));

        $res->assertStatus(200)
            ->assertSee('Showing 1 to 1 of 1 order')
            ->assertDontSee('>25<', false)
            ->assertSee('openOrderDetailModal', false)
            ->assertSee('orderDetailPopupModal', false)
            ->assertSee(route('course.show', $course->slug), false)
            ->assertSee('open-chat', false)
            ->assertSee('seller/customers', false);

        // Now add 11 more orders (total 12) and verify page 1 & page 2 pagination
        for ($i = 2; $i <= 12; $i++) {
            Order::create([
                'seller_id'      => $seller->id,
                'order_number'   => '#DC895' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'customer_name'  => 'Buyer ' . $i,
                'customer_email' => "buyer{$i}@example.com",
                'order_type'     => 'Course',
                'item_title'     => 'Complete Digital Marketing Course',
                'amount'         => 1999,
                'status'         => 'completed',
                'placed_at'      => now()->subMinutes($i),
            ]);
        }

        $page1 = $this->actingAs($sellerUser, 'web')
            ->get(route('seller.orders.index', ['tab' => 'courses', 'per_page' => 10]));
        $page1->assertStatus(200)
            ->assertSee('Showing 1 to 10 of 12 orders')
            ->assertSee('page=2', false)
            ->assertDontSee('>25<', false);

        $page2 = $this->actingAs($sellerUser, 'web')
            ->get(route('seller.orders.index', ['tab' => 'courses', 'per_page' => 10, 'page' => 2]));
        $page2->assertStatus(200)
            ->assertSee('Showing 11 to 12 of 12 orders');

        // JSON show endpoint returns order for owning seller
        $this->actingAs($sellerUser, 'web')
            ->getJson(route('seller.orders.show', $order->id))
            ->assertStatus(200)
            ->assertJsonPath('order_number', '#DC89474');
    }
}
