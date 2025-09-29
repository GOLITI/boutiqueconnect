<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase, WithFaker;

    /**
     * Indicates whether the default seeder should run before each test.
     *
     * @var bool
     */
    protected $seed = false;

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // Configuration spécifique pour les tests
        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
    }

    /**
     * Créer un utilisateur pour les tests
     */
    protected function createUser(array $attributes = [])
    {
        return \App\Models\User::factory()->create($attributes);
    }

    /**
     * Créer un client pour les tests
     */
    protected function createCustomer(array $attributes = [])
    {
        return \App\Models\Customer::factory()->create($attributes);
    }

    /**
     * Créer un produit pour les tests
     */
    protected function createProduct(array $attributes = [])
    {
        return \App\Models\Product::factory()->create($attributes);
    }

    /**
     * Authentifier un utilisateur pour les tests
     */
    protected function actingAsUser($user = null)
    {
        $user = $user ?: $this->createUser();
        $this->actingAs($user);
        return $user;
    }
}
