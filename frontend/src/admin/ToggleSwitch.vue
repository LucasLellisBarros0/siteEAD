<script setup lang="ts">
/** Botão liga/desliga (toggle switch). Mantém um checkbox nativo por baixo (teclado e leitor de tela: role="switch"). */
const model = defineModel<boolean>({ default: false })
</script>

<template>
  <label class="adm-switch">
    <input v-model="model" type="checkbox" role="switch" />
    <span class="adm-switch-track" aria-hidden="true" />
    <span class="adm-switch-label"><slot /></span>
  </label>
</template>
