<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CategoryPriorityAdminTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $role): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($role, 'web'));
        $this->actingAs($user);
    }

    public function test_priority_can_be_saved_and_controls_the_storefront(): void
    {
        $this->login('super_admin');
        $first = Category::create(['name' => 'Я', 'sort_order' => 20, 'is_active' => true]);
        $second = Category::create(['name' => 'А', 'sort_order' => 10, 'is_active' => true]);
        Livewire::test(EditCategory::class, ['record' => $first->id])
            ->fillForm(['sort_order' => 1])->call('save')->assertHasNoFormErrors();
        $this->assertSame(1, $first->fresh()->sort_order);
        $this->get('/catalog3')->assertViewHas('categories', fn ($categories) => $categories->modelKeys() === [$first->id, $second->id]);
        Livewire::test(EditCategory::class, ['record' => $first->id])
            ->fillForm(['sort_order' => -1])->call('save')->assertHasFormErrors(['sort_order']);
        $this->assertSame(1, $first->fresh()->sort_order);
    }

    public function test_native_reordering_saves_the_requested_order(): void
    {
        $this->login('super_admin');
        $first = Category::create(['name' => 'А']);
        $second = Category::create(['name' => 'Б']);
        Livewire::test(ListCategories::class)->call('reorderTable', [$second->id, $first->id]);
        $this->assertSame([$second->id, $first->id], Category::ordered()->pluck('id')->all());
        $this->assertSame(1, $second->fresh()->sort_order);
        $this->assertSame(2, $first->fresh()->sort_order);
    }

    public function test_read_only_admin_cannot_reorder_categories(): void
    {
        $this->login('admin');
        $first = Category::create(['name' => 'А', 'sort_order' => 1]);
        $second = Category::create(['name' => 'Б', 'sort_order' => 2]);
        $page = Livewire::test(ListCategories::class);
        $this->assertFalse($page->instance()->getTable()->isReorderable());
        $page->call('reorderTable', [$second->id, $first->id]);
        $this->assertSame([$first->id, $second->id], Category::ordered()->pluck('id')->all());
    }
}
