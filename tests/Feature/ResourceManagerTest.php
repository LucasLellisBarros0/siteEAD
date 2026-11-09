<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Modality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResourceManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_delete_a_modality(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(\App\Livewire\Admin\ResourceManager::class, ['resource' => 'modalities'])
            ->set('form.title', 'Presencial')
            ->set('form.content', 'Aulas no campus')
            ->set('form.sort_order', 1)
            ->call('save');

        $modality = Modality::sole();
        $this->assertSame('Presencial', $modality->title);

        Livewire::test(\App\Livewire\Admin\ResourceManager::class, ['resource' => 'modalities'])
            ->call('delete', $modality->id);

        $this->assertSame(0, Modality::count());
    }

    public function test_unknown_resource_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(\App\Livewire\Admin\ResourceManager::class, ['resource' => 'does-not-exist'])
            ->assertStatus(404);
    }
}
