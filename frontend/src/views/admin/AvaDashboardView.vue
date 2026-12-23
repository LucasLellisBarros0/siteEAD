<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { get } from '@/api/client'
import { loadAvaMeta, optStyle, type AvaMeta } from '@/admin/ava'
import { useResource, useTitle } from '@/composables/page'

useTitle('Painel · Montagem AVA · Admin')

interface Agg { total: number; done: number; byStatus: Record<string, number> }
interface Dash {
  term: { id: number; name: string } | null
  totals: { offerings: number; done: number; linkPending: number; hidden: number; byStatus: Record<string, number> }
  phases: { phase: number; agg: Agg }[]
  courses: { id: number; code: string | null; name: string; area: string | null; p1: Agg; p2: Agg }[]
}
const meta = ref<AvaMeta | null>(null)
const termId = ref('')
const { data, loading, reload } = useResource(async () => {
  meta.value ??= await loadAvaMeta()
  return get<Dash>(`/api/admin/ava/dashboard${termId.value ? `?termId=${termId.value}` : ''}`)
})
watch(termId, () => reload())

const pct = (a: { total: number; done: number }) => (a.total ? Math.round((a.done / a.total) * 100) : 0)
const statuses = computed(() => Object.entries(data.value?.totals.byStatus ?? {}).sort((a, b) => b[1] - a[1]))
const link = (extra: Record<string, string | number>) => ({ path: '/admin/ava/offerings', query: { termId: String(data.value?.term?.id ?? ''), ...extra } })
</script>

<template>
  <div class="adm-row">
    <h1>Painel · Montagem AVA</h1>
    <div class="adm-actions">
      <select v-model="termId" class="adm-input" aria-label="Período">
        <option value="">Período mais recente</option>
        <option v-for="t in meta?.terms" :key="t.id" :value="String(t.id)">{{ t.name }}</option>
      </select>
      <RouterLink class="adm-btn primary" :to="link({})">Ver ofertas</RouterLink>
    </div>
  </div>
  <p v-if="loading">Carregando…</p>
  <p v-else-if="!data?.term">Nenhum período cadastrado ainda. Cadastre em “Períodos” ou importe a planilha.</p>
  <template v-else>
    <div class="adm-cards">
      <div class="adm-stat"><b>{{ data.term.name }}</b>Período</div>
      <div class="adm-stat"><b>{{ data.totals.offerings }}</b>Ofertas</div>
      <div class="adm-stat"><b>{{ pct({ total: data.totals.offerings, done: data.totals.done }) }}%</b>Prontas ({{ data.totals.done }})</div>
      <div class="adm-stat"><b>{{ data.totals.linkPending }}</b>Links a enviar</div>
      <div class="adm-stat"><b>{{ data.totals.hidden }}</b>Ocultas</div>
    </div>

    <h2>Por fase</h2>
    <div class="adm-cards">
      <div v-for="p in data.phases" :key="p.phase" class="adm-stat">
        <b>{{ pct(p.agg) }}%</b>{{ p.phase }}ª fase · {{ p.agg.done }}/{{ p.agg.total }}
        <div class="mat-progress"><span :style="{ width: pct(p.agg) + '%' }" /></div>
      </div>
    </div>

    <h2>Por situação</h2>
    <div class="adm-card mat-chips">
      <RouterLink v-for="[s, n] in statuses" :key="s" class="mat-chip st" :style="optStyle('status', s)" :to="link({ status: s })">{{ s }} · {{ n }}</RouterLink>
    </div>

    <h2>Por curso</h2>
    <table>
      <thead><tr><th>Curso</th><th>1ª fase</th><th>2ª fase</th></tr></thead>
      <tbody>
        <tr v-for="c in data.courses" :key="c.id">
          <td><RouterLink :to="link({ courseId: c.id })">{{ c.name }}</RouterLink> <small v-if="c.code">({{ c.code }})</small></td>
          <td class="mat-progress-cell"><template v-if="c.p1.total"><div class="mat-progress"><span :style="{ width: pct(c.p1) + '%' }" /></div>{{ pct(c.p1) }}% · {{ c.p1.done }}/{{ c.p1.total }}</template><template v-else>—</template></td>
          <td class="mat-progress-cell"><template v-if="c.p2.total"><div class="mat-progress"><span :style="{ width: pct(c.p2) + '%' }" /></div>{{ pct(c.p2) }}% · {{ c.p2.done }}/{{ c.p2.total }}</template><template v-else>—</template></td>
        </tr>
      </tbody>
    </table>
  </template>
</template>
