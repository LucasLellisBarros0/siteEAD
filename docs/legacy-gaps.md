# Regras do CMS legado × app migrado

Levantamento feito em 2026-11-04, comparando `legacy-univag-cms/` com o app Laravel.
Status: ✅ corrigido · ⬜ pendente. Severidade: **A** = alta, **M** = média, **B** = baixa.

## ✅ Já corrigido (2026-11-04)

- ✅ **A** Sidebar em 2 níveis: Dashboard · Website EAD (grupo) · Usuários · Zoom (grupo) · Configurações. O grupo abre quando contém a página atual, e os itens restritos somem para o editor.
- ✅ **A** Banners com tela própria (`/admin/banners`):
  - arte **desktop** obrigatória, 1920×600 (> 768px), e arte **mobile** opcional, 1080×1350 (≤ 768px);
  - sem a arte mobile, a desktop vale para todos os dispositivos;
  - listagem com preview das duas artes, contadores, botão ativar/desativar, ordem editável na própria lista e exclusão;
  - formulário com preview antes de salvar e opção de remover a arte mobile;
  - os botões só aparecem com texto **e** link preenchidos;
  - na home, a arte mobile vai num `<picture>`.
- ✅ **A** `legacy:import` passou a copiar a pasta `media/` do CMS antigo (banners, imagens de páginas) e a reescrever os caminhos. Novo parâmetro `--media-path`.
- ✅ **A** Usuário inativo não consegue logar, e a sessão de quem é desativado depois do login é derrubada.
- ✅ **A** Removido o "lembrar-me" forçado. A sessão expira em `SESSION_LIFETIME`.
- ✅ **M** Rate limit do login: 5 erros em 15 min bloqueiam por usuário **ou** por IP, como no legado.
- ✅ **A** A auditoria volta a gravar usuário, IP e user-agent (o listener deixou de ir para a fila). Também passam a ser gravados o `logout` e o `password_reset`.
- ✅ **A** Último admin ativo protegido. Ninguém pode rebaixar ou desativar a si mesmo.
- ✅ **M** Usuários: e-mail obrigatório na criação, duplicado gera mensagem amigável, e confirmação de senha.
- ✅ **A** O edital do nivelamento só aceita PDF de até 5 MB, e os campos de arquivo exigem tipo declarado (evita XSS). O certificado voltou a ser imagem.
- ✅ **A** ResourceManager:
  - Ordem e Autor vazios davam erro de SQL;
  - registros novos nasciam inativos;
  - a ordem padrão agora é o total de registros;
  - as datas apareciam vazias na edição.
- ✅ **A** O "Conteúdo do Site" não mexe mais nos banners. Antes ele exigia um título que os banners do legado não têm.

- ✅ **M** Bootstrap Icons servido localmente (`public/vendor/bootstrap-icons`, sem CDN) e o seletor de ícones do legado de volta:
  - lista curada como padrão e busca nos 2050 ícones;
  - aplicado na barra superior, nos cards do "Por que Univag", no botão do WhatsApp e nos passos do AVA;
  - o site renderiza os ícones `bi-*` e continua aceitando os ícones de texto antigos.

## ⬜ Pendente

### Telas que não existiam no novo app (✅ item 1, feito em 2026-11-04)
- ✅ **A** **Páginas** (`/admin/pages`):
  - CRUD com editor rico TinyMCE 7 em pt-BR, com upload de imagem/PDF de até 10 MB (sem SVG, por segurança);
  - slug `[a-z0-9-]` gerado a partir do título; renomear o slug move a página, e um slug já usado é recusado;
  - navbar e footer opcionais e cor de fundo;
  - páginas no formato antigo (introdução + blocos) são convertidas para HTML ao abrir no editor.
- ✅ **A** **Sobre** (`/admin/sobre`):
  - título (respeita quebras de linha), subtítulo e conteúdo rico;
  - imagem de fundo do hero;
  - até 10 slides, reaproveitando o espaço livre;
  - na página pública: hero em tela cheia, painel fixo, slideshow de 5 s com fallback para a imagem do hero e depois para um gradiente, e navbar que fica sólida ao rolar.
- ✅ **A** **Como acessar o AVA** (`/admin/ava-guide`):
  - página ativa/inativa, título e subtítulo;
  - passos numerados com imagem/GIF (chave estável `img_key`), botão opcional (aparece com texto **e** URL, abre em nova aba) e reordenação.
- ✅ **A** **Nivelamento**: título e subtítulo do topo da página, no bloco de configurações da própria tela.
- ✅ **A** **Atendimento**:
  - formulário ligado/desligado, título, subtítulo e e-mails destinatários (validados, um por linha; vazio usa o `.env`);
  - Tutoria ligada/desligada e rótulo do botão (também na tela de Tutores).
  - A seção pública de Tutoria em si fica no item 4.
- ✅ **M** Título da seção de Notícias, no bloco de configurações da tela de Notícias.

### Conteúdo do Site (✅ item 2, feito em 2026-11-04)
- ✅ **A** Logo do header, logo do footer e favicon: upload e remoção. SVG é aceito, mas recusado se tiver script, eventos ou links externos, e o nginx serve SVGs do storage com uma CSP que bloqueia script.
- ✅ **A** QR Code e-MEC: imagem, legenda e link opcional. O bloco aparece no rodapé só se houver imagem.
- ✅ **A** Imagens `why_img_N`/`course_img_N`: o `legacy:import` passa cada uma para a URL de imagem do card correspondente.
- ✅ **A** Capa das Bolsas: a seção aparece se estiver ativa e tiver itens **ou** capa; sem capa, usa o layout `--full`.
- ✅ **A** Redes sociais:
  - 7 redes; ao escolher a rede, o nome e a cor padrão dela são aplicados;
  - URL vazia oculta a rede.
- ✅ **A** Aviso de cookies:
  - texto, botão, texto do link e URL;
  - PDF da política, usado só quando a URL está vazia;
  - aceite gravado em localStorage.
- ✅ **A** HTML no `<head>`/`</body>` e SCSS compilado em `/custom-style`:
  - usa o scssphp do legado, copiado para `lib/`;
  - **restrito ao papel admin**, porque o código roda em todas as páginas;
  - o import traz `data/custom-*.html` e `custom.scss`.
- ✅ **M** Copyright editável (vazio = não exibe), cor do título das colunas do rodapé, chamada "Como chegar" dos campi com texto e cor, ícone dos top links.
- ✅ **M** Filtro de cor por card do "Por que Univag"; ícone do WhatsApp; a cor do WhatsApp volta a `#25D366` se for inválida.
- ✅ **B** Colunas sem título, links sem texto e linhas em branco são descartados ao salvar, em vez de bloquear o salvamento.

### Notícias (✅ item 5, feito em 2026-11-05)
- ✅ **A** Só uma notícia em destaque:
  - marcar uma (na lista, botão ⭐, ou no formulário) desmarca as outras;
  - a regra é genérica no ResourceManager (`'exclusive' => true`).
- ✅ **A** Editor rico (TinyMCE) no conteúdo. Novo tipo de campo `rich` no ResourceManager.
- ✅ **M** Home:
  - ordem pública por "Ordem" e depois data, sem limite (o app migrado tinha `LIMIT 8`);
  - carrossel com setas acima de 4 notícias regulares;
  - fundo animado no destaque (`news-featured__bg`).
- ✅ **M** Formulário com data padrão = hoje e ordem padrão = quantidade de notícias.
- ✅ **M** Lista do admin:
  - destaque primeiro, depois ordem e data;
  - miniatura e colunas Data, Ordem e **Tipo** (estrela);
  - ativar/desativar.
- ✅ **M** Diferença em relação ao legado: o legado gravava o "conteúdo da notícia (página completa)", mas nunca o exibia, e os cards sem link apontavam para `#`. Agora:
  - **link externo** preenchido → o card abre o link (sites externos em nova aba);
  - vazio, mas com conteúdo → abre `/noticias/{id}`;
  - sem nenhum dos dois → o card não é clicável.
- ✅ **B** O link externo só aceita `https://…`, `/caminho` ou `#`, o que bloqueia `javascript:`.

### Calendário (✅ item 3, feito em 2026-11-04 — tela própria `/admin/calendar`)
- ✅ **A** CRUD de categorias com cor:
  - slug `cat_{id}`, com unicidade garantida contra slugs importados;
  - as categorias padrão do legado são semeadas quando a tabela está vazia;
  - excluir uma categoria joga os eventos dela para "Outros".
- ✅ **A** Página pública portada do legado:
  - agrupada por mês em pt-BR, com cor e nome da categoria ("Outros" como fallback);
  - "Próximos eventos" (60 dias, até 5);
  - spotlight focado no próximo evento a partir de hoje;
  - "Adicionar ao Google Agenda";
  - filtro por categoria e layout de impressão.
- ✅ **M** PDF do calendário: upload, visualização e remoção. **Diferença:** no legado o PDF enviado nunca aparecia no site; agora o botão baixa o PDF quando existe e só imprime a página quando não existe.
- ✅ **M** "Apagar todos os eventos" com confirmação dupla.
- ✅ **B** Lista do admin agrupada por mês, com legenda, "até dd/mm/aaaa" e ativar/desativar rápido.
- ✅ **B** Data final não pode ser anterior à inicial. Essa regra é nova; o legado não validava.
- Segurança: o spotlight do legado inseria o título no HTML sem escapar (XSS); agora escapa.

### FAQ (✅ item 3, feito em 2026-11-04 — tela própria `/admin/faq`)
- ✅ **A** CRUD de categorias:
  - slug `faq_{id}` e categorias padrão semeadas, então o FAQ não fica mais vazio numa instalação nova;
  - **diferença:** perguntas de categoria excluída vão para "Outros", em vez de sumirem do site.
- ✅ **M** Quebras de linha na resposta; abas por categoria (quando há mais de uma) e busca instantânea, como no legado.
- ✅ **B** Admin ordenado por categoria e depois por ordem, com trecho da resposta, ativar/desativar rápido e nova pergunta já ativa e no fim da lista.

### Atendimento / Contato e Tutores (✅ item 4, feito em 2026-11-04)
- ✅ **A** Formulário:
  - campos nome\*, sobrenome, e-mail\*, matrícula, assunto\* e mensagem\*;
  - e-mail com o assunto "Atendimento: {assunto}", Reply-To do visitante e o layout HTML do legado.
  - **Novo:** limite de 5 envios por IP a cada 10 min (o legado não tinha).
- ✅ **A** Telefones, WhatsApp e e-mails:
  - gravados como lista, e os dados importados do legado (JSON) são lidos corretamente;
  - no site viram links `tel:`, `wa.me` e `mailto:`.
  - **Correção:** o legado gerava `tel:+6536886000` para "(65) 3688-6000"; agora números com DDD ganham +55, 0800 fica como está e números escritos com "+" mantêm o DDI deles. O WhatsApp segue a mesma regra.
- ✅ **A** Painel de detalhes do card:
  - horário, telefones, WhatsApp, e-mails, endereço, foto do local e Google Maps;
  - layout de 1, 2 ou 3 colunas;
  - clicar de novo no card fecha o painel.
- ✅ **A** Card "abre a Tutoria" (`show_tutors`) e seção pública de tutores:
  - foto ou iniciais, horário, e-mail, tags de cursos e modalidades, botão "Chat AVA";
  - filtro pelas tags;
  - liga/desliga e rótulo do botão nas configurações.
- ✅ **M** Ícone e cor por seção do card (`icon_config`, com os padrões do legado), usando o seletor de ícones.
- ✅ **M** Remover a imagem do card e a foto do local. Isso vale agora para todos os campos de arquivo `removable` do ResourceManager.
- ✅ **B** Ajuda do Google Maps. O campo aceita o `<iframe>` inteiro e guarda só o `src`, e **só aceita URLs do Google Maps** (antes, qualquer página podia ser incorporada).
- ✅ **M** ResourceManager:
  - miniatura e status na lista;
  - ativar/desativar rápido;
  - prévia da imagem atual e da nova;
  - o arquivo antigo é apagado ao substituir, remover ou excluir;
  - textos de ajuda e regras de validação por campo;
  - tutores com validação de e-mail e URL.

### Nivelamento (✅ feito em 2026-11-05)
- ✅ **A** Ementa em rich text (TinyMCE, igual ao legado). A página renderiza o HTML importado; texto puro antigo mantém as quebras de linha, escapado.
- ✅ **A** Página pública no layout do legado:
  - abas por curso no topo (2+ cursos) e capa do primeiro curso como fundo;
  - carga horária, período de inscrição e início das aulas (badges de data);
  - certificado (imagem com efeito tilt; `vanilla-tilt` servido localmente em `public/vendor`);
  - instrutor com foto e mailto ("A definir" sem nome);
  - "Acessar Edital" / "Edital em breve";
  - "Fazer Inscrição" desabilitado sem link;
  - ementa recolhível ("Conteúdo Programático").
- ✅ **M** Remover capa, foto, edital e certificado; o arquivo antigo é apagado ao substituir, remover ou excluir.
- ✅ **M** (novo) Link de inscrição só aceita http(s) e o e-mail do instrutor é validado.

### Usuários / Admin geral (✅ item 6, feito em 2026-11-05)
- ✅ **M** Foto de perfil e tema ficam na nova tela **Meu perfil** (`/admin/profile`), aberta para todos os usuários.
  - Por quê: no legado isso ficava na tela de Usuários, que agora é só do admin, e o editor ficaria sem acesso.
  - Para abrir, clique na foto ou no nome no topo.
- ✅ **M** Foto:
  - até 2 MB, JPG/PNG/WebP/GIF;
  - aparece no topo do painel e na lista de usuários;
  - trocar a foto apaga a antiga, e quem está sem foto aparece com a inicial do nome.
- ✅ **M** Tema por usuário:
  - cor 1, cor 2 e ângulo do gradiente, com pré-visualização, aplicados no topo e no cabeçalho das tabelas;
  - fonte da lista do legado, carregada do Google Fonts;
  - "Restaurar padrão".
- ✅ **M** Novo: o próprio usuário troca a senha em Meu perfil, informando a senha atual.
- ✅ **M** Headers de segurança, aplicados a todas as respostas (`App\Http\Middleware\SecurityHeaders`, `config/security.php`):
  - X-Frame-Options DENY, nosniff, Referrer-Policy, Permissions-Policy e HSTS em HTTPS;
  - CSP com as mesmas origens do legado, mais `'unsafe-eval'` (exigido pelo Alpine/Livewire) e `frame-src https:` (vídeos dos manuais).
  - Scripts colados no "HTML no head" que venham de outros domínios (Google Tag Manager, por exemplo) precisam desses domínios em `CSP_EXTRA_SCRIPT_SRC`. `CSP_REPORT_ONLY=true` só registra as violações, sem bloquear.
  - O nginx deixou de duplicar esses headers e voltou a enviar `nosniff` nos arquivos estáticos.
- ✅ **M** Trusted proxies (`TRUSTED_PROXIES`):
  - o padrão é não confiar em nenhum, porque o nginx fala direto com o php-fpm e o IP já é o do visitante;
  - "*" permitiria falsificar o `X-Forwarded-For` e driblar o rate limit do login.
- ✅ **B** Dashboard:
  - os contadores do legado (total de banners, banners ativos, notícias, páginas internas), mais os outros;
  - cada cartão leva à sua tela; o de Usuários some para o editor.
- ✅ **B** Login: mostrar/ocultar senha e o botão "Voltar ao site".
- ✅ Só o admin gerencia usuários, por decisão confirmada pelo usuário em 2026-11-04.
- ✅ **Bug corrigido:** o mapa `pages` era mesclado com as páginas de exemplo, então uma página padrão excluída voltava. Agora ele é substituído inteiro, como as listas.

### Fase 7: ensaio de importação (2026-11-05)
- ✅ Backup do legado de 28/07/2026 restaurado num MySQL temporário e importado com `legacy:import`, sem erros. Também foram importadas as 579 reuniões Zoom, lidas sem gravar nada em `zoom_adm`.
- ✅ Todas as páginas públicas e as 22 telas do admin abrem, sem imagens quebradas.
- ✅ Testado no Chrome, sem erros de console nem de CSP:
  - TinyMCE, seletor de ícones e calendário;
  - painel de atendimento com os mapas;
  - prévia do tema do perfil;
  - ementa e efeito tilt do nivelamento.
- ✅ Corrigido: o formato de URL do legado `/page?slug=x` agora redireciona com 301, e o import reescreve esses links.
- ⬜ Importar o dump atual de produção de `univag_cms` (o banco não está acessível nesta máquina).
- ⬜ Commit.
