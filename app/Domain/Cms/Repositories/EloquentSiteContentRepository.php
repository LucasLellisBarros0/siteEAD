<?php

declare(strict_types=1);

namespace App\Domain\Cms\Repositories;

use App\Models\SiteSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class EloquentSiteContentRepository implements SiteContentRepositoryInterface
{
    public const CACHE_KEY = 'site-content:main';
    private const STORE_KEY = 'main_content';

    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $row = SiteSetting::query()->find(self::STORE_KEY);
            $stored = $row ? json_decode($row->value, true) : null;

            return is_array($stored) && $stored !== []
                ? self::mergeOverDefaults($this->defaults(), $stored)
                : $this->defaults();
        });
    }

    /**
     * Like array_replace_recursive, but lists (menus, slides, cards...) are
     * replaced wholesale instead of merged by index — otherwise deleting an
     * item in the admin would resurrect the default item at that index.
     * Associative sections still recurse, so keys added to defaults() later
     * show up for sites whose stored JSON predates them.
     */
    /**
     * Keyed collections (slug => item) are user data, not settings: like lists they replace the
     * defaults wholesale — otherwise a deleted default page ("campus"…) would come back.
     */
    private const REPLACED_MAPS = ['pages'];

    public static function mergeOverDefaults(array $defaults, array $stored, bool $root = true): array
    {
        foreach ($stored as $key => $value) {
            $default = $defaults[$key] ?? null;
            $defaults[$key] = is_array($value) && is_array($default) && !array_is_list($value) && !array_is_list($default)
                && !($root && in_array($key, self::REPLACED_MAPS, true))
                ? self::mergeOverDefaults($default, $value, false)
                : $value;
        }

        return $defaults;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->all(), $key, $default);
    }

    public function set(string $key, mixed $value): void
    {
        $content = $this->all();
        Arr::set($content, $key, $value);
        $this->save($content);
    }

    public function save(array $content): void
    {
        SiteSetting::query()->updateOrCreate(
            ['key' => self::STORE_KEY],
            ['value' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
        );

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Ported from the legacy includes/storage.php::default_content().
     * Internal links updated to the new Laravel route paths.
     */
    public function defaults(): array
    {
        return [
            'site' => [
                'site_name' => 'UNIVAG EAD',
                'logo_text' => 'UNIVAG',
                'whatsapp_number' => '',
                'top_links' => [
                    ['label' => '0800 646 1210', 'url' => 'tel:08006461210', 'icon' => ''],
                    ['label' => '+55 (65) 3688-6124', 'url' => 'tel:+556536886124', 'icon' => ''],
                    ['label' => '(65) 3688-6054', 'url' => 'tel:+556536886054', 'icon' => ''],
                    ['label' => 'Biblioteca', 'url' => '#', 'icon' => ''],
                    ['label' => 'Ouvidoria', 'url' => '#', 'icon' => ''],
                ],
                'main_menu' => [
                    ['label' => 'Cursos', 'url' => '#cursos'],
                    ['label' => 'Processo Seletivo', 'url' => '#'],
                    ['label' => 'Bolsas e Parcelamento', 'url' => '#bolsas'],
                    ['label' => 'Manuais', 'url' => '/manuals'],
                    ['label' => 'Pesquisa e Extensão', 'url' => '#noticias'],
                    ['label' => 'Sobre o UNIVAG', 'url' => '#porque-univag'],
                    ['label' => 'Eventos', 'url' => '#noticias'],
                ],
                'footer_ctas' => [
                    ['label' => 'Consulta e-MEC', 'url' => '#'],
                    ['label' => 'Atendimento', 'url' => '/contact'],
                    ['label' => 'Manual do Aluno', 'url' => '/manuals'],
                    ['label' => 'Relatório de Equidade Salarial', 'url' => '#'],
                ],
                'footer_columns' => [
                    ['title' => 'Vestibulando', 'links' => [['label' => 'Cursos', 'url' => '#cursos'], ['label' => 'Bolsas', 'url' => '#bolsas']]],
                    ['title' => 'Aluno', 'links' => [['label' => 'Portal do Aluno', 'url' => '#'], ['label' => 'Manual do Aluno', 'url' => '/manuals']]],
                    ['title' => 'UNIVAG', 'links' => [['label' => 'Quem Somos', 'url' => '#porque-univag'], ['label' => 'Estrutura', 'url' => '/page/campus']]],
                ],
                'addresses' => [
                    ['title' => 'Campus - Várzea Grande', 'description' => "Unidade: Sede\nAv. Dom Orlando Chaves, 2655\nVárzea Grande - MT", 'url' => '#'],
                    ['title' => 'Campus - Cuiabá', 'description' => "Unidade: Morada do Ouro\nAv. Mário Augusto Vieira, 269\nCuiabá - MT", 'url' => '#'],
                ],
                'privacy_text' => 'Política de Privacidade',
                'privacy_url' => '#',
                'contact_emails' => [],
                'contact_form' => [
                    'enabled' => true,
                    'title' => 'Envie uma mensagem',
                    'subtitle' => 'Preencha o formulário abaixo e entraremos em contato.',
                ],
                'whatsapp_button' => [
                    'enabled' => false,
                    'phone' => '',
                    'color' => '#25D366',
                    'icon' => 'whatsapp',
                ],
            ],
            'hero' => [
                'slides' => [
                    [
                        'id' => 'slide_1', 'order' => 0, 'active' => true,
                        'title' => 'Super Aulas ENEM',
                        'subtitle' => 'Carrossel controlado pelo CMS, com troca manual e automática.',
                        'image' => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1400&q=80',
                        'cta_label' => 'Inscrições abertas', 'cta_url' => '#',
                        'secondary_cta_label' => '', 'secondary_cta_url' => '',
                        'badge' => 'Presencial e Online',
                        'info_title' => 'Informações',
                        'info_lines' => ['(65) 3388-5700', '27/SET | Auditório V', '08h às 18h'],
                    ],
                    [
                        'id' => 'slide_2', 'order' => 1, 'active' => true,
                        'title' => 'Vestibular 2026',
                        'subtitle' => 'Atualize links, textos e imagens do banner sem mexer no código.',
                        'image' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1400&q=80',
                        'cta_label' => 'Quero participar', 'cta_url' => '#',
                        'secondary_cta_label' => '', 'secondary_cta_url' => '',
                        'badge' => 'Graduação e Pós',
                        'info_title' => 'Atendimento',
                        'info_lines' => ['0800 646 1210', 'Várzea Grande e Cuiabá', 'Modalidades flexíveis'],
                    ],
                ],
            ],
            'why_univag' => [
                'title' => 'Por que ser Univag',
                'cards' => [
                    ['title' => 'Prêmios e Selos', 'slug' => 'premios-e-selos', 'image' => 'https://images.unsplash.com/photo-1567427018141-0584cfcbf1b8?auto=format&fit=crop&w=800&q=80', 'icon' => '★'],
                    ['title' => 'Notas e Posicionamento', 'slug' => 'notas-e-posicionamento', 'image' => 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=800&q=80', 'icon' => '№'],
                    ['title' => 'Manuais', 'slug' => 'manuais', 'image' => 'https://images.unsplash.com/photo-1455390582262-044cdead277a?auto=format&fit=crop&w=800&q=80', 'icon' => '▶'],
                    ['title' => 'Campus (Estrutura)', 'slug' => 'campus', 'image' => 'https://images.unsplash.com/photo-1498243691581-b145c3f54a5a?auto=format&fit=crop&w=800&q=80', 'icon' => '⌂'],
                ],
            ],
            'courses' => [
                'title' => 'Cursos',
                'items' => [
                    ['title' => 'Graduação', 'image' => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&w=1200&q=80', 'tags' => ['Presencial', 'Ao Vivo', 'Digital'], 'url' => '#'],
                    ['title' => 'Pós-Graduação', 'image' => 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=1200&q=80', 'tags' => ['Especialização', 'Mestrado', 'MBA'], 'url' => '#'],
                    ['title' => 'Extensão', 'image' => 'https://images.unsplash.com/photo-1529390079861-591de354faf5?auto=format&fit=crop&w=1200&q=80', 'tags' => ['Curta duração'], 'url' => '#'],
                    ['title' => 'UNIVAG Idiomas', 'image' => 'https://images.unsplash.com/photo-1513258496099-48168024aec0?auto=format&fit=crop&w=1200&q=80', 'tags' => ['Inglês', 'Português', 'Espanhol', 'Francês'], 'url' => '#'],
                ],
            ],
            'modalities' => [
                'title' => 'Modalidades',
                'items' => [
                    ['title' => 'Presencial', 'image' => 'https://images.unsplash.com/photo-1524178232363-1fb2b075b655?auto=format&fit=crop&w=1200&q=80', 'content' => "Aulas práticas e teóricas com presença em campus.\nPode alterar título, link, texto e imagem no CMS.", 'cta_label' => 'Saiba mais', 'cta_url' => '#'],
                    ['title' => 'Ao Vivo', 'image' => 'https://images.unsplash.com/photo-1584697964190-a1a0f0f0fcd4?auto=format&fit=crop&w=1200&q=80', 'content' => "Aulas síncronas com interação em tempo real.\nPode trocar por qualquer modalidade nova.", 'cta_label' => 'Ver detalhes', 'cta_url' => '#'],
                    ['title' => 'Digital', 'image' => 'https://images.unsplash.com/photo-1516321497487-e288fb19713f?auto=format&fit=crop&w=1200&q=80', 'content' => "Conteúdo online com flexibilidade.\nEstrutura pronta para expansão.", 'cta_label' => 'Conhecer', 'cta_url' => '#'],
                ],
            ],
            'scholarships' => [
                'title' => 'Bolsas e Parcelamentos',
                'enabled' => true,
                'items' => [
                    ['label' => 'NBB', 'url' => '#'],
                    ['label' => 'PIE Univag', 'url' => '#'],
                    ['label' => 'UNIVAG+', 'url' => '#'],
                    ['label' => 'Convênio com Empresas', 'url' => '#'],
                    ['label' => 'Orgulho de Ser Univag', 'url' => '#'],
                    ['label' => 'FIES', 'url' => '#'],
                ],
            ],
            'structure' => ['title' => 'Conheça nossa estrutura', 'cta_label' => 'Ver campus', 'cta_url' => '/page/campus'],
            'news' => [
                'title' => 'Notícias',
                'featured' => [
                    'title' => 'Hackamed 2025 conecta saúde, tecnologia e negócios',
                    'date' => '2025-09-16',
                    'excerpt' => 'Bloco de destaque da home gerenciável pelo CMS.',
                    'image' => 'https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=1200&q=80',
                    'url' => '#',
                ],
                'items' => [
                    ['title' => 'Medicina UNIVAG abre inscrições com seleção pela nota do Enem', 'date' => '2025-05-29', 'image' => 'https://images.unsplash.com/photo-1576091160550-2173dba999ef?auto=format&fit=crop&w=800&q=80', 'url' => '#'],
                    ['title' => 'UNIVAG consolida sua excelência educacional com destaque no Enade', 'date' => '2025-04-22', 'image' => 'https://images.unsplash.com/photo-1519452575417-564c1401ecc0?auto=format&fit=crop&w=800&q=80', 'url' => '#'],
                    ['title' => 'Estudantes ganham reforço gratuito com o Super Aulas ENEM', 'date' => '2025-09-17', 'image' => 'https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=800&q=80', 'url' => '#'],
                    ['title' => 'Mais de 2 mil jovens descobrem carreiras e oportunidades', 'date' => '2025-08-28', 'image' => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=800&q=80', 'url' => '#'],
                ],
            ],
            'pages' => [
                'premios-e-selos' => ['title' => 'Prêmios e Selos', 'intro' => 'Página interna, editável pelo CMS.', 'blocks' => [['title' => 'Reconhecimento acadêmico', 'content' => 'Cadastre selos, certificados, imagens e descrições.']]],
                'notas-e-posicionamento' => ['title' => 'Notas e Posicionamento', 'intro' => 'Rankings, avaliações, notas MEC e destaques.', 'blocks' => [['title' => 'Nota máxima', 'content' => 'Inclua dados, gráficos simples e links externos.']]],
                'campus' => ['title' => 'Campus e Estrutura', 'intro' => 'Galeria, descrições e blocos de estrutura.', 'blocks' => [['title' => 'Laboratórios', 'content' => 'Adicione destaques dos ambientes.'], ['title' => 'Biblioteca', 'content' => 'Mantenha horários, acervo e serviços atualizados.']]],
            ],
            'nivelamento' => [
                'hero_title' => 'Cursos de Nivelamento',
                'hero_subtitle' => 'Fortaleça sua base acadêmica com cursos preparatórios de qualidade, instrutores especializados e certificação incluída.',
            ],
            'sobre' => [
                'title' => 'Sobre o UNIVAG EAD',
                'subtitle' => 'Educação de qualidade, acessível e inovadora para todo o Brasil.',
                'content_html' => '',
            ],
            'ava_guide' => [
                'enabled' => true,
                'title' => 'Como Acessar o AVA',
                'subtitle' => 'Siga os passos abaixo e comece sua jornada acadêmica com o pé direito.',
                'steps' => [
                    ['icon' => 'key-fill', 'title' => 'Ative seu login', 'description' => 'Acesse seu e-mail institucional e siga as instruções de ativação enviadas pela secretaria.', 'cta_label' => '', 'cta_url' => ''],
                    ['icon' => 'laptop-fill', 'title' => 'Acesse o AVA', 'description' => 'Entre na plataforma AVA com seu login e senha e explore seus cursos e materiais.', 'cta_label' => 'Acessar AVA', 'cta_url' => 'https://avaunivag.univagead.com.br/login/index.php'],
                    ['icon' => 'calendar3', 'title' => 'Conheça o Calendário', 'description' => 'Confira as datas de provas, trabalhos e eventos importantes do seu semestre.', 'cta_label' => 'Ver Calendário', 'cta_url' => '/calendar'],
                    ['icon' => 'headset', 'title' => 'Fale com seu Tutor', 'description' => 'Tire suas dúvidas com o tutor disponível no AVA ou pelo nosso atendimento.', 'cta_label' => 'Atendimento', 'cta_url' => '/contact'],
                ],
            ],
        ];
    }
}
