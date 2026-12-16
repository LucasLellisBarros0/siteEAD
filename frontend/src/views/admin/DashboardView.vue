<script setup lang="ts">
import { get } from '@/api/client'
import { useResource, useTitle } from '@/composables/page'

useTitle('Painel · Admin')
const { data } = useResource(() => get<{ cards: { key: string; label: string; value: number; route: string }[] }>('/api/admin/dashboard'))
</script>

<template>
  <h1>Painel</h1>
  <div class="adm-cards">
    <RouterLink v-for="c in data?.cards" :key="c.key" class="adm-stat" :to="c.route">
      <b>{{ c.value }}</b>{{ c.label }}
    </RouterLink>
  </div>
</template>
