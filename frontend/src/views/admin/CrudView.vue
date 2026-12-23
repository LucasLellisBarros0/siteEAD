<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { ApiError, del, get, post, put } from '@/api/client'
import FormField from '@/admin/FormField.vue'
import GearIcon from '@/admin/GearIcon.vue'
import NamedImage from '@/admin/NamedImage.vue'
import { resources, type Option } from '@/admin/resources'
import { useTitle } from '@/composables/page'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()
const cfg = computed(() => resources[String(route.meta.resource)])
useTitle(computed(() => `${cfg.value?.title ?? 'Admin'} · Admin`))

const rows = ref<Record<string, any>[]>([])
const optionSets = reactive<Record<string, Option[]>>({})
const loading = ref(false)
const flash = ref<{ text: string; error?: boolean } | null>(null)
const editing = ref<Record<string, any> | null>(null)
const form = reactive<Record<string, any>>({})
const errors = ref<Record<string, string>>({})
const saving = ref(false)
const menu = ref<unknown>(null)
const closeMenu = () => { menu.value = null }
onMounted(() => { window.addEventListener('scroll', closeMenu, true); window.addEventListener('resize', closeMenu) })
onBeforeUnmount(() => { window.removeEventListener('scroll', closeMenu, true); window.removeEventListener('resize', closeMenu) })
const menuPos = ref<Record<string, string>>({})
/** O menu usa position:fixed (a tabela corta com overflow:hidden); abre para cima se faltar espaço embaixo. */
function toggleMenu(id: unknown, ev: MouseEvent) {
  if (menu.value === id) { menu.value = null; return }
  const r = (ev.currentTarget as HTMLElement).getBoundingClientRect()
  const up = window.innerHeight - r.bottom < 170
  menuPos.value = { right: `${Math.max(8, window.innerWidth - r.right)}px`, ...(up ? { bottom: `${window.innerHeight - r.top + 4}px` } : { top: `${r.bottom + 4}px` }) }
  menu.value = id
}

const idField = computed(() => cfg.value.idField ?? 'id')
const cols = computed(() => cfg.value.fields.filter((f) => f.col))
const isNew = computed(() => editing.value !== null && editing.value[idField.value] === undefined)

function notify(text: string, error = false) {
  flash.value = { text, error }
}

async function load() {
  loading.value = true
  try {
    rows.value = await get(cfg.value.endpoint)
    for (const f of cfg.value.fields) {
      if (!f.optionsFrom) continue
      const src = await get<Record<string, any>[]>(f.optionsFrom.url)
      optionSets[f.name] = [...(f.optionsFrom.blank ? [{ value: '', label: f.optionsFrom.blank }] : []), ...src.map((r) => ({ value: String(r[f.optionsFrom!.value]), label: String(r[f.optionsFrom!.label]) })), ...(f.optionsFrom.extra ?? [])]
    }
  } catch (e) {
    notify(e instanceof ApiError ? e.message : 'Falha ao carregar.', true)
  } finally {
    loading.value = false
  }
}
watch(cfg, () => { flash.value = null; return load() }, { immediate: true })

function labelOf(f: (typeof cols.value)[number], v: unknown) {
  if (f.type === 'checkbox') return v ? 'Sim' : 'Não'
  // datas vêm como "2026-02-09T00:00:00": mostra dd/mm/aaaa sem passar por Date (evita deslocar o dia por fuso)
  if (f.type === 'date') { const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(v ?? '')); return m ? `${m[3]}/${m[2]}/${m[1]}` : (v ?? '') }
  const opts = optionSets[f.name] ?? f.options
  return opts?.find((o) => o.value === String(v))?.label ?? v ?? ''
}

function openForm(row?: Record<string, any>) {
  for (const k of Object.keys(form)) delete form[k]
  Object.assign(form, structuredClone({ ...(cfg.value.defaults ?? {}), ...(row ?? {}) }))
  // Datas chegam como ISO; o input date quer yyyy-mm-dd.
  for (const f of cfg.value.fields) if (f.type === 'date' && typeof form[f.name] === 'string') form[f.name] = form[f.name].slice(0, 10)
  // Selects alimentados pela API começam na primeira opção (como no Laravel: primeira categoria).
  if (!row) for (const f of cfg.value.fields) if (f.optionsFrom && !f.optionsFrom.blank && !form[f.name]) form[f.name] = optionSets[f.name]?.[0]?.value ?? ''
  errors.value = {}
  editing.value = row ?? {}
}

async function save() {
  saving.value = true
  errors.value = {}
  try {
    const id = editing.value![idField.value]
    const body = { ...form }
    if (id === undefined) await post(cfg.value.endpoint, body)
    else await put(`${cfg.value.endpoint}/${encodeURIComponent(id)}`, body)
    editing.value = null
    notify('Salvo com sucesso.')
    await load()
  } catch (e) {
    if (e instanceof ApiError) {
      errors.value = e.errors
      if (!Object.keys(e.errors).length) notify(e.message, true)
    } else notify('Falha ao salvar.', true)
  } finally {
    saving.value = false
  }
}

async function remove(row: Record<string, any>) {
  if (!confirm(`Excluir este registro? Essa ação não pode ser desfeita.`)) return
  try {
    await del(`${cfg.value.endpoint}/${encodeURIComponent(row[idField.value])}`)
    notify('Registro excluído.')
    await load()
  } catch (e) {
    notify(e instanceof ApiError ? e.message : 'Falha ao excluir.', true)
  }
}

async function action(row: Record<string, any>, path: string) {
  try {
    await post(`${cfg.value.endpoint}/${row[idField.value]}/${path}`, {})
    await load()
  } catch (e) {
    notify(e instanceof ApiError ? e.message : 'Falha na ação.', true)
  }
}
</script>

<template>
  <div v-if="cfg" @click="menu = null">
    <div class="adm-row">
      <h1>{{ cfg.title }}</h1>
      <button class="adm-btn primary" @click="openForm()">+ Novo</button>
    </div>
    <div v-if="flash" class="adm-flash" :class="{ error: flash.error }">{{ flash.text }}</div>
    <div v-if="cfg.images?.length" class="adm-card adm-form">
      <NamedImage v-for="i in cfg.images" :key="i.key" :image-key="i.key" :label="i.label" :pdf="i.pdf" :help="i.help ?? 'Enviado na hora, sem precisar salvar.'" />
    </div>
    <p v-if="loading">Carregando…</p>
    <table v-else>
      <thead>
        <tr>
          <th v-for="f in cols" :key="f.name">{{ f.label }}</th>
          <th />
        </tr>
      </thead>
      <tbody>
        <tr v-for="r in rows" :key="r[idField]">
          <td v-for="f in cols" :key="f.name">
            <span v-if="f.name === 'active'" class="adm-badge" :class="r.active ? 'on' : 'off'">{{ r.active ? 'Ativo' : 'Inativo' }}</span>
            <span v-else-if="f.type === 'color'" class="adm-badge" :style="{ background: r[f.name], color: '#fff' }">{{ r[f.name] }}</span>
            <template v-else>{{ labelOf(f, r[f.name]) }}</template>
          </td>
          <td>
            <div v-if="cfg.gear" class="mat-menu" @click.stop>
              <button class="adm-btn" aria-label="Ações" title="Ações" :aria-expanded="menu === r[idField]" @click="toggleMenu(r[idField], $event)"><GearIcon /></button>
              <div v-if="menu === r[idField]" class="mat-menu-pop fixed" :style="menuPos">
                <button v-if="cfg.featured && !r.featured" @click="menu = null; action(r, 'featured')">Destacar</button>
                <button v-if="cfg.toggle" @click="menu = null; action(r, 'toggle')">{{ r.active ? 'Desativar' : 'Ativar' }}</button>
                <button @click="menu = null; openForm(r)">Editar</button>
                <button v-if="!cfg.noDelete" class="danger" @click="menu = null; remove(r)">Excluir</button>
              </div>
            </div>
            <div v-else class="adm-actions">
              <button v-if="cfg.featured && !r.featured" class="adm-btn" @click="action(r, 'featured')">Destacar</button>
              <button v-if="cfg.toggle" class="adm-btn" @click="action(r, 'toggle')">{{ r.active ? 'Desativar' : 'Ativar' }}</button>
              <button class="adm-btn" @click="openForm(r)">Editar</button>
              <button v-if="!cfg.noDelete" class="adm-btn danger" @click="remove(r)">Excluir</button>
            </div>
          </td>
        </tr>
        <tr v-if="!rows.length">
          <td :colspan="cols.length + 1">Nenhum registro ainda.</td>
        </tr>
      </tbody>
    </table>

    <div v-if="editing" class="adm-modal" @mousedown.self="editing = null">
      <div>
        <h2>{{ isNew ? 'Novo' : 'Editar' }} {{ cfg.singular }}</h2>
        <form class="adm-form" @submit.prevent="save">
          <template v-for="f in cfg.fields" :key="f.name">
            <FormField v-if="(!f.createOnly || isNew) && (!f.adminOnly || auth.isAdmin)" :field="f" :form="form" :error="errors[f.name]" :options="optionSets[f.name]" />
          </template>
          <div class="adm-actions">
            <button type="button" class="adm-btn" @click="editing = null">Cancelar</button>
            <button class="adm-btn primary" :disabled="saving">{{ saving ? 'Salvando…' : 'Salvar' }}</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
