<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

class RoleOrderTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    public function test_the_script_the_list_depends_on_is_shipped(): void
    {
        $page = $this->actingAs($this->admin())->get(route('admin.roles.index'))->assertOk();

        preg_match('#src="[^"]*/(vendor/sortablejs/Sortable\.min\.js)"#', $page->getContent(), $match);
        $this->assertNotEmpty($match, 'La page des rôles doit charger Sortable.');
        $this->assertFileExists(public_path($match[1]));
    }

    public function test_the_first_role_of_the_list_gets_the_highest_power_and_the_list_is_sorted_by_it(): void
    {
        $admin = $this->admin();
        $roles = Role::orderBy('id')->pluck('id')->all();
        $this->assertGreaterThanOrEqual(2, count($roles));

        // le navigateur envoie la liste inversee : le dernier de la liste visible a le pouvoir 0
        $this->actingAs($admin)->postJson(route('admin.roles.reorder'), ['roles' => $roles])->assertOk();

        $listed = Role::orderByDesc('power')->pluck('id')->all();
        $this->assertSame(array_reverse($roles), $listed);
        $this->actingAs($admin)->get(route('admin.roles.index'))->assertOk();
    }

    public function test_a_new_site_lists_administrators_first_and_the_default_role_last(): void
    {
        $this->assertSame(['admin', 'user'], $this->namesByRank());
    }

    public function test_a_new_role_goes_just_above_the_default_role_and_an_administrator_role_on_top(): void
    {
        $this->actingAs($this->admin())->post(route('admin.roles.store'), [
            'name' => 'personnel', 'label' => 'Personnel', 'color' => '#0dcaf0',
        ])->assertRedirect(route('admin.roles.index'));
        Role::create(['name' => 'direction', 'label' => 'Direction', 'color' => '#000000', 'is_admin' => true]);
        Role::create(['name' => 'surveillance', 'label' => 'Surveillance', 'color' => '#000000']);

        $this->assertSame(['direction', 'admin', 'personnel', 'surveillance', 'user'], $this->namesByRank());
    }

    public function test_the_original_order_of_an_existing_site_is_fixed_but_a_chosen_order_is_kept(): void
    {
        $migration = require database_path('migrations/2026_12_06_000003_put_administrators_first_in_role_order.php');
        Role::create(['name' => 'personnel', 'label' => 'Personnel', 'color' => '#000000', 'power' => 0]);
        $rank = fn (array $powers) => collect($powers)->each(fn ($power, $name) => Role::where('name', $name)->update(['power' => $power]));

        // Ordre d'origine (rang = numero du role) : Utilisateur au-dessus d'Administrateur
        $rank(['admin' => 1, 'user' => 2, 'personnel' => 0]);
        $migration->up();
        $this->assertSame(['admin', 'personnel', 'user'], $this->namesByRank());

        // Ordre enregistre dans Admin > Roles (numerote a partir de 0) : garde tel quel
        $rank(['user' => 2, 'personnel' => 1, 'admin' => 0]);
        $migration->up();
        $this->assertSame(['user', 'personnel', 'admin'], $this->namesByRank());
    }

    /** @return list<string> */
    private function namesByRank(): array
    {
        return Role::orderByDesc('power')->orderBy('id')->pluck('name')->all();
    }

    public function test_only_administrators_reorder_roles(): void
    {
        $this->actingAs($this->student())->postJson(route('admin.roles.reorder'), ['roles' => [1, 2]])->assertRedirect('/');
    }

    public function test_an_order_with_something_else_than_ids_is_refused(): void
    {
        $this->actingAs($this->admin())->postJson(route('admin.roles.reorder'), ['roles' => ['x', 2]])
            ->assertSessionHasErrors('roles.0');
    }
}
