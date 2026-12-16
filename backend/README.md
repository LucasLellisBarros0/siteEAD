# Univag EAD — backend .NET

API ASP.NET Core 9 sobre o mesmo MySQL do Laravel (tabelas em snake_case).

## Rodar
    cd backend
    export Jwt__Key="<32+ caracteres>"
    export ConnectionStrings__Default="Server=localhost;Database=univag;User=univag;Password=..."
    export Storage__Root="/caminho/para/storage/app/public"   # uploads servidos em /storage
    dotnet run --project src/Univag.Api

## Testes
    dotnet test

## Endpoints públicos (GET /api/...)
site, home, news/{id}, calendar, faq, manuals, nivelamento, sobre, ava-guide, pages/{slug},
contact (GET/POST), `/custom-style`; auth: POST /api/auth/login, GET /api/auth/me.

## Docker (stack completa .NET + Vue)
    cp .env.dotnet.example .env.dotnet   # preencha DB_PASSWORD e JWT_KEY (e, em instalação nova, DB_AUTOCREATE=true + SEED_ADMIN_*)
    docker compose -f docker-compose.dotnet.yml --env-file .env.dotnet up -d --build

- Banco já migrado pelo Laravel: `DB_AUTOCREATE=false`; as tabelas são as mesmas. Aponte `DB_HOST` para ele e `STORAGE_DIR` para o `storage/app/public` do Laravel.
- Senhas: aceita Argon2id e bcrypt do Laravel; grava Argon2id (m=65536, t=4, p=2) e regrava hashes antigos no login.
- Progresso de lote/importação do Zoom fica em memória: use uma única instância da API.
