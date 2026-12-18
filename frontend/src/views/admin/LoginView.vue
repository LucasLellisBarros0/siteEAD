<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ApiError } from '@/api/client'
import '@/admin/admin.css'
import { useTitle } from '@/composables/page'
import { useAuthStore } from '@/stores/auth'

useTitle('Entrar · Admin')
const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const username = ref('')
const password = ref('')
const error = ref('')
const busy = ref(false)

async function submit() {
  busy.value = true
  error.value = ''
  try {
    await auth.login(username.value, password.value)
    const to = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/admin') ? route.query.redirect : '/admin'
    await router.replace(to)
  } catch (e) {
    error.value = e instanceof ApiError && e.status === 429 ? 'Muitas tentativas. Aguarde alguns minutos.' : 'Usuário ou senha inválidos.'
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="adm-login adm">
    <form @submit.prevent="submit">
      <h1>Admin UNIVAG EAD</h1>
      <div class="adm-field">
        <label for="u">Usuário</label>
        <input id="u" v-model="username" type="text" autocomplete="username" required autofocus />
      </div>
      <div class="adm-field">
        <label for="p">Senha</label>
        <input id="p" v-model="password" type="password" autocomplete="current-password" required />
      </div>
      <div v-if="route.query.reset === '1' && !error" role="status">Senha redefinida. Entre com a nova senha.</div>
      <div v-if="error" class="adm-err" role="alert">{{ error }}</div>
      <button class="adm-btn primary" :disabled="busy">{{ busy ? 'Entrando…' : 'Entrar' }}</button>
      <p class="adm-hint"><RouterLink to="/admin/esqueci-senha">Esqueci minha senha</RouterLink></p>
    </form>
  </div>
</template>
