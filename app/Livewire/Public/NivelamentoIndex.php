<?php

declare(strict_types=1);

namespace App\Livewire\Public;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Models\Nivelamento;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.public')]
class NivelamentoIndex extends Component
{
    public function render(SiteContentRepositoryInterface $siteContent)
    {
        $courses = Nivelamento::query()->where('active', true)->orderBy('sort_order')->orderBy('id')->get();

        return view('livewire.public.nivelamento-index', [
            'heroTitle' => $siteContent->get('nivelamento.hero_title') ?: 'Cursos de Nivelamento',
            'heroSubtitle' => $siteContent->get('nivelamento.hero_subtitle')
                ?: 'Fortaleça sua base acadêmica com cursos preparatórios de qualidade, instrutores especializados e certificação incluída.',
            'courses' => $courses,
            'heroCover' => $courses->first(fn (Nivelamento $c) => $c->cover_path)?->fileUrl('cover'),
        ]);
    }
}
