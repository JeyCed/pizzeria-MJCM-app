<?php

namespace Tests\Unit;

use App\Support\FoodArt;
use PHPUnit\Framework\TestCase;

class FoodArtTest extends TestCase
{
    public function test_every_category_gets_a_valid_svg(): void
    {
        foreach ([['Pepperoni', 'Pizzas'], ['Refresco', 'Bebidas'], ['Churros', 'Postres'], ['Alitas BBQ', 'Complementos'], ['Combo familiar', 'Combos'], ['Cualquier cosa', null]] as [$name, $category]) {
            $svg = FoodArt::svg($name, $category);

            $this->assertStringStartsWith('<svg', $svg);
            $this->assertStringEndsWith('</svg>', $svg);
            $this->assertNotFalse(simplexml_load_string($svg), "$name/$category no es XML válido");
        }
    }

    public function test_same_name_draws_the_same_pizza(): void
    {
        $this->assertSame(FoodArt::svg('Pepperoni', 'Pizzas'), FoodArt::svg('Pepperoni', 'Pizzas'));
        $this->assertNotSame(FoodArt::svg('Pepperoni', 'Pizzas'), FoodArt::svg('Hawaiana', 'Pizzas'));
    }

    public function test_user_text_is_never_written_into_the_svg(): void
    {
        $svg = FoodArt::svg('<script>alert(1)</script>', 'Pizzas', '"><script>x</script>');

        $this->assertStringNotContainsString('<script', $svg);
        $this->assertNotFalse(simplexml_load_string($svg));
    }
}
