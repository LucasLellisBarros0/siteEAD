FROM mcr.microsoft.com/dotnet/sdk:9.0 AS build
WORKDIR /src
COPY src/Univag.Api/Univag.Api.csproj src/Univag.Api/
RUN dotnet restore src/Univag.Api/Univag.Api.csproj
COPY src/ src/
RUN dotnet publish src/Univag.Api/Univag.Api.csproj -c Release -o /out --no-restore

FROM mcr.microsoft.com/dotnet/aspnet:9.0
WORKDIR /app
COPY --from=build /out .
ENV ASPNETCORE_URLS=http://+:8080
EXPOSE 8080
ENTRYPOINT ["dotnet", "Univag.Api.dll"]
