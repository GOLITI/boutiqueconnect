<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_a_product()
    {
        $productData = [
            'name' => 'Savon Palmolive',
            'description' => 'Savon de qualité premium',
            'price' => 500,
            'stock_quantity' => 100,
            'category' => 'Hygiène',
        ];

        $product = Product::create($productData);

        $this->assertInstanceOf(Product::class, $product);
        $this->assertEquals('Savon Palmolive', $product->name);
        $this->assertEquals(500, $product->price);
        $this->assertEquals(100, $product->stock_quantity);
        $this->assertDatabaseHas('products', $productData);
    }

    /** @test */
    public function it_requires_a_name()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        Product::create([
            'price' => 500,
            'stock_quantity' => 10,
        ]);
    }

    /** @test */
    public function it_requires_a_price()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        Product::create([
            'name' => 'Produit Test',
            'stock_quantity' => 10,
        ]);
    }

    /** @test */
    public function it_has_default_stock_quantity()
    {
        $product = Product::create([
            'name' => 'Produit Test',
            'price' => 1000,
        ]);

        // Vérifier que stock_quantity a une valeur par défaut (probablement 0)
        $this->assertIsNumeric($product->stock_quantity);
        $this->assertGreaterThanOrEqual(0, $product->stock_quantity);
    }

    /** @test */
    public function it_can_have_sale_items()
    {
        $user = $this->createUser();
        $customer = $this->createCustomer();
        $product = $this->createProduct();
        
        $sale = \App\Models\Sale::create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'total_amount' => $product->price * 2,
            'sale_date' => now(),
        ]);

        $saleItem = \App\Models\SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => $product->price,
            'total_price' => $product->price * 2,
        ]);

        $this->assertTrue($product->saleItems()->exists());
        $this->assertEquals(1, $product->saleItems()->count());
        $this->assertEquals(2, $product->saleItems->first()->quantity);
    }

    /** @test */
    public function it_can_calculate_total_sold()
    {
        $user = $this->createUser();
        $customer = $this->createCustomer();
        $product = $this->createProduct(['stock_quantity' => 100]);
        
        // Créer plusieurs ventes du même produit
        $sale1 = \App\Models\Sale::create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'total_amount' => $product->price * 5,
            'sale_date' => now(),
        ]);

        \App\Models\SaleItem::create([
            'sale_id' => $sale1->id,
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price' => $product->price,
            'total_price' => $product->price * 5,
        ]);

        $sale2 = \App\Models\Sale::create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'total_amount' => $product->price * 3,
            'sale_date' => now(),
        ]);

        \App\Models\SaleItem::create([
            'sale_id' => $sale2->id,
            'product_id' => $product->id,
            'quantity' => 3,
            'unit_price' => $product->price,
            'total_price' => $product->price * 3,
        ]);

        $totalSold = $product->saleItems()->sum('quantity');
        $this->assertEquals(8, $totalSold);
    }

    /** @test */
    public function it_can_check_if_in_stock()
    {
        $productInStock = $this->createProduct(['stock_quantity' => 10]);
        $productOutOfStock = $this->createProduct(['stock_quantity' => 0]);

        $this->assertTrue($productInStock->stock_quantity > 0);
        $this->assertFalse($productOutOfStock->stock_quantity > 0);
    }

    /** @test */
    public function it_can_calculate_stock_value()
    {
        $product = $this->createProduct([
            'price' => 1000,
            'stock_quantity' => 25,
        ]);

        $stockValue = $product->price * $product->stock_quantity;
        $this->assertEquals(25000, $stockValue);
    }

    /** @test */
    public function it_has_correct_fillable_attributes()
    {
        $product = new Product();
        $fillable = $product->getFillable();
        
        $expectedFillable = ['name', 'description', 'price', 'stock_quantity', 'category'];
        
        foreach ($expectedFillable as $attribute) {
            $this->assertContains($attribute, $fillable);
        }
    }

    /** @test */
    public function price_must_be_positive()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        Product::create([
            'name' => 'Produit Test',
            'price' => -100, // Prix négatif
            'stock_quantity' => 10,
        ]);
    }

    /** @test */
    public function stock_quantity_must_be_non_negative()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        Product::create([
            'name' => 'Produit Test',
            'price' => 1000,
            'stock_quantity' => -5, // Stock négatif
        ]);
    }

    /** @test */
    public function it_can_format_price_in_fcfa()
    {
        $product = $this->createProduct(['price' => 1500]);
        
        // Test pour un éventuel formateur de prix
        $formattedPrice = number_format($product->price, 0, ',', '.') . ' FCFA';
        $this->assertEquals('1.500 FCFA', $formattedPrice);
    }

    /** @test */
    public function category_can_be_nullable()
    {
        $product = Product::create([
            'name' => 'Produit sans catégorie',
            'price' => 800,
            'stock_quantity' => 5,
        ]);

        $this->assertNull($product->category);
        $this->assertDatabaseHas('products', [
            'name' => 'Produit sans catégorie',
            'category' => null,
        ]);
    }
}