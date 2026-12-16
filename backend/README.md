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
