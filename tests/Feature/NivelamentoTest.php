<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\ResourceManager;
use App\Models\Nivelamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class NivelamentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_page_shows_dates_instructor_edital_and_rich_ementa(): void
    {
        Nivelamento::create([
            'title' => 'Matemática Básica', 'carga_horaria' => '40h',
            'ementa' => '<ul><li>Frações</li><li>Porcentagem</li></ul>',
            'instructor_name' => 'Prof. Rui', 'instructor_email' => 'rui@univag.edu.br',
            'registration_start' => '2026-02-03', 'registration_end' => '2026-02-20', 'classes_start' => '2026-03-02',
            'enrollment_url' => 'https://inscricao.test/mat', 'edital_path' => 'nivelamento/edital.pdf',
            'certificate_path' => 'nivelamento/cert.png', 'sort_order' => 1, 'active' => true,
        ]);
        Nivelamento::create(['title' => 'Português', 'ementa' => "Linha 1\n<b>não é html</b>", 'sort_order' => 2, 'active' => true]);
        Nivelamento::create(['title' => 'Inativo', 'ementa' => 'x', 'sort_order' => 3, 'active' => false]);

        $html = $this->get('/nivelamento')->assertOk()
            ->assertSeeInOrder(['Matemática Básica', 'Português'])
            ->assertDontSee('Inativo')
            ->assertSee('03 Fev 2026 <em>até</em> 20 Fev 2026', false)
            ->assertSee('02 Mar 2026')
            ->assertSee('href="mailto:rui@univag.edu.br"', false)
            ->assertSee('Acessar Edital')
            ->assertSee('href="https://inscricao.test/mat"', false)
            ->assertSee('<ul><li>Frações</li><li>Porcentagem</li></ul>', false) // rich ementa rendered, not escaped
            ->assertSee('href="#curso-', false) // course tabs (2+ courses)
            ->getContent();

        // Second course: no link/edital → disabled buttons; it has HTML-looking text, which stays rendered as HTML.
        $second = substr($html, strpos($html, '<h2 class="nivel-course__title">Português'));
        $this->assertStringContainsString('Edital em breve', $second);
        $this->assertMatchesRegularExpression('#nivel-btn--disabled" aria-disabled="true">\s*<i class="bi bi-pencil-square"></i><span>Fazer Inscrição#', $second);
        $this->assertStringContainsString('A definir', $second);
    }

    public function test_plain_text_ementa_keeps_line_breaks_escaped(): void
    {
        $c = new Nivelamento(['ementa' => "Unidade 1\nUnidade 2 & <3"]);
        $this->assertSame("Unidade 1<br />\nUnidade 2 &amp; &lt;3", $c->ementaHtml());
        $this->assertFalse((new Nivelamento(['ementa' => '<p> </p>']))->hasEmenta());
    }

    public function test_empty_state(): void
    {
        $this->get('/nivelamento')->assertOk()->assertSee('Nenhum curso disponível no momento.');
    }

    public function test_admin_removes_files_and_validates_links(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        Storage::disk('public')->put('nivelamento/edital.pdf', '%PDF');
        $course = Nivelamento::create([
            'title' => 'Curso', 'ementa' => '<p>x</p>', 'edital_path' => 'nivelamento/edital.pdf',
            'edital_filename' => 'edital.pdf', 'sort_order' => 1, 'active' => true,
        ]);

        Livewire::test(ResourceManager::class, ['resource' => 'nivelamento'])
            ->call('edit', $course->id)
            ->set('form.enrollment_url', 'javascript:alert(1)')
            ->set('form.instructor_email', 'nao-e-email')
            ->call('save')
            ->assertHasErrors(['form.enrollment_url', 'form.instructor_email'])
            ->set('form.enrollment_url', 'https://inscricao.test')
            ->set('form.instructor_email', 'prof@univag.edu.br')
            ->set('removeFiles.edital', true)
            ->call('save')
            ->assertHasNoErrors();

        $course->refresh();
        $this->assertNull($course->edital_path);
        $this->assertNull($course->edital_filename);
        Storage::disk('public')->assertMissing('nivelamento/edital.pdf');
    }
}
