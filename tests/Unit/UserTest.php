<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_a_user()
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password123'),
        ];

        $user = User::create($userData);

        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals('John Doe', $user->name);
        $this->assertEquals('john@example.com', $user->email);
        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com'
        ]);
    }

    /** @test */
    public function it_requires_a_name()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        User::create([
            'email' => 'john@example.com',
            'password' => bcrypt('password123'),
        ]);
    }

    /** @test */
    public function it_requires_a_unique_email()
    {
        User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password123'),
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        
        User::create([
            'name' => 'Jane Doe',
            'email' => 'john@example.com', // Email déjà utilisé
            'password' => bcrypt('password123'),
        ]);
    }

    /** @test */
    public function it_hashes_password_on_creation()
    {
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password123'),
        ]);

        $this->assertTrue(\Hash::check('password123', $user->password));
    }

    /** @test */
    public function it_can_have_sales()
    {
        $user = $this->createUser();
        $customer = $this->createCustomer();
        
        // Créer une vente pour cet utilisateur
        $sale = \App\Models\Sale::create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'total_amount' => 1000,
            'sale_date' => now(),
        ]);

        $this->assertTrue($user->sales()->exists());
        $this->assertEquals(1, $user->sales()->count());
        $this->assertEquals($sale->id, $user->sales->first()->id);
    }

    /** @test */
    public function it_can_have_notifications()
    {
        $user = $this->createUser();
        
        $notification = \App\Models\Notification::create([
            'user_id' => $user->id,
            'title' => 'Test Notification',
            'message' => 'This is a test message',
            'type' => 'info',
            'is_read' => false,
        ]);

        $this->assertTrue($user->notifications()->exists());
        $this->assertEquals(1, $user->notifications()->count());
        $this->assertEquals('Test Notification', $user->notifications->first()->title);
    }

    /** @test */
    public function it_can_calculate_total_sales()
    {
        $user = $this->createUser();
        $customer = $this->createCustomer();
        
        // Créer plusieurs ventes
        \App\Models\Sale::create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'total_amount' => 1000,
            'sale_date' => now(),
        ]);
        
        \App\Models\Sale::create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'total_amount' => 1500,
            'sale_date' => now(),
        ]);

        $totalSales = $user->sales()->sum('total_amount');
        $this->assertEquals(2500, $totalSales);
    }

    /** @test */
    public function it_has_correct_fillable_attributes()
    {
        $user = new User();
        $fillable = $user->getFillable();
        
        $expectedFillable = ['name', 'email', 'password'];
        
        foreach ($expectedFillable as $attribute) {
            $this->assertContains($attribute, $fillable);
        }
    }

    /** @test */
    public function it_hides_password_in_array()
    {
        $user = $this->createUser();
        $userArray = $user->toArray();
        
        $this->assertArrayNotHasKey('password', $userArray);
        $this->assertArrayNotHasKey('remember_token', $userArray);
    }
}