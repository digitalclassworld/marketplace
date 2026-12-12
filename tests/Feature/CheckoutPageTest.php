<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_create_account_when_visiting_checkout(): void
    {
        $response = $this->get('/checkout');

        $response->assertRedirect(route('customer.register', ['redirect_to' => route('checkout')]));
    }

    public function test_guest_cannot_checkout_or_auto_create_account(): void
    {
        $payload = [
            'name'           => 'Guest Buyer',
            'email'          => 'guestbuyer@example.com',
            'phone'          => '9876543210',
            'city'           => 'Ahmedabad',
            'address'        => 'Navrangpura',
            'payment_method' => 'UPI / QR Code / Net Banking',
            'items'          => [
                [
                    'id'       => 101,
                    'type'     => 'Course',
                    'title'    => '3D Epoxy Design And Flooring',
                    'price'    => 2025.00,
                    'quantity' => 1,
                ]
            ],
        ];

        $response = $this->postJson('/cart/checkout', $payload);

        $response->assertStatus(401);
        $response->assertJsonPath('success', false);
        $response->assertJsonPath('auth_required', true);

        $this->assertDatabaseMissing('users', ['email' => 'guestbuyer@example.com']);
        $this->assertDatabaseMissing('orders', ['customer_email' => 'guestbuyer@example.com']);
    }

    public function test_guest_is_redirected_to_register_for_course_enroll_and_service_book(): void
    {
        $enrollResponse = $this->post('/course/test-course/enroll');
        $enrollResponse->assertRedirect();
        $this->assertStringContainsString('/customer/register', (string) $enrollResponse->headers->get('Location'));

        $bookResponse = $this->post('/service/test-service/book');
        $bookResponse->assertRedirect();
        $this->assertStringContainsString('/customer/register', (string) $bookResponse->headers->get('Location'));

        $apiCheckout = $this->postJson('/api/cart/checkout', [
            'name'  => 'API Guest',
            'email' => 'apiguest@example.com',
            'phone' => '9876543210',
        ]);
        $apiCheckout->assertStatus(401);
        $apiCheckout->assertJsonPath('auth_required', true);
    }

    public function test_seller_account_is_blocked_from_placing_customer_order(): void
    {
        $seller = User::factory()->create([
            'role'  => 'seller',
            'email' => 'selleronly@example.com',
        ]);

        $response = $this->actingAs($seller)->postJson('/cart/checkout', [
            'name'  => $seller->name,
            'email' => $seller->email,
            'phone' => '9876543210',
            'items' => [
                ['id' => 101, 'type' => 'Course', 'title' => 'Test Course', 'price' => 500, 'quantity' => 1]
            ],
        ]);

        $response->assertStatus(403);
        $response->assertJsonPath('auth_required', true);
        $response->assertJsonPath('is_logged_in', true);
    }

    public function test_checkout_page_loads_successfully_for_authenticated_customer(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $response = $this->actingAs($customer)->get('/checkout');

        $response->assertStatus(200);
        $response->assertSee('Instant Marketplace Checkout');
        $response->assertSee('Customer Information');
        $response->assertSee('Payment Method');
        $response->assertSee('Razorpay Secure Checkout');
        $response->assertSee('Direct Bank Transfer');
        $response->assertSee('Order Review');
        $response->assertSee('Have a Coupon Code?');
        $response->assertSee('WELCOME10');
        $response->assertSee('DIGITAL20');
        $response->assertSee('DIWALI50');
        $response->assertSee('Confirm &amp; Place Order', false);
    }

    public function test_guest_adds_item_registers_account_and_completes_checkout(): void
    {
        $addRes = $this->postJson('/cart/add', [
            'id'    => '505',
            'type'  => 'Course',
            'name'  => 'Full Stack Web Dev',
            'price' => 1500,
        ]);
        $addRes->assertStatus(200);

        $registerRes = $this->post('/customer/register', [
            'name'                  => 'New Buyer',
            'email'                 => 'newbuyer@example.com',
            'phone'                 => '9876501234',
            'profession'            => 'Student',
            'city'                  => 'Ahmedabad',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
            'redirect_to'           => route('checkout'),
        ]);

        $registerRes->assertRedirect(route('checkout'));
        $this->assertAuthenticated();

        $checkoutPage = $this->get('/checkout');
        $checkoutPage->assertStatus(200);
        $checkoutPage->assertSee('Full Stack Web Dev');

        $orderRes = $this->postJson('/cart/checkout', [
            'name'           => 'New Buyer',
            'email'          => 'newbuyer@example.com',
            'phone'          => '9876501234',
            'city'           => 'Ahmedabad',
            'payment_method' => 'UPI / QR Code / Net Banking',
        ]);

        $orderRes->assertStatus(200);
        $orderRes->assertJsonPath('success', true);
        $this->assertDatabaseHas('orders', [
            'customer_email' => 'newbuyer@example.com',
            'item_title'     => 'Full Stack Web Dev',
            'amount'         => 1500.00,
        ]);
    }

    public function test_authenticated_customer_checkout_page_prefills_details(): void
    {
        $customer = User::factory()->create([
            'role'  => 'customer',
            'name'  => 'Vaibhavi Shah',
            'email' => 'vaibhavi@gmail.com',
            'phone' => '5874142536',
            'city'  => 'Ahmedabad',
        ]);

        $response = $this->actingAs($customer)->get('/checkout');

        $response->assertStatus(200);
        $response->assertSee('Vaibhavi Shah');
        $response->assertSee('vaibhavi@gmail.com');
        $response->assertSee('5874142536');
    }

    public function test_authenticated_customer_can_place_order_from_checkout_page_with_coupon(): void
    {
        $customer = User::factory()->create([
            'role'  => 'customer',
            'name'  => 'Vaibhavi Shah',
            'email' => 'vaibhavi@gmail.com',
            'phone' => '5874142536',
            'city'  => 'Ahmedabad',
        ]);

        $payload = [
            'name'           => 'Vaibhavi Shah',
            'email'          => 'vaibhavi@gmail.com',
            'phone'          => '5874142536',
            'city'           => 'Ahmedabad',
            'address'        => 'Street / Area',
            'payment_method' => 'UPI / QR Code / Net Banking',
            'coupon_code'    => 'WELCOME10',
            'discount'       => 225.00,
            'items'          => [
                [
                    'id'              => 101,
                    'type'            => 'Course',
                    'title'           => '3D Epoxy Design And Flooring',
                    'price'           => 2025.00,
                    'original_price'  => 2250.00,
                    'coupon_code'     => 'WELCOME10',
                    'discount_amount' => 225.00,
                    'quantity'        => 1,
                ]
            ],
        ];

        $response = $this->actingAs($customer)->postJson('/cart/checkout', $payload);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('total_amount', '2,025.00');

        $this->assertDatabaseHas('orders', [
            'customer_name'  => 'Vaibhavi Shah',
            'customer_email' => 'vaibhavi@gmail.com',
            'amount'         => 2025.00,
            'discount'       => 225.00,
        ]);
    }

    public function test_guest_can_add_item_to_cart_and_normalize_params(): void
    {
        // JSON API add to cart with name/image aliases
        $response = $this->postJson('/cart/add', [
            'id'    => '999',
            'type'  => 'Course',
            'name'  => 'Python Full Masterclass',
            'price' => 1999,
            'image' => 'https://example.com/course.jpg',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('count', 1);

        // Standard form submission redirect
        $formResponse = $this->post('/cart/add', [
            'id'    => '1000',
            'type'  => 'Product',
            'name'  => 'Data Science Handbook',
            'price' => 499,
            'image' => 'https://example.com/book.jpg',
        ]);

        $formResponse->assertRedirect(route('checkout'));
    }

    public function test_course_with_mrp_charges_selling_price_not_mrp(): void
    {
        $customer = User::factory()->create([
            'role'  => 'customer',
            'name'  => 'Student Learner',
            'email' => 'student@example.com',
            'phone' => '9876543210',
            'city'  => 'Ahmedabad',
        ]);

        // Course: Selling price = 10,000, MRP = 12,000
        $payload = [
            'name'           => 'Student Learner',
            'email'          => 'student@example.com',
            'phone'          => '9876543210',
            'city'           => 'Ahmedabad',
            'address'        => 'Navrangpura',
            'payment_method' => 'Razorpay / UPI',
            'items'          => [
                [
                    'id'             => 2014,
                    'type'           => 'Course',
                    'title'          => 'Java Program Training Course',
                    'price'          => 10000.00, // Selling price
                    'original_price' => 12000.00, // MRP
                    'quantity'       => 1,
                ]
            ],
        ];

        $response = $this->actingAs($customer)->postJson('/cart/checkout', $payload);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('total_amount', '10,000.00');

        $this->assertDatabaseHas('orders', [
            'customer_email' => 'student@example.com',
            'amount'         => 10000.00,
            'subtotal'       => 10000.00,
        ]);
    }

    public function test_checkout_can_apply_new_coupon_and_replace_old(): void
    {
        $customer = User::factory()->create([
            'role'  => 'customer',
            'name'  => 'Test Learner',
            'email' => 'learner@example.com',
            'phone' => '9876543210',
            'city'  => 'Ahmedabad',
        ]);

        // 1. Create a dynamic coupon in DB
        \App\Models\DiscountCoupon::create([
            'seller_id'        => 1,
            'coupon_code'      => 'SPECIAL25',
            'discount_type'    => 'percentage',
            'discount_value'   => 25.00,
            'min_order_amount' => 500.00,
            'applicable_to'    => 'all',
            'usage_limit'      => 500,
            'used_count'       => 0,
            'valid_from'       => now()->subDay(),
            'valid_until'      => now()->addDays(30),
            'status'           => 'Active',
        ]);

        // 2. Validate coupon endpoint
        $validateRes = $this->postJson('/coupons/validate', [
            'code'  => 'SPECIAL25',
            'total' => 2000.00,
        ]);
        $validateRes->assertStatus(200);
        $validateRes->assertJsonPath('success', true);
        $validateRes->assertJsonPath('discount_amount', 500);

        // 3. Checkout with this new coupon
        $payload = [
            'name'           => 'Test Learner',
            'email'          => 'learner@example.com',
            'phone'          => '9876543210',
            'city'           => 'Ahmedabad',
            'coupon_code'    => 'SPECIAL25',
            'discount'       => 500.00,
            'items'          => [
                [
                    'id'          => 2014,
                    'type'        => 'Course',
                    'title'       => 'Java Program Training Course',
                    'price'       => 2000.00,
                    'coupon_code' => 'SPECIAL25',
                    'quantity'    => 1,
                ]
            ],
        ];

        $checkoutRes = $this->actingAs($customer)->postJson('/cart/checkout', $payload);
        $checkoutRes->assertStatus(200);
        $checkoutRes->assertJsonPath('success', true);
        $checkoutRes->assertJsonPath('total_amount', '1,500.00');

        $this->assertDatabaseHas('orders', [
            'customer_email' => 'learner@example.com',
            'amount'         => 1500.00,
            'discount'       => 500.00,
        ]);
    }
}

