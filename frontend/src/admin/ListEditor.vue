<script setup lang="ts">
import IconField from './IconField.vue'
import type { Field } from './resources'

const props = defineProps<{ title: string; rows: Record<string, any>[]; fields: Field[]; blank: Record<string, any>; errors?: Record<string, string>; path: string }>()

function add() {
  props.rows.push(structuredClone(props.blank))
}
function move(i: number, d: number) {
  const j = i + d
  if (j < 0 || j >= props.rows.length) return
  ;[props.rows[i], props.rows[j]] = [props.rows[j], props.rows[i]]
}
</script>

<template>
  <div class="adm-card">
    <div class="adm-row"><h2 style="margin:0">{{ title }}</h2><button type="button" class="adm-btn" @click="add">+ Adicionar</button></div>
    <div v-for="(row, i) in rows" :key="i" class="adm-list-item">
      <div v-for="f in fields" :key="f.name" class="adm-field">
        <label>{{ f.label }}</label>
        <textarea v-if="f.type === 'lines' || f.type === 'textarea'" v-model="row[f.name]" rows="3" />
        <IconField v-else-if="f.type === 'icon'" v-model="row[f.name]" :prefix="!f.noPrefix" />
        <select v-else-if="f.type === 'select'" v-model="row[f.name]"><option v-for="o in f.options" :key="o.value" :value="o.value">{{ o.label }}</option></select>
        <input v-else v-model="row[f.name]" :type="f.type === 'color' ? 'color' : 'text'" />
        <div v-if="errors?.[`${path}.${i}.${f.name}`]" class="err">{{ errors[`${path}.${i}.${f.name}`] }}</div>
      </div>
      <div class="adm-actions"><button type="button" class="adm-btn" @click="move(i, -1)">↑</button><button type="button" class="adm-btn" @click="move(i, 1)">↓</button><button type="button" class="adm-btn danger" @click="rows.splice(i, 1)">Remover</button></div>
    </div>
    <p v-if="!rows.length">Nenhum item.</p>
  </div>
</template>
