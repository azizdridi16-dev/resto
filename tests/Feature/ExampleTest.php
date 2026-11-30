<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_public_pages_render_with_the_shared_layout(): void
    {
        foreach (['/apropos', '/carte', '/contact', '/restaurants', '/panier'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_shared_marketplace_layout_offers_login_choices_for_each_workspace(): void
    {
        $this->get('/restaurants')
            ->assertOk()
            ->assertSee('Connexion espaces')
            ->assertSee('Choisir votre espace')
            ->assertSee(route('admin.login'))
            ->assertSee(route('restaurant.login'))
            ->assertSee(route('driver.login'));
    }

    public function test_admin_dashboard_and_settings_render(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'active' => true,
        ]));

        $this->get('/admin')->assertOk();
        $this->get('/admin/parametres')->assertOk();
    }

    public function test_partner_dashboard_renders(): void
    {
        $restaurant = Restaurant::create([
            'name' => 'Restaurant de test',
            'slug' => 'restaurant-de-test',
        ]);

        $this->actingAs(User::factory()->create([
            'role' => 'restaurant',
            'restaurant_id' => $restaurant->id,
            'active' => true,
        ]));

        $this->get('/espace-restaurant')->assertOk();
    }

    public function test_chatbot_explains_that_the_site_is_for_food_orders(): void
    {
        $response = $this->postJson('/api/chat', [
            'message' => 'Je voudrais réserver une table',
        ]);

        $response->assertOk()
            ->assertJsonPath('action', null)
            ->assertJsonFragment(['reply' => 'Cette plateforme est dédiée aux commandes à emporter et à la livraison. Dites-moi ce que vous souhaitez manger et je vous aiderai à commander.']);
    }
}
