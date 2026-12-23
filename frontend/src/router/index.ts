import { createRouter, createWebHistory } from 'vue-router'
import { setUnauthorizedHandler } from '@/api/client'
import { useAuthStore } from '@/stores/auth'

const crud = (path: string, resource: string, wide = false) => ({ path, component: () => import('@/views/admin/CrudView.vue'), meta: { resource, wide } })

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
    { path: '/admin/login', component: () => import('@/views/admin/LoginView.vue'), meta: { admin: true } },
    { path: '/admin/esqueci-senha', component: () => import('@/views/admin/ForgotPasswordView.vue'), meta: { admin: true } },
    { path: '/admin/redefinir-senha/:token([a-f0-9]+)', component: () => import('@/views/admin/ResetPasswordView.vue'), meta: { admin: true } },
    {
      path: '/admin',
      component: () => import('@/layouts/AdminLayout.vue'),
      meta: { admin: true, auth: true },
      children: [
        { path: '', component: () => import('@/views/admin/DashboardView.vue') },
        { path: 'site-content', component: () => import('@/views/admin/SiteContentView.vue') },
        { path: 'banners', component: () => import('@/views/admin/BannersView.vue') },
        { path: 'pages', component: () => import('@/views/admin/PagesView.vue') },
        { path: 'sobre', component: () => import('@/views/admin/SobreView.vue') },
        { path: 'ava-guide', component: () => import('@/views/admin/AvaGuideView.vue') },
        { path: 'zoom', component: () => import('@/views/admin/ZoomMeetingsView.vue') },
        { path: 'zoom/bulk', component: () => import('@/views/admin/ZoomBulkView.vue') },
        { path: 'profile', component: () => import('@/views/admin/ProfileView.vue') },
        { path: 'custom-code', component: () => import('@/views/admin/CustomCodeView.vue'), meta: { adminOnly: true } },
        { path: 'backup', component: () => import('@/views/admin/BackupView.vue'), meta: { adminOnly: true } },
        { path: 'logs', component: () => import('@/views/admin/LogsView.vue'), meta: { adminOnly: true } },
        { path: 'materials', component: () => import('@/views/admin/MaterialsDashboardView.vue') },
        { path: 'materials/contents', component: () => import('@/views/admin/MaterialsContentsView.vue'), meta: { wide: true } },
        { path: 'materials/disciplines', component: () => import('@/views/admin/MaterialsDisciplinesView.vue'), meta: { resource: 'mat-disciplines', wide: true } },
        crud('materials/courses', 'mat-courses'),
        crud('materials/statuses', 'mat-statuses'),
        crud('materials/people', 'mat-people'),
        { path: 'materials/reports', component: () => import('@/views/admin/MaterialsReportsView.vue'), meta: { wide: true } },
        { path: 'ava/reports', component: () => import('@/views/admin/AvaReportsView.vue'), meta: { wide: true } },
        { path: 'ava', component: () => import('@/views/admin/AvaDashboardView.vue') },
        { path: 'ava/offerings', component: () => import('@/views/admin/AvaOfferingsView.vue'), meta: { wide: true } },
        { path: 'ava/recorded', component: () => import('@/views/admin/AvaRecordedView.vue'), meta: { wide: true } },
        crud('ava/controls', 'ava-controls'),
        crud('ava/terms', 'ava-terms'),
        crud('ava/courses', 'ava-courses'),
        crud('ava/term-dates', 'ava-term-dates'),
        crud('ava/offer-formats', 'ava-offer-formats', true),
        crud('ava/options', 'ava-options'),
        crud('modalities', 'modalities'),
        crud('news', 'news'),
        crud('contact-cards', 'contact-cards'),
        crud('tutors', 'tutors'),
        crud('nivelamento', 'nivelamento'),
        crud('faqs', 'faqs'),
        crud('faq-categories', 'faq-categories'),
        crud('calendar-events', 'calendar-events'),
        crud('calendar-categories', 'calendar-categories'),
        crud('manuals', 'manuals'),
        crud('manual-videos', 'manual-videos'),
        crud('manual-categories', 'manual-categories'),
        { ...crud('users', 'users'), meta: { resource: 'users', adminOnly: true } },
      ],
    },
    { path: '/:pathMatch(.*)*', component: () => import('@/views/NotFoundView.vue') },
  ],
  scrollBehavior(to, _from, saved) {
    if (saved) return saved
    if (to.hash) return { el: to.hash, behavior: 'smooth', top: 0 }
    return { top: 0 }
  },
})

// /admin exige sessão; telas marcadas adminOnly exigem papel admin.
router.beforeEach(async (to) => {
  if (!to.matched.some((r) => r.meta.auth)) return true
  const auth = useAuthStore()
  if (!(await auth.restore())) return { path: '/admin/login', query: { redirect: to.fullPath } }
  if (to.matched.some((r) => r.meta.adminOnly) && !auth.isAdmin) return '/admin'
  return true
})

// Sessão expirada ou usuário desativado: volta ao login.
setUnauthorizedHandler(() => {
  useAuthStore().logout()
  router.replace({ path: '/admin/login', query: { redirect: router.currentRoute.value.fullPath } })
})
