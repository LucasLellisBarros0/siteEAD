<script setup lang="ts">
import { useTitle } from '@/composables/page'

useTitle('Página não encontrada')
</script>

<template>
  <div class="page">
    <div class="container" style="padding-top:96px;padding-bottom:96px;text-align:center">
      <h1 class="section__title">Página não encontrada</h1>
      <p style="margin:0 0 24px;opacity:.7">O endereço que você acessou não existe ou foi removido.</p>
      <RouterLink to="/" class="btn">Voltar para o início</RouterLink>
    </div>
  </div>
</template>
