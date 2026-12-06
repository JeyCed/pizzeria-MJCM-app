<?php

namespace Tests\Feature;

use App\Models\Promotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPizzeria;
use Tests\TestCase;

class PromotionAdminTest extends TestCase
{
    use CreatesPizzeria, RefreshDatabase;

    public function test_admin_creates_a_promotion_linked_to_a_product(): void
    {
        ['small' => $small] = $this->margherita();

        $this->actingAs($this->admin())->post(route('admin.promotions.store'), [
            'title' => 'Combo Estrella', 'description' => 'Pizza y refresco', 'tag' => 'COMBO',
            'product_size_id' => $small->id, 'sort_order' => 2, 'active' => '1',
        ])->assertRedirect(route('admin.promotions.index'));

        $promo = Promotion::firstOrFail();
        $this->assertSame('Combo Estrella', $promo->title);
        $this->assertSame($small->id, $promo->product_size_id);
        $this->assertTrue($promo->active);
    }

    public function test_unchecked_box_means_hidden_and_title_is_required(): void
    {
        $admin = $this->actingAs($this->admin());

        $admin->post(route('admin.promotions.store'), ['title' => 'Solo info', 'active' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse(Promotion::firstOrFail()->active);

        $admin->post(route('admin.promotions.store'), ['title' => ''])->assertSessionHasErrors('title');
        $admin->post(route('admin.promotions.store'), ['title' => 'X', 'product_size_id' => 99999])->assertSessionHasErrors('product_size_id');
    }

    public function test_admin_edits_toggles_and_deletes(): void
    {
        $promo = Promotion::create(['title' => 'Vieja', 'active' => true]);
        $admin = $this->actingAs($this->admin());

        $admin->get(route('admin.promotions.index'))->assertOk()->assertSee('Vieja');
        $admin->get(route('admin.promotions.edit', $promo))->assertOk()->assertSee('Vieja');

        $admin->put(route('admin.promotions.update', $promo), ['title' => 'Nueva', 'active' => '1'])->assertRedirect(route('admin.promotions.index'));
        $this->assertSame('Nueva', $promo->fresh()->title);

        $admin->post(route('admin.promotions.toggle', $promo))->assertRedirect();
        $this->assertFalse($promo->fresh()->active);

        $admin->delete(route('admin.promotions.destroy', $promo))->assertRedirect(route('admin.promotions.index'));
        $this->assertSame(0, Promotion::count());
    }

    public function test_deleting_the_linked_product_keeps_the_promotion_without_button(): void
    {
        ['product' => $product, 'small' => $small] = $this->margherita();
        $promo = Promotion::create(['title' => 'Combo', 'product_size_id' => $small->id]);

        $product->delete();

        $this->assertNull($promo->fresh()->product_size_id);
    }

    public function test_only_admins_manage_promotions(): void
    {
        $this->get(route('admin.promotions.index'))->assertRedirect(route('login'));
        $this->actingAs($this->cook())->get(route('admin.promotions.index'))->assertForbidden();
        $this->actingAs($this->cook())->post(route('admin.promotions.store'), ['title' => 'X'])->assertForbidden();
    }
}
