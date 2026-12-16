import { createRouter, createWebHistory } from 'vue-router'

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', component: () => import('@/views/HomeView.vue') },
    { path: '/ava-guide', component: () => import('@/views/AvaGuideView.vue') },
    { path: '/calendar', component: () => import('@/views/CalendarView.vue') },
    { path: '/contact', component: () => import('@/views/ContactView.vue') },
    { path: '/faq', component: () => import('@/views/FaqView.vue') },
    { path: '/manuals', component: () => import('@/views/ManualsView.vue') },
    { path: '/nivelamento', component: () => import('@/views/NivelamentoView.vue') },
    { path: '/sobre', component: () => import('@/views/SobreView.vue') },
    // Formato antigo (/page?slug=x): mantém links e favoritos funcionando.
    {
      path: '/page',
      redirect: (to) => (/^[a-z0-9-]+$/.test(String(to.query.slug ?? '')) ? { path: `/page/${to.query.slug}` } : { path: '/404' }),
    },
    { path: '/page/:slug([a-z0-9-]+)', component: () => import('@/views/PageView.vue') },
    { path: '/noticias/:id(\\d+)', component: () => import('@/views/NewsView.vue') },
    { path: '/:pathMatch(.*)*', component: () => import('@/views/NotFoundView.vue') },
  ],
  scrollBehavior(to, _from, saved) {
    if (saved) return saved
    if (to.hash) return { el: to.hash, behavior: 'smooth', top: 0 }
    return { top: 0 }
  },
})
