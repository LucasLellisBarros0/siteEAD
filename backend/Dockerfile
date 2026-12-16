FROM mcr.microsoft.com/dotnet/sdk:9.0 AS build
WORKDIR /src
COPY src/Univag.Api/Univag.Api.csproj src/Univag.Api/
RUN dotnet restore src/Univag.Api/Univag.Api.csproj
COPY src/ src/
RUN dotnet publish src/Univag.Api/Univag.Api.csproj -c Release -o /out --no-restore

FROM mcr.microsoft.com/dotnet/aspnet:9.0
WORKDIR /app
# curl só para o healthcheck do compose.
RUN apt-get update && apt-get install -y --no-install-recommends curl && rm -rf /var/lib/apt/lists/* \
    && mkdir -p /data/storage /data/zoom && chown -R app:app /data
COPY --from=build /out .
ENV ASPNETCORE_URLS=http://+:8080 \
    Storage__Root=/data/storage
EXPOSE 8080
USER app
ENTRYPOINT ["dotnet", "Univag.Api.dll"]
