<script setup lang="ts">
import { ref } from 'vue'
import { ApiError, post } from '@/api/client'
import '@/admin/admin.css'
import { useTitle } from '@/composables/page'

useTitle('Esqueci minha senha · Admin')
const email = ref('')
const error = ref('')
const sent = ref(false)
const busy = ref(false)

async function submit() {
  busy.value = true
  error.value = ''
  try {
    await post('/api/auth/forgot', { email: email.value })
    sent.value = true
  } catch (e) {
    error.value = e instanceof ApiError && e.status === 429 ? 'Muitas tentativas. Tente novamente em alguns minutos.' : 'Informe um e-mail válido.'
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="adm-login adm">
    <form @submit.prevent="submit">
      <h1>Esqueci minha senha</h1>
      <template v-if="sent">
        <p role="status">Se o e-mail estiver cadastrado em uma conta ativa, enviamos um link para redefinir a senha. O link vale por 60 minutos.</p>
      </template>
      <template v-else>
        <div class="adm-field">
          <label for="e">E-mail da conta</label>
          <input id="e" v-model="email" type="email" autocomplete="email" required autofocus />
        </div>
        <div v-if="error" class="adm-err" role="alert">{{ error }}</div>
        <button class="adm-btn primary" :disabled="busy">{{ busy ? 'Enviando…' : 'Enviar link' }}</button>
      </template>
      <p class="adm-hint"><RouterLink to="/admin/login">Voltar ao login</RouterLink></p>
    </form>
  </div>
</template>
