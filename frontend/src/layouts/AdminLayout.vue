<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import '@/admin/admin.css'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const u = computed(() => auth.user)
const style = computed(() => ({
  '--c1': u.value?.uiColor || '#0d1266',
  '--c2': u.value?.uiColor2 || '#3b82f6',
  fontFamily: u.value?.uiFont ? `'${u.value.uiFont}', Inter, system-ui, sans-serif` : undefined,
}))

onMounted(() => {
  // Fonte escolhida no perfil (lista fechada no backend).
  if (u.value?.uiFont && !document.getElementById('adm-font')) {
    const l = document.createElement('link')
    l.id = 'adm-font'
    l.rel = 'stylesheet'
    l.href = `https://fonts.googleapis.com/css2?family=${encodeURIComponent(u.value.uiFont)}:wght@400;600;700&display=swap`
    document.head.appendChild(l)
  }
})

function logout() {
  auth.logout()
  router.replace('/admin/login')
}
</script>

<template>
  <div class="adm" :style="style">
    <nav class="adm-side">
      <div class="adm-brand">UNIVAG EAD · Admin</div>
      <RouterLink to="/admin" exact-active-class="router-link-active">Painel</RouterLink>
      <h6>Site</h6>
      <RouterLink to="/admin/site-content">Conteúdo da home</RouterLink>
      <RouterLink to="/admin/banners">Banners</RouterLink>
      <RouterLink to="/admin/modalities">Modalidades</RouterLink>
      <RouterLink to="/admin/news">Notícias</RouterLink>
      <RouterLink to="/admin/pages">Páginas</RouterLink>
      <RouterLink to="/admin/sobre">Sobre</RouterLink>
      <RouterLink to="/admin/ava-guide">Guia do AVA</RouterLink>
      <h6>Atendimento</h6>
      <RouterLink to="/admin/contact-cards">Cartões</RouterLink>
      <RouterLink to="/admin/tutors">Tutores</RouterLink>
      <RouterLink to="/admin/faqs">FAQ</RouterLink>
      <RouterLink to="/admin/faq-categories">Categorias de FAQ</RouterLink>
      <h6>Acadêmico</h6>
      <RouterLink to="/admin/calendar-events">Calendário</RouterLink>
      <RouterLink to="/admin/calendar-categories">Categorias do calendário</RouterLink>
      <RouterLink to="/admin/manuals">Manuais</RouterLink>
      <RouterLink to="/admin/manual-videos">Vídeos dos manuais</RouterLink>
      <RouterLink to="/admin/manual-categories">Categorias de manuais</RouterLink>
      <RouterLink to="/admin/nivelamento">Nivelamento</RouterLink>
      <h6>Zoom</h6>
      <RouterLink to="/admin/zoom" exact-active-class="router-link-active">Reuniões</RouterLink>
      <RouterLink to="/admin/zoom/bulk">Criar em lote</RouterLink>
      <h6>Conta</h6>
      <RouterLink to="/admin/profile">Meu perfil</RouterLink>
      <template v-if="auth.isAdmin">
        <RouterLink to="/admin/users">Usuários</RouterLink>
        <RouterLink to="/admin/custom-code">Código personalizado</RouterLink>
        <RouterLink to="/admin/logs">Logs</RouterLink>
        <RouterLink to="/admin/backup">Backup</RouterLink>
      </template>
    </nav>
    <div class="adm-main">
      <header class="adm-top">
        <a href="/" target="_blank" rel="noopener">Ver site ↗</a>
        <div class="who">
          <img v-if="u?.avatar" :src="u.avatar" alt="" />
          <span v-else class="adm-ava">{{ (u?.username ?? '?').slice(0, 2).toUpperCase() }}</span>
          <span>{{ u?.name || u?.username }}</span>
          <button class="adm-btn" @click="logout">Sair</button>
        </div>
      </header>
      <main class="adm-body"><RouterView /></main>
    </div>
  </div>
</template>
