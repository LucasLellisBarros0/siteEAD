{{-- As abas são só do navegador (Alpine): trocar de aba não faz requisição ao servidor.
     $wire.$entangle('tab') (sem .live) apenas guarda a aba atual para o próximo envio. --}}
<div x-data="{ tab: $wire.$entangle('tab') }">
    <h1 class="admin-page-title">Conteúdo do Site</h1>
    @include('admin.partials.flash')

    <div class="admin-form-actions" style="margin-bottom:1rem">
        @foreach (\App\Livewire\Admin\SiteContentEditor::TABS as $key => $label)
            <button type="button" x-on:click="tab = '{{ $key }}'" class="admin-btn" x-bind:class="{ 'admin-btn--primary': tab === '{{ $key }}' }">{{ $label }}</button>
        @endforeach
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash--error">Há campos com erro — confira as abas. ({{ $errors->first() }})</div>
    @endif

    <form wire:submit="save">

        {{-- ════════════════ Identidade e banners ════════════════ --}}
        <div class="admin-tab-panel" x-show="tab === 'identity'" @if ($tab !== 'identity') style="display:none" @endif>
            <div class="admin-card admin-form">
                <h2>Identidade</h2>
                <div class="admin-field">
                    <label>Nome do site</label>
                    <input type="text" wire:model="content.site.site_name">
                    @error('content.site.site_name') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label>Texto do logo</label>
                    <input type="text" wire:model="content.site.logo_text">
                    @error('content.site.logo_text') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label>Texto da política de privacidade</label>
                    <input type="text" wire:model="content.site.privacy_text">
                </div>
                <div class="admin-field">
                    <label>Link da política de privacidade</label>
                    <input type="text" wire:model="content.site.privacy_url">
                </div>
                <div class="admin-field">
                    <label>Texto de copyright do rodapé <small style="opacity:.6">(vazio = não exibe)</small></label>
                    <input type="text" wire:model="content.site.copyright" placeholder="© 2026 UNIVAG — Centro Universitário de Várzea Grande">
                    @error('content.site.copyright') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="admin-card admin-form">
                <h2>Logos e favicon</h2>
                <p style="margin-top:0;opacity:.6;font-size:.85rem">Sem logo enviado, o site mostra o "Texto do logo". Os arquivos são salvos assim que escolhidos.</p>
                @foreach (['logo_nav', 'logo_footer', 'favicon'] as $key)
                    @include('livewire.admin.partials.named-upload', ['key' => $key])
                @endforeach
            </div>

            <div class="admin-card admin-form">
                <h2>Botão flutuante de WhatsApp</h2>
                <div class="admin-field">
                    <label><input type="checkbox" wire:model="content.site.whatsapp_button.enabled"> Exibir botão</label>
                </div>
                <div class="admin-field">
                    <label>Telefone (só dígitos, com DDI e DDD)</label>
                    <input type="text" wire:model="content.site.whatsapp_button.phone" placeholder="5565999998888">
                    @error('content.site.whatsapp_button.phone') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label>Ícone</label>
                    <x-admin.icon-picker model="content.site.whatsapp_button.icon" :prefix="false" />
                </div>
                <div class="admin-field">
                    <label>Cor</label>
                    <input type="color" wire:model="content.site.whatsapp_button.color">
                    @error('content.site.whatsapp_button.color') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="admin-card">
                <p>Os banners da home têm tela própria (arte desktop + mobile): <a href="{{ route('admin.banners.index') }}">Website EAD → Banners</a>.</p>
            </div>
        </div>

        {{-- ════════════════ Menus e rodapé ════════════════ --}}
        <div x-show="tab === 'menus'" @if ($tab !== 'menus') style="display:none" @endif>
            <div class="admin-card admin-form">
                <h2>Cabeçalho</h2>
                @include('livewire.admin.partials.link-list', ['path' => 'site.top_links', 'title' => 'Barra superior (telefones, links rápidos)', 'items' => $content['site']['top_links'] ?? [], 'withIcon' => true])
                @include('livewire.admin.partials.link-list', ['path' => 'site.main_menu', 'title' => 'Menu principal', 'items' => $content['site']['main_menu'] ?? []])
            </div>

            <div class="admin-card admin-form">
                <h2>Rodapé</h2>
                @include('livewire.admin.partials.link-list', ['path' => 'site.footer_ctas', 'title' => 'Botões de destaque do rodapé', 'items' => $content['site']['footer_ctas'] ?? []])

                <h3>Colunas de links</h3>
                @foreach ($content['site']['footer_columns'] ?? [] as $c => $column)
                    <fieldset wire:key="footer-col-{{ $c }}" style="border:1px solid #e5e7eb;border-radius:8px;padding:1rem;margin-bottom:1rem">
                        <legend>Coluna {{ $c + 1 }}</legend>
                        <div class="admin-field">
                            <label>Título da coluna</label>
                            <input type="text" wire:model="content.site.footer_columns.{{ $c }}.title">
                            @error("content.site.footer_columns.{$c}.title") <span class="admin-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="admin-field">
                            <label>Cor do título <small style="opacity:.6">(vazio = cor padrão)</small></label>
                            <input type="text" wire:model.blur="content.site.footer_columns.{{ $c }}.title_color" placeholder="#ffffff" style="width:110px">
                            @if (!empty($column['title_color']))<span style="display:inline-block;width:18px;height:18px;border-radius:4px;vertical-align:middle;background:{{ $column['title_color'] }}"></span>@endif
                            @error("content.site.footer_columns.{$c}.title_color") <span class="admin-field-error">{{ $message }}</span> @enderror
                        </div>
                        @include('livewire.admin.partials.link-list', ['path' => "site.footer_columns.{$c}.links", 'title' => 'Links', 'items' => $column['links'] ?? []])
                        <div class="admin-form-actions">
                            <button type="button" wire:click="moveRow('site.footer_columns', {{ $c }}, -1)" class="admin-btn admin-btn--sm" @disabled($loop->first)>←</button>
                            <button type="button" wire:click="moveRow('site.footer_columns', {{ $c }}, 1)" class="admin-btn admin-btn--sm" @disabled($loop->last)>→</button>
                            <button type="button" wire:click="removeRow('site.footer_columns', {{ $c }})" wire:confirm="Remover esta coluna e seus links?" class="admin-btn admin-btn--sm admin-btn--danger">Remover coluna</button>
                        </div>
                    </fieldset>
                @endforeach
                <button type="button" wire:click="addRow('site.footer_columns')" class="admin-btn admin-btn--sm">+ Adicionar coluna</button>

                <h3>Endereços (campi)</h3>
                <div style="display:flex;gap:16px;flex-wrap:wrap">
                    <div class="admin-field">
                        <label>Chamada "Como chegar" <small style="opacity:.6">(vazio = não exibe)</small></label>
                        <input type="text" wire:model="content.site.campus_cta_text" placeholder="Veja como chegar">
                    </div>
                    <div class="admin-field">
                        <label>Cor da chamada</label>
                        <input type="color" wire:model="content.site.campus_cta_color" style="width:48px;height:32px;padding:2px">
                        @error('content.site.campus_cta_color') <span class="admin-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>
                @foreach ($content['site']['addresses'] ?? [] as $a => $address)
                    <fieldset wire:key="address-{{ $a }}" style="border:1px solid #e5e7eb;border-radius:8px;padding:1rem;margin-bottom:1rem">
                        <div class="admin-field">
                            <label>Título</label>
                            <input type="text" wire:model="content.site.addresses.{{ $a }}.title">
                        </div>
                        <div class="admin-field">
                            <label>Descrição <small style="opacity:.6">(uma linha por parágrafo)</small></label>
                            <textarea wire:model="content.site.addresses.{{ $a }}.description" rows="3"></textarea>
                        </div>
                        <div class="admin-field">
                            <label>Link (ex.: Google Maps)</label>
                            <input type="text" wire:model="content.site.addresses.{{ $a }}.url">
                        </div>
                        <button type="button" wire:click="removeRow('site.addresses', {{ $a }})" class="admin-btn admin-btn--sm admin-btn--danger">Remover endereço</button>
                    </fieldset>
                @endforeach
                <button type="button" wire:click="addRow('site.addresses')" class="admin-btn admin-btn--sm">+ Adicionar endereço</button>
            </div>

            <div class="admin-card admin-form">
                <h2>QR Code e-MEC</h2>
                @include('livewire.admin.partials.named-upload', ['key' => 'emec_qr'])
                <div class="admin-form-grid">
                    <div class="admin-field">
                        <label>Legenda</label>
                        <input type="text" wire:model="content.site.emec_qr_label" placeholder="Consulta e-MEC">
                    </div>
                    <div class="admin-field">
                        <label>Link <small style="opacity:.6">(opcional — torna o QR clicável)</small></label>
                        <input type="text" wire:model="content.site.emec_qr_url" placeholder="https://emec.mec.gov.br/...">
                        @error('content.site.emec_qr_url') <span class="admin-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <div class="admin-card admin-form">
                <h2>Redes sociais</h2>
                <p style="margin-top:0;opacity:.6;font-size:.85rem">Links com URL vazia não aparecem no site. Ao trocar a rede, nome e cor padrão dela são aplicados.</p>
                <table class="admin-table">
                    <thead><tr><th>Rede</th><th>Cor</th><th>Nome</th><th>URL</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($content['site']['social_links'] ?? [] as $i => $soc)
                            <tr wire:key="social-{{ $i }}">
                                <td>
                                    <div style="display:flex;align-items:center;gap:6px">
                                        <i class="bi {{ $soc['icon'] ?? '' }}" style="font-size:1.2rem;color:{{ $soc['color'] ?? '#6b7280' }}"></i>
                                        <select wire:model.live="content.site.social_links.{{ $i }}.icon">
                                            @foreach (\App\Livewire\Admin\SiteContentEditor::SOCIAL_NETWORKS as $icon => [$name])
                                                <option value="{{ $icon }}">{{ $name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @error("content.site.social_links.{$i}.icon") <span class="admin-field-error">{{ $message }}</span> @enderror
                                </td>
                                <td><input type="color" wire:model.live="content.site.social_links.{{ $i }}.color" style="width:44px;height:30px;padding:2px"></td>
                                <td><input type="text" wire:model="content.site.social_links.{{ $i }}.label"></td>
                                <td><input type="text" wire:model="content.site.social_links.{{ $i }}.url" placeholder="https://instagram.com/univag">
                                    @error("content.site.social_links.{$i}.url") <span class="admin-field-error">{{ $message }}</span> @enderror</td>
                                <td style="white-space:nowrap">
                                    <button type="button" wire:click="moveRow('site.social_links', {{ $i }}, -1)" class="admin-btn admin-btn--sm" @disabled($loop->first)>↑</button>
                                    <button type="button" wire:click="moveRow('site.social_links', {{ $i }}, 1)" class="admin-btn admin-btn--sm" @disabled($loop->last)>↓</button>
                                    <button type="button" wire:click="removeRow('site.social_links', {{ $i }})" class="admin-btn admin-btn--sm admin-btn--danger">✕</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <button type="button" wire:click="addRow('site.social_links')" class="admin-btn admin-btn--sm">+ Adicionar rede</button>
            </div>
        </div>

        {{-- ════════════════ Seções da home ════════════════ --}}
        <div x-show="tab === 'sections'" @if ($tab !== 'sections') style="display:none" @endif>
            <div class="admin-card admin-form">
                <h2>Por que ser Univag</h2>
                <div class="admin-field">
                    <label>Título da seção</label>
                    <input type="text" wire:model="content.why_univag.title">
                </div>
                @foreach ($content['why_univag']['cards'] ?? [] as $i => $card)
                    <fieldset wire:key="why-{{ $i }}" style="border:1px solid #e5e7eb;border-radius:8px;padding:1rem;margin-bottom:1rem">
                        <legend>Card {{ $i + 1 }}</legend>
                        <div class="admin-field">
                            <label>Título</label>
                            <input type="text" wire:model="content.why_univag.cards.{{ $i }}.title">
                            @error("content.why_univag.cards.{$i}.title") <span class="admin-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="admin-field">
                            <label>Página interna (slug — abre /page/slug)</label>
                            <input type="text" wire:model="content.why_univag.cards.{{ $i }}.slug" placeholder="premios-e-selos">
                            @error("content.why_univag.cards.{$i}.slug") <span class="admin-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="admin-field">
                            <label>…ou link direto (opcional, tem prioridade)</label>
                            <input type="text" wire:model="content.why_univag.cards.{{ $i }}.url">
                        </div>
                        <div class="admin-field">
                            <label>Ícone</label>
                            <x-admin.icon-picker model="content.why_univag.cards.{{ $i }}.icon" />
                        </div>
                        @include('livewire.admin.partials.image-field', ['path' => "why_univag.cards.{$i}.image", 'label' => 'Imagem'])
                        <div class="admin-field">
                            <label>Filtro de cor sobre a imagem <small style="opacity:.6">(opcional — ex.: rgba(13,18,102,.6) ou #0d126699)</small></label>
                            <div style="display:flex;gap:8px;align-items:center">
                                <span style="width:28px;height:28px;border-radius:6px;border:1px solid #d1d5db;background:{{ $card['filter_color'] ?? 'transparent' }}"></span>
                                <input type="text" wire:model.blur="content.why_univag.cards.{{ $i }}.filter_color" placeholder="rgba(13,18,102,.6)" style="width:220px">
                            </div>
                            @error("content.why_univag.cards.{$i}.filter_color") <span class="admin-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="admin-form-actions">
                            <button type="button" wire:click="moveRow('why_univag.cards', {{ $i }}, -1)" class="admin-btn admin-btn--sm" @disabled($loop->first)>↑</button>
                            <button type="button" wire:click="moveRow('why_univag.cards', {{ $i }}, 1)" class="admin-btn admin-btn--sm" @disabled($loop->last)>↓</button>
                            <button type="button" wire:click="removeRow('why_univag.cards', {{ $i }})" class="admin-btn admin-btn--sm admin-btn--danger">Remover card</button>
                        </div>
                    </fieldset>
                @endforeach
                <button type="button" wire:click="addRow('why_univag.cards')" class="admin-btn admin-btn--sm">+ Adicionar card</button>
            </div>

            <div class="admin-card admin-form">
                <h2>Cursos</h2>
                <div class="admin-field">
                    <label>Título da seção</label>
                    <input type="text" wire:model="content.courses.title">
                </div>
                @foreach ($content['courses']['items'] ?? [] as $i => $course)
                    <fieldset wire:key="course-{{ $i }}" style="border:1px solid #e5e7eb;border-radius:8px;padding:1rem;margin-bottom:1rem">
                        <legend>Curso {{ $i + 1 }}</legend>
                        <div class="admin-field">
                            <label>Título</label>
                            <input type="text" wire:model="content.courses.items.{{ $i }}.title">
                            @error("content.courses.items.{$i}.title") <span class="admin-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="admin-field">
                            <label>Link</label>
                            <input type="text" wire:model="content.courses.items.{{ $i }}.url">
                        </div>
                        <div class="admin-field">
                            <label>Etiquetas (uma por linha)</label>
                            <textarea wire:model="content.courses.items.{{ $i }}.tags" rows="3"></textarea>
                        </div>
                        @include('livewire.admin.partials.image-field', ['path' => "courses.items.{$i}.image", 'label' => 'Imagem de fundo'])
                        <div class="admin-form-actions">
                            <button type="button" wire:click="moveRow('courses.items', {{ $i }}, -1)" class="admin-btn admin-btn--sm" @disabled($loop->first)>↑</button>
                            <button type="button" wire:click="moveRow('courses.items', {{ $i }}, 1)" class="admin-btn admin-btn--sm" @disabled($loop->last)>↓</button>
                            <button type="button" wire:click="removeRow('courses.items', {{ $i }})" class="admin-btn admin-btn--sm admin-btn--danger">Remover curso</button>
                        </div>
                    </fieldset>
                @endforeach
                <button type="button" wire:click="addRow('courses.items')" class="admin-btn admin-btn--sm">+ Adicionar curso</button>
            </div>

            <div class="admin-card admin-form">
                <h2>Bolsas e parcelamentos</h2>
                <div class="admin-field">
                    <label><input type="checkbox" wire:model="content.scholarships.enabled"> Exibir seção</label>
                </div>
                <div class="admin-field">
                    <label>Título da seção</label>
                    <input type="text" wire:model="content.scholarships.title">
                </div>
                @include('livewire.admin.partials.named-upload', ['key' => 'scholarships_cover'])
                <p style="opacity:.6;font-size:.85rem;margin:0 0 8px">A seção aparece quando está ativa e tem bolsas ou capa.</p>
                @include('livewire.admin.partials.link-list', ['path' => 'scholarships.items', 'title' => 'Bolsas', 'items' => $content['scholarships']['items'] ?? []])
            </div>

            <div class="admin-card admin-form">
                <h2>Conheça nossa estrutura</h2>
                <div class="admin-field">
                    <label>Título</label>
                    <input type="text" wire:model="content.structure.title">
                </div>
                <div class="admin-field">
                    <label>Botão — texto / link</label>
                    <input type="text" wire:model="content.structure.cta_label" placeholder="Texto">
                    <input type="text" wire:model="content.structure.cta_url" placeholder="Link">
                </div>
            </div>

            <div class="admin-card">
                <p><small>Modalidades e notícias da home vêm das telas <a href="{{ route('admin.modalities.index') }}">Modalidades</a> e
                    <a href="{{ route('admin.news.index') }}">Notícias</a>.</small></p>
            </div>
        </div>

        {{-- ════════════════ Avisos e código ════════════════ --}}
        <div x-show="tab === 'notices'" @if ($tab !== 'notices') style="display:none" @endif>
            <div class="admin-card admin-form">
                <h2>Aviso de cookies</h2>
                <div class="admin-field">
                    <label><input type="checkbox" wire:model="content.site.cookie_banner.enabled"> Exibir aviso de cookies</label>
                    <small style="opacity:.6">Aparece no rodapé da tela até o visitante clicar no botão (o aceite fica salvo no navegador).</small>
                </div>
                <div class="admin-field">
                    <label>Texto</label>
                    <textarea wire:model="content.site.cookie_banner.text" rows="3" placeholder="Usamos cookies para melhorar sua experiência..."></textarea>
                    @error('content.site.cookie_banner.text') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-form-grid admin-form-grid--3">
                    <div class="admin-field">
                        <label>Texto do botão</label>
                        <input type="text" wire:model="content.site.cookie_banner.button_text" placeholder="Prosseguir">
                    </div>
                    <div class="admin-field">
                        <label>Texto do link da política</label>
                        <input type="text" wire:model="content.site.cookie_banner.policy_text" placeholder="Política de Privacidade">
                    </div>
                    <div class="admin-field">
                        <label>URL da política <small style="opacity:.6">(sobrepõe o PDF)</small></label>
                        <input type="text" wire:model="content.site.cookie_banner.policy_url" placeholder="https://...">
                    </div>
                </div>
                @include('livewire.admin.partials.named-upload', ['key' => 'cookie_policy_pdf'])
            </div>

            @if ($canEditCode)
                <div class="admin-card admin-form">
                    <h2>Código personalizado <small style="opacity:.6;font-weight:400">— somente administradores</small></h2>
                    <p style="margin-top:0;font-size:.85rem;color:#92400e;background:#fef3c7;padding:8px 12px;border-radius:8px">
                        <i class="bi bi-exclamation-triangle-fill"></i> Este código roda em todas as páginas do site. Cole só códigos de fontes confiáveis.
                        Ele é salvo pelo botão abaixo, separado do "Salvar tudo".
                    </p>
                    <div class="admin-field">
                        <label>HTML no &lt;head&gt; <small style="opacity:.6">(Google Analytics, GTM, Pixel, meta tags…)</small></label>
                        <textarea wire:model="customHead" rows="6" style="font-family:monospace;font-size:.8rem" spellcheck="false"></textarea>
                    </div>
                    <div class="admin-field">
                        <label>HTML antes do &lt;/body&gt; <small style="opacity:.6">(VLibras, chatbots, scripts…)</small></label>
                        <textarea wire:model="customBody" rows="6" style="font-family:monospace;font-size:.8rem" spellcheck="false"></textarea>
                    </div>
                    <div class="admin-field">
                        <label>CSS / SCSS personalizado <small style="opacity:.6">(compilado e carregado depois do CSS do site)</small></label>
                        <textarea wire:model="customScss" rows="10" style="font-family:monospace;font-size:.8rem" spellcheck="false" placeholder="$marca: #0d1266;&#10;.footer h3 { color: $marca; }"></textarea>
                        @error('customScss') <span class="admin-field-error">{{ $message }}</span> @enderror
                    </div>
                    <button type="button" wire:click="saveCode" class="admin-btn admin-btn--primary" wire:loading.attr="disabled"><i class="bi bi-code-slash"></i> Salvar código personalizado</button>
                </div>
            @endif
        </div>

        <span wire:dirty class="fab-save-dirty-hint"><small>Alterações não salvas</small></span>
        <x-admin.fab-save label="Salvar tudo" />
    </form>
</div>
