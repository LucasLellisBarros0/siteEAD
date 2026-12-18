<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ApiError, post } from '@/api/client'
import '@/admin/admin.css'
import { useTitle } from '@/composables/page'

useTitle('Redefinir senha · Admin')
const route = useRoute()
const router = useRouter()
const email = ref(typeof route.query.email === 'string' ? route.query.email : '')
const password = ref('')
const confirmation = ref('')
const error = ref('')
const busy = ref(false)

async function submit() {
  error.value = ''
  if (password.value.length < 8) return void (error.value = 'A nova senha precisa ter ao menos 8 caracteres.')
  if (password.value !== confirmation.value) return void (error.value = 'A confirmação de senha não confere.')
  busy.value = true
  try {
    await post('/api/auth/reset', {
      email: email.value,
      token: String(route.params.token),
      password: password.value,
      passwordConfirmation: confirmation.value,
    })
    await router.replace({ path: '/admin/login', query: { reset: '1' } })
  } catch (e) {
    error.value =
      e instanceof ApiError && e.status === 429
        ? 'Muitas tentativas. Tente novamente em alguns minutos.'
        : 'Link inválido ou expirado. Peça uma nova redefinição.'
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="adm-login adm">
    <form @submit.prevent="submit">
      <h1>Redefinir senha</h1>
      <div class="adm-field">
        <label for="e">E-mail</label>
        <input id="e" v-model="email" type="email" autocomplete="email" required />
      </div>
      <div class="adm-field">
        <label for="p">Nova senha</label>
        <input id="p" v-model="password" type="password" autocomplete="new-password" minlength="8" required />
      </div>
      <div class="adm-field">
        <label for="c">Confirmar nova senha</label>
        <input id="c" v-model="confirmation" type="password" autocomplete="new-password" minlength="8" required />
      </div>
      <div v-if="error" class="adm-err" role="alert">{{ error }}</div>
      <button class="adm-btn primary" :disabled="busy">{{ busy ? 'Salvando…' : 'Redefinir senha' }}</button>
      <p class="adm-hint"><RouterLink to="/admin/esqueci-senha">Pedir novo link</RouterLink></p>
    </form>
  </div>
</template>
