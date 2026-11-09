<x-layouts.admin :title="$title">
    <h1 class="admin-page-title">{{ $title }}</h1>
    <div class="admin-card">
        <p>Esta tela ainda não foi portada do CMS legado nesta fase da migração.</p>
        <p>Os dados já existem no novo banco (via <code>php artisan legacy:import</code>) — falta apenas a interface de administração, que segue o mesmo padrão das outras telas já prontas.</p>
    </div>
</x-layouts.admin>
