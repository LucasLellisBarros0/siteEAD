<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import SmartLink from '@/components/SmartLink.vue'
import { layoutOptions } from '@/composables/page'
import { useSiteStore } from '@/stores/site'
import { injectHtml } from '@/utils/inject'
import { useRoute } from 'vue-router'

const store = useSiteStore()
const route = useRoute()
const site = computed(() => store.data?.site ?? {})
const opts = layoutOptions

const menu = computed(() => site.value.main_menu ?? [])
const half = computed(() => Math.ceil(menu.value.length / 2))
const leftMenu = computed(() => menu.value.slice(0, half.value))
const rightMenu = computed(() => menu.value.slice(half.value))
const socials = computed(() => (site.value.social_links ?? []).filter((s) => s.url))
const wa = computed(() => site.value.whatsapp_button)
const cookie = computed(() => site.value.cookie_banner)
const cookiePolicy = computed(() => cookie.value?.policy_url || store.image('cookie_policy_pdf'))

const topbarOpen = ref(false)
const navOpen = ref(false)
const cookieAccepted = ref(true)

onMounted(async () => {
  const data = await store.load()
  document.title ||= data.site.site_name ?? 'UNIVAG EAD'
  const favicon = data.images.favicon
  if (favicon) {
    let link = document.querySelector<HTMLLinkElement>('link[rel="icon"]')
    if (!link) { link = document.createElement('link'); link.rel = 'icon'; document.head.appendChild(link) }
    link.href = favicon
  }
  if (data.hasCustomCss) {
    const css = document.createElement('link')
    css.rel = 'stylesheet'
    css.href = '/custom-style'
    document.head.appendChild(css)
  }
  injectHtml(data.customHeadHtml, document.head, 'head')
  injectHtml(data.customBodyHtml, document.body, 'body')
  try { cookieAccepted.value = !!localStorage.getItem('cookie_ok') } catch { cookieAccepted.value = false }
})

// body: classe da página e cor de fundo opcional (páginas do CMS)
watch(opts, (o) => {
  document.body.className = o.bodyClass
  document.body.style.background = o.bgColor && o.bgColor.toLowerCase() !== '#ffffff' ? o.bgColor : ''
}, { immediate: true, deep: true })

watch(() => route.fullPath, () => { navOpen.value = false })

function acceptCookies() {
  try { localStorage.setItem('cookie_ok', '1') } catch { /* modo privado */ }
  cookieAccepted.value = true
}
</script>

<template>
  <template v-if="store.data">
    <header v-if="opts.showNav" :id="opts.headerId || undefined" class="header" :class="opts.headerClass">
      <div class="topbar" :class="{ 'topbar--expanded': topbarOpen }">
        <div class="container topbar__links">
          <button class="topbar__hamburger" type="button" aria-label="Ver mais links" :aria-expanded="topbarOpen" @click="topbarOpen = !topbarOpen">
            <i class="bi" :class="topbarOpen ? 'bi-x-lg' : 'bi-list'"></i>
          </button>
          <a v-for="(l, i) in site.top_links ?? []" :key="i" :href="l.url">
            <i v-if="l.icon?.startsWith('bi-')" class="bi" :class="l.icon" aria-hidden="true"></i>
            <span class="topbar__text">{{ l.label }}</span>
          </a>
        </div>
      </div>
      <div class="nav">
        <div class="container nav__inner" :class="{ 'is-open': navOpen }">
          <button class="nav__hamburger" aria-label="Menu" :aria-expanded="navOpen" @click="navOpen = !navOpen"><span></span><span></span><span></span></button>
          <nav class="nav__menu nav__menu--left">
            <SmartLink v-for="(l, i) in leftMenu" :key="i" :href="l.url">{{ l.label }}</SmartLink>
          </nav>
          <RouterLink class="nav__brand" to="/">
            <img v-if="store.image('logo_nav')" :src="store.image('logo_nav')" :alt="site.logo_text" class="nav__logo-img" />
            <template v-else>{{ site.logo_text }}</template>
          </RouterLink>
          <nav class="nav__menu nav__menu--right">
            <SmartLink v-for="(l, i) in rightMenu" :key="i" :href="l.url">{{ l.label }}</SmartLink>
            <a id="nav-ava-btn" class="nav__ava-btn" href="https://avaunivag.univagead.com.br/login/index.php" target="_blank" rel="noopener">
              <span class="nav__ava-short">AVA</span><span class="nav__ava-text">Plataforma AVA</span>
            </a>
          </nav>
        </div>
      </div>
    </header>

    <main><slot /></main>

    <footer v-if="opts.showFooter" class="footer">
      <div class="container footer__cta">
        <SmartLink v-for="(c, i) in site.footer_ctas ?? []" :key="i" :href="c.url">{{ c.label }}</SmartLink>
      </div>
      <div class="container footer__main">
        <div class="footer__brand">
          <RouterLink to="/" class="nav__brand nav__brand--footer">
            <img v-if="store.image('logo_footer')" :src="store.image('logo_footer')" :alt="site.logo_text" class="nav__logo-img nav__logo-img--footer" />
            <template v-else>{{ site.logo_text }}</template>
          </RouterLink>
          <template v-if="store.image('emec_qr')">
            <span class="footer__brand-sep"></span>
            <a v-if="site.emec_qr_url" :href="site.emec_qr_url" target="_blank" rel="noopener" class="footer__emec">
              <img :src="store.image('emec_qr')" :alt="site.emec_qr_label || 'Consulta e-MEC'" class="footer__emec-img" />
            </a>
            <div v-else class="footer__emec"><img :src="store.image('emec_qr')" :alt="site.emec_qr_label || 'Consulta e-MEC'" class="footer__emec-img" /></div>
          </template>
        </div>
        <div class="footer__columns">
          <div v-for="(col, i) in site.footer_columns ?? []" :key="i">
            <h3 :style="col.title_color ? { color: col.title_color } : undefined">{{ col.title }}</h3>
            <SmartLink v-for="(l, j) in col.links ?? []" :key="j" :href="l.url">{{ l.label }}</SmartLink>
          </div>
        </div>
      </div>
      <div class="footer__addresses">
        <div class="container footer__address-grid">
          <a v-for="(a, i) in site.addresses ?? []" :key="i" :href="a.url">
            <h3>{{ a.title }}</h3>
            <p style="white-space: pre-line">{{ a.description }}</p>
            <span v-if="site.campus_cta_text" class="footer__addr-cta" :style="{ color: site.campus_cta_color || '#ffffff' }">
              <i class="bi bi-geo-alt-fill"></i>{{ site.campus_cta_text }}
            </span>
          </a>
        </div>
      </div>
      <div v-if="socials.length" class="footer__social">
        <div class="container footer__social-row">
          <a v-for="(s, i) in socials" :key="i" class="footer__social-btn" :href="s.url" target="_blank" rel="noopener noreferrer"
             :style="{ '--sc': s.color || '#6b7280' }" :title="s.label" :aria-label="s.label">
            <i class="bi" :class="s.icon"></i>
          </a>
        </div>
      </div>
      <div class="footer__bottom">
        <div class="container">
          <span v-if="site.copyright">{{ site.copyright }}</span>
          <a :href="site.privacy_url || '#'">{{ site.privacy_text || 'Política de Privacidade' }}</a>
        </div>
      </div>
    </footer>

    <a v-if="wa?.enabled && wa.phone" :href="`https://wa.me/${wa.phone}`" target="_blank" rel="noopener noreferrer" class="wa-float" title="WhatsApp"
       :style="{ background: wa.color || '#25D366' }">
      <i class="bi" :class="`bi-${wa.icon || 'whatsapp'}`"></i>
    </a>

    <div v-if="cookie?.enabled && !cookieAccepted" id="cookie-banner"
         style="position:fixed;bottom:0;left:0;right:0;z-index:9999;background:#fff;border-top:1px solid #e5e7eb;box-shadow:0 -4px 32px rgba(0,0,0,.12);padding:20px 32px">
      <div style="max-width:1180px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap">
        <p style="margin:0;font-size:.88rem;color:#374151;line-height:1.55;flex:1;min-width:200px">
          {{ cookie.text }}
          <template v-if="cookiePolicy">
            <a :href="cookiePolicy" target="_blank" rel="noopener" style="font-weight:700;text-decoration:underline;color:inherit;white-space:nowrap">{{ cookie.policy_text || 'Política de Privacidade' }}</a>.
          </template>
        </p>
        <button type="button" style="background:var(--brand);color:#fff;border:none;padding:13px 32px;border-radius:8px;font-weight:700;font-size:.88rem;cursor:pointer;white-space:nowrap;flex-shrink:0" @click="acceptCookies">
          {{ cookie.button_text || 'Prosseguir' }}
        </button>
      </div>
    </div>
  </template>
</template>
