<script setup lang="ts">
import { computed } from 'vue'
import { get } from '@/api/client'
import { loadStatusColors, statusStyle } from '@/admin/materials'
import { useResource, useTitle } from '@/composables/page'

useTitle('Painel de produção · Materiais · Admin')

interface Row { id: number; name: string; disciplines: number; contents: number; done: number; byStatus: Record<string, number> }
interface Dash { totals: { courses: number; disciplines: number; contents: number; done: number; byStatus: Record<string, number> }; courses: Row[] }
const { data, loading } = useResource(async () => { await loadStatusColors(); return get<Dash>('/api/admin/materials/dashboard') })

const pct = (r: { contents: number; done: number }) => (r.contents ? Math.round((r.done / r.contents) * 100) : 0)
const statuses = computed(() => Object.entries(data.value?.totals.byStatus ?? {}).sort((a, b) => b[1] - a[1]))
</script>

<template>
  <div class="adm-row">
    <h1>Painel de produção</h1>
    <RouterLink class="adm-btn primary" to="/admin/materials/contents">Ver conteúdos</RouterLink>
  </div>
  <p v-if="loading">Carregando…</p>
  <template v-else-if="data">
    <div class="adm-cards">
      <div class="adm-stat"><b>{{ data.totals.courses }}</b>Cursos</div>
      <div class="adm-stat"><b>{{ data.totals.disciplines }}</b>Disciplinas</div>
      <div class="adm-stat"><b>{{ data.totals.contents }}</b>Conteúdos</div>
      <div class="adm-stat"><b>{{ pct({ contents: data.totals.contents, done: data.totals.done }) }}%</b>Concluídos ({{ data.totals.done }})</div>
    </div>

    <h2>Por situação</h2>
    <div class="adm-card mat-chips">
      <RouterLink v-for="[s, n] in statuses" :key="s" class="mat-chip st" :style="statusStyle(s)" :to="{ path: '/admin/materials/contents', query: { status: s } }">{{ s }} · {{ n }}</RouterLink>
    </div>

    <h2>Por curso</h2>
    <table>
      <thead><tr><th>Curso</th><th>Disciplinas</th><th>Conteúdos</th><th>Andamento</th><th>Situação</th></tr></thead>
      <tbody>
        <tr v-for="c in data.courses" :key="c.id">
          <td><RouterLink :to="{ path: '/admin/materials/contents', query: { courseId: c.id } }">{{ c.name }}</RouterLink></td>
          <td>{{ c.disciplines }}</td>
          <td>{{ c.contents }}</td>
          <td class="mat-progress-cell">
            <div class="mat-progress"><span :style="{ width: pct(c) + '%' }" /></div>
            {{ pct(c) }}% · {{ c.done }}/{{ c.contents }}
          </td>
          <td>
            <span v-for="(n, s) in c.byStatus" :key="s" class="mat-chip sm st" :style="statusStyle(String(s))">{{ s }} · {{ n }}</span>
          </td>
        </tr>
      </tbody>
    </table>
  </template>
</template>
