<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SalesTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $customer;
    protected $product;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = $this->createUser();
        $this->customer = $this->createCustomer();
        $this->product = $this->createProduct([
            'name' => 'Produit Test',
            'price' => 1000,
            'stock_quantity' => 100,
        ]);
    }

    /** @test */
    public function authenticated_users_can_view_sales_page()
    {
        $response = $this->actingAs($this->user)->get('/sales');

        $response->assertStatus(200);
        $response->assertViewIs('sales.index');
    }

    /** @test */
    public function guests_cannot_view_sales_page()
    {
        $response = $this->get('/sales');

        $response->assertRedirect('/login');
    }

    /** @test */
    public function authenticated_users_can_create_new_sale()
    {
        $saleData = [
            'customer_id' => $this->customer->id,
            'products' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 5,
                    'unit_price' => $this->product->price,
                ]
            ],
            'total_amount' => 5000,
            'sale_date' => now()->format('Y-m-d H:i:s'),
        ];

        $response = $this->actingAs($this->user)->post('/sales', $saleData);

        $response->assertRedirect('/sales');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('sales', [
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'total_amount' => 5000,
        ]);

        $this->assertDatabaseHas('sale_items', [
            'product_id' => $this->product->id,
            'quantity' => 5,
            'unit_price' => $this->product->price,
            'total_price' => 5000,
        ]);
    }

    /** @test */
    public function sale_creation_reduces_product_stock()
    {
        $initialStock = $this->product->stock_quantity;

        $saleData = [
            'customer_id' => $this->customer->id,
            'products' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 10,
                    'unit_price' => $this->product->price,
                ]
            ],
            'total_amount' => 10000,
            'sale_date' => now()->format('Y-m-d H:i:s'),
        ];

        $response = $this->actingAs($this->user)->post('/sales', $saleData);

        $this->product->refresh();
        $this->assertEquals($initialStock - 10, $this->product->stock_quantity);
    }

    /** @test */
    public function cannot_create_sale_with_insufficient_stock()
    {
        // Réduire le stock du produit
        $this->product->update(['stock_quantity' => 5]);

        $saleData = [
            'customer_id' => $this->customer->id,
            'products' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 10, // Plus que le stock disponible
                    'unit_price' => $this->product->price,
                ]
            ],
            'total_amount' => 10000,
            'sale_date' => now()->format('Y-m-d H:i:s'),
        ];

        $response = $this->actingAs($this->user)->post('/sales', $saleData);

        $response->assertSessionHasErrors();
        
        // Vérifier qu'aucune vente n'a été créée
        $this->assertDatabaseMissing('sales', [
            'customer_id' => $this->customer->id,
            'total_amount' => 10000,
        ]);

        // Vérifier que le stock n'a pas changé
        $this->product->refresh();
        $this->assertEquals(5, $this->product->stock_quantity);
    }

    /** @test */
    public function sale_creation_requires_customer()
    {
        $saleData = [
            'products' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 5,
                    'unit_price' => $this->product->price,
                ]
            ],
            'total_amount' => 5000,
        ];

        $response = $this->actingAs($this->user)->post('/sales', $saleData);

        $response->assertSessionHasErrors('customer_id');
    }

    /** @test */
    public function sale_creation_requires_products()
    {
        $saleData = [
            'customer_id' => $this->customer->id,
            'total_amount' => 0,
        ];

        $response = $this->actingAs($this->user)->post('/sales', $saleData);

        $response->assertSessionHasErrors();
    }

    /** @test */
    public function users_can_view_specific_sale()
    {
        $sale = Sale::create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'total_amount' => 5000,
            'sale_date' => now(),
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $this->product->id,
            'quantity' => 5,
            'unit_price' => $this->product->price,
            'total_price' => 5000,
        ]);

        $response = $this->actingAs($this->user)->get("/sales/{$sale->id}");

        $response->assertStatus(200);
        $response->assertViewIs('sales.show');
        $response->assertViewHas('sale', $sale);
    }

    /** @test */
    public function users_cannot_view_others_sales()
    {
        $otherUser = $this->createUser(['email' => 'other@example.com']);
        
        $sale = Sale::create([
            'user_id' => $otherUser->id,
            'customer_id' => $this->customer->id,
            'total_amount' => 5000,
            'sale_date' => now(),
        ]);

        $response = $this->actingAs($this->user)->get("/sales/{$sale->id}");

        $response->assertStatus(403); // Forbidden
    }

    /** @test */
    public function users_can_edit_their_sales()
    {
        $sale = Sale::create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'total_amount' => 5000,
            'sale_date' => now(),
        ]);

        $response = $this->actingAs($this->user)->get("/sales/{$sale->id}/edit");

        $response->assertStatus(200);
        $response->assertViewIs('sales.edit');
        $response->assertViewHas('sale', $sale);
    }

    /** @test */
    public function users_can_update_their_sales()
    {
        $sale = Sale::create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'total_amount' => 5000,
            'sale_date' => now(),
        ]);

        $originalSaleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $this->product->id,
            'quantity' => 5,
            'unit_price' => $this->product->price,
            'total_price' => 5000,
        ]);

        $updateData = [
            'customer_id' => $this->customer->id,
            'products' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 3, // Réduire la quantité
                    'unit_price' => $this->product->price,
                ]
            ],
            'total_amount' => 3000,
        ];

        $response = $this->actingAs($this->user)->put("/sales/{$sale->id}", $updateData);

        $response->assertRedirect('/sales');
        $response->assertSessionHas('success');

        $sale->refresh();
        $this->assertEquals(3000, $sale->total_amount);
    }

    /** @test */
    public function users_can_delete_their_sales()
    {
        $sale = Sale::create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'total_amount' => 5000,
            'sale_date' => now(),
        ]);

        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $this->product->id,
            'quantity' => 5,
            'unit_price' => $this->product->price,
            'total_price' => 5000,
        ]);

        // Vérifier le stock avant suppression
        $this->product->update(['stock_quantity' => 95]); // Simule la réduction après vente

        $response = $this->actingAs($this->user)->delete("/sales/{$sale->id}");

        $response->assertRedirect('/sales');
        $response->assertSessionHas('success');

        // Vérifier que la vente a été supprimée
        $this->assertDatabaseMissing('sales', ['id' => $sale->id]);
        $this->assertDatabaseMissing('sale_items', ['id' => $saleItem->id]);

        // Vérifier que le stock a été restauré
        $this->product->refresh();
        $this->assertEquals(100, $this->product->stock_quantity);
    }

    /** @test */
    public function sales_index_shows_paginated_sales()
    {
        // Créer plusieurs ventes
        for ($i = 1; $i <= 25; $i++) {
            Sale::create([
                'user_id' => $this->user->id,
                'customer_id' => $this->customer->id,
                'total_amount' => $i * 1000,
                'sale_date' => now()->subDays($i),
            ]);
        }

        $response = $this->actingAs($this->user)->get('/sales');

        $response->assertStatus(200);
        $response->assertViewHas('sales');
        
        // Vérifier que la pagination fonctionne
        $sales = $response->viewData('sales');
        $this->assertInstanceOf(\Illuminate\Pagination\LengthAwarePaginator::class, $sales);
    }

    /** @test */
    public function sales_can_be_filtered_by_date()
    {
        // Créer des ventes à différentes dates
        Sale::create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'total_amount' => 1000,
            'sale_date' => now()->subDays(1),
        ]);

        Sale::create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'total_amount' => 2000,
            'sale_date' => now()->subDays(10),
        ]);

        $response = $this->actingAs($this->user)->get('/sales?start_date=' . now()->subDays(5)->format('Y-m-d'));

        $response->assertStatus(200);
        // Vous devrez adapter ce test selon l'implémentation du filtre
    }

    /** @test */
    public function sale_total_is_calculated_correctly()
    {
        $product2 = $this->createProduct([
            'name' => 'Produit 2',
            'price' => 1500,
            'stock_quantity' => 50,
        ]);

        $saleData = [
            'customer_id' => $this->customer->id,
            'products' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 3,
                    'unit_price' => $this->product->price,
                ],
                [
                    'product_id' => $product2->id,
                    'quantity' => 2,
                    'unit_price' => $product2->price,
                ]
            ],
            'total_amount' => (3 * 1000) + (2 * 1500), // 3000 + 3000 = 6000
            'sale_date' => now()->format('Y-m-d H:i:s'),
        ];

        $response = $this->actingAs($this->user)->post('/sales', $saleData);

        $this->assertDatabaseHas('sales', [
            'total_amount' => 6000,
        ]);

        $sale = Sale::where('total_amount', 6000)->first();
        $this->assertEquals(2, $sale->saleItems()->count());
    }
}