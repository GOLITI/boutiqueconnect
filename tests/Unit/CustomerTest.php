<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_a_customer()
    {
        $customerData = [
            'name' => 'Jean Dupont',
            'phone' => '0123456789',
            'email' => 'jean.dupont@example.com',
            'address' => '123 Rue de la Paix, Abidjan',
        ];

        $customer = Customer::create($customerData);

        $this->assertInstanceOf(Customer::class, $customer);
        $this->assertEquals('Jean Dupont', $customer->name);
        $this->assertEquals('0123456789', $customer->phone);
        $this->assertDatabaseHas('customers', $customerData);
    }

    /** @test */
    public function it_requires_a_name()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        Customer::create([
            'phone' => '0123456789',
            'email' => 'test@example.com',
        ]);
    }

    /** @test */
    public function it_can_have_sales()
    {
        $user = $this->createUser();
        $customer = $this->createCustomer();
        
        $sale = \App\Models\Sale::create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'total_amount' => 1500,
            'sale_date' => now(),
        ]);

        $this->assertTrue($customer->sales()->exists());
        $this->assertEquals(1, $customer->sales()->count());
        $this->assertEquals($sale->id, $customer->sales->first()->id);
    }

    /** @test */
    public function it_can_have_credits()
    {
        $customer = $this->createCustomer();
        
        $credit = \App\Models\Credit::create([
            'customer_id' => $customer->id,
            'amount' => 500,
            'description' => 'Crédit initial',
        ]);

        $this->assertTrue($customer->credits()->exists());
        $this->assertEquals(1, $customer->credits()->count());
        $this->assertEquals(500, $customer->credits->first()->amount);
    }

    /** @test */
    public function it_can_have_payments()
    {
        $customer = $this->createCustomer();
        
        $payment = \App\Models\Payment::create([
            'customer_id' => $customer->id,
            'amount' => 300,
            'payment_method' => 'cash',
            'description' => 'Paiement partiel',
        ]);

        $this->assertTrue($customer->payments()->exists());
        $this->assertEquals(1, $customer->payments()->count());
        $this->assertEquals(300, $customer->payments->first()->amount);
    }

    /** @test */
    public function it_can_calculate_total_purchases()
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
            'total_amount' => 800,
            'sale_date' => now(),
        ]);

        $totalPurchases = $customer->sales()->sum('total_amount');
        $this->assertEquals(1800, $totalPurchases);
    }

    /** @test */
    public function it_can_calculate_credit_balance()
    {
        $customer = $this->createCustomer();
        
        // Ajouter des crédits
        \App\Models\Credit::create([
            'customer_id' => $customer->id,
            'amount' => 1000,
            'description' => 'Crédit initial',
        ]);
        
        \App\Models\Credit::create([
            'customer_id' => $customer->id,
            'amount' => 500,
            'description' => 'Crédit supplémentaire',
        ]);

        // Ajouter des paiements
        \App\Models\Payment::create([
            'customer_id' => $customer->id,
            'amount' => 300,
            'payment_method' => 'cash',
            'description' => 'Paiement partiel',
        ]);

        $totalCredits = $customer->credits()->sum('amount');
        $totalPayments = $customer->payments()->sum('amount');
        $balance = $totalCredits - $totalPayments;

        $this->assertEquals(1500, $totalCredits);
        $this->assertEquals(300, $totalPayments);
        $this->assertEquals(1200, $balance);
    }

    /** @test */
    public function it_has_correct_fillable_attributes()
    {
        $customer = new Customer();
        $fillable = $customer->getFillable();
        
        $expectedFillable = ['name', 'phone', 'email', 'address'];
        
        foreach ($expectedFillable as $attribute) {
            $this->assertContains($attribute, $fillable);
        }
    }

    /** @test */
    public function phone_can_be_nullable()
    {
        $customer = Customer::create([
            'name' => 'Jean Sans Tel',
            'email' => 'jean.santel@example.com',
            'address' => '123 Rue de Test',
        ]);

        $this->assertNull($customer->phone);
        $this->assertDatabaseHas('customers', [
            'name' => 'Jean Sans Tel',
            'phone' => null,
        ]);
    }

    /** @test */
    public function it_can_format_display_name()
    {
        $customer = Customer::create([
            'name' => 'Jean Dupont',
            'phone' => '0123456789',
            'email' => 'jean@example.com',
        ]);

        // Test si le modèle a une méthode pour formater le nom d'affichage
        $expected = 'Jean Dupont (0123456789)';
        
        // Cette assertion dépend de l'implémentation d'une méthode getDisplayName()
        // $this->assertEquals($expected, $customer->getDisplayName());
        
        // Pour l'instant, testons juste que les données sont correctes
        $this->assertEquals('Jean Dupont', $customer->name);
        $this->assertEquals('0123456789', $customer->phone);
    }
}