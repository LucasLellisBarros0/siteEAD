# UNIVAG EAD — CMS + Zoom (Laravel + Livewire)

Site institucional e painel administrativo da UNIVAG EAD, com o módulo de
criação/gestão em massa de reuniões Zoom (antigo projeto "zoom adm")
integrado ao mesmo aplicativo. Reescrito em Laravel 13 + Livewire 3 a partir
de duas bases separadas (CMS PHP sob medida + app Flask em Python).

## Rodando localmente (Docker)

```bash
cp .env.example .env
# edite .env: ZOOM_ACCOUNT_ID/CLIENT_ID/CLIENT_SECRET, CONTACT_FORM_TO_ADDRESS, etc.

docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
```

- Site: http://localhost:8080
- Admin: http://localhost:8080/admin/login
- phpMyAdmin: http://localhost:8081
- MySQL exposto em `localhost:3307` (3306 costuma estar ocupado pelo MySQL do
  antigo projeto "zoom adm" — ver `docker-compose.dev.yml`)

O `entrypoint.sh` do container `app` roda `migrate --force` automaticamente a
cada boot. Nada é apagado — é seguro reiniciar os containers quantas vezes
for preciso.

## Importando os dados das bases legadas (uma vez, na virada)

Aponte `LEGACY_DB_*`/`LEGACY_ZOOM_DB_*` no `.env` para os bancos MySQL
**atuais** do CMS antigo (`univag_cms`) e do "zoom adm" (`zoom_adm`), depois:

```bash
docker compose exec app php artisan legacy:import
```

É idempotente — pode rodar de novo sem duplicar nada. BLOBs de imagem/PDF são
extraídos para `storage/app/public/...`; o resto dos dados vai para o schema
novo com upsert por chave natural (ou id legado, quando a tabela não tem
chave natural própria).

## Ícones (Bootstrap Icons, servidos localmente)

O site e o admin usam [Bootstrap Icons](https://icons.getbootstrap.com) servidos de
`public/vendor/bootstrap-icons/`, e não de um CDN. Os arquivos ficam versionados no
git, então o servidor e a imagem Docker não precisam de Node. Para atualizar a versão:

```bash
# rede com acesso ao registro do npm:
npm install bootstrap-icons@<versão> --save && npm run icons:publish
# rede que bloqueia o npm (caso da UNIVAG) — baixa do espelho jsDelivr:
node scripts/fetch-icons.mjs <versão>
```

Os dois geram CSS, fontes e `icons.json` (o catálogo do seletor) em
`public/vendor/bootstrap-icons/`. Atualize também a versão em `package.json`.

No admin, os campos de ícone usam `<x-admin.icon-picker model="..." />`, que abre
um seletor com busca. Por padrão mostra a lista curada do legado; a busca cobre o
catálogo inteiro. O valor é gravado como `bi-nome`, ou só `nome` com `:prefix="false"`.

## Arquitetura (resumo — ver histórico de commits para o plano completo)

- `app/Models` — Eloquent, um por tabela.
- `app/Domain/{Cms,Zoom,Shared}` — regra de negócio: repositórios (interface +
  implementação Eloquent, DIP), services, actions, jobs, eventos de auditoria.
  Bindings em `app/Providers/DomainServiceProvider.php`.
- `app/Livewire/{Admin,Public}` — um componente por tela. `Admin\ResourceManager`
  é genérico e cobre as telas de CRUD "tabela simples" (ver
  `config/admin_resources.php`) em vez de um componente por recurso.
- `database/migrations` — schema único (CMS + módulo Zoom). O `init.sql` do
  CMS antigo fica arquivado em `database/legacy/` só como referência.
- `legacy-univag-cms/` — código-fonte do CMS PHP anterior, mantido **somente
  como referência** para portar telas que ainda faltam (ver abaixo). Não faz
  parte do app em execução.

## Status da migração

Todas as telas do CMS legado foram portadas: home/identidade/banners, menus e
rodapé, seções da home (por que Univag, cursos, bolsas, estrutura), manuais
(categorias + manuais + vídeos + banner da página), modalidades, notícias,
calendário, FAQ, contato, nivelamento, tutores, usuários, configurações
(troca de senha + informações do servidor), backup/restore e o módulo Zoom.

### Backup / restore (`/admin/backup`, só papel `admin`)

- Formato 2.x: `manifest.json` + `tables/<tabela>.json` + `_files/public/...`
  (tudo que está no disco `public`). Ver `App\Domain\Cms\Services\BackupService`.
- O restore substitui o conteúdo das tabelas presentes no ZIP dentro de uma
  transação; usuários só são restaurados se a opção for marcada.
- Backups do CMS antigo (formato 1.x, com BLOBs) **não** são aceitos — para
  trazer dados do sistema antigo use `php artisan legacy:import`.

### Pendências conhecidas

- O `phpinfo()` completo que existia em Configurações foi removido de propósito
  (expunha caminhos/variáveis de ambiente a qualquer editor).
- `/admin/manual-videos` (CRUD genérico) continua existindo, mas os vídeos
  agora também são editados direto na tela de Manuais.
