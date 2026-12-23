<script setup lang="ts">
import { reactive, ref } from 'vue'
import { ApiError, api, del, get, put } from '@/api/client'
import { useResource, useTitle } from '@/composables/page'
import { useAuthStore, type AuthUser } from '@/stores/auth'

useTitle('Meu perfil · Admin')
const auth = useAuthStore()
const pw = reactive({ currentPassword: '', password: '', passwordConfirmation: '' })
const errors = ref<Record<string, string>>({})
const flash = ref('')

function apply(u: AuthUser) {
  auth.user = { ...auth.user!, ...u }
}
useResource(async () => apply(await get('/api/admin/profile')))

async function run(fn: () => Promise<void>, ok: string) {
  errors.value = {}
  flash.value = ''
  try { await fn(); flash.value = ok } catch (e) { if (e instanceof ApiError) errors.value = e.errors }
}
const removeAvatar = () => run(async () => apply(await del('/api/admin/profile/avatar')), 'Foto removida.')
const savePassword = () => run(async () => { await put('/api/admin/profile/password', { ...pw }); Object.assign(pw, { currentPassword: '', password: '', passwordConfirmation: '' }) }, 'Senha alterada.')
async function pickAvatar(e: Event) {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  const f = new FormData()
  f.append('file', file)
  await run(async () => apply(await api('/api/admin/profile/avatar', { method: 'PUT', body: f })), 'Foto atualizada.')
  input.value = ''
}
</script>

<template>
  <h1>Meu perfil</h1>
  <div v-if="flash" class="adm-flash">{{ flash }}</div>
  <div class="adm-card adm-form">
    <h2>Foto</h2>
    <img v-if="auth.user?.avatar" class="adm-thumb" :src="auth.user.avatar" alt="" />
    <input type="file" accept="image/*" @change="pickAvatar" />
    <div v-if="errors.file" class="adm-err">{{ errors.file }}</div>
    <div><button v-if="auth.user?.avatar" class="adm-btn danger" @click="removeAvatar">Remover foto</button></div>
  </div>
  <form class="adm-card adm-form" @submit.prevent="savePassword">
    <h2>Senha</h2>
    <div class="adm-field"><label>Senha atual</label><input v-model="pw.currentPassword" type="password" autocomplete="current-password" /><div v-if="errors.currentPassword" class="err">{{ errors.currentPassword }}</div></div>
    <div class="adm-field"><label>Nova senha</label><input v-model="pw.password" type="password" autocomplete="new-password" /><div v-if="errors.password" class="err">{{ errors.password }}</div></div>
    <div class="adm-field"><label>Confirmar nova senha</label><input v-model="pw.passwordConfirmation" type="password" autocomplete="new-password" /></div>
    <div class="adm-actions"><button class="adm-btn primary">Alterar senha</button></div>
  </form>
</template>
