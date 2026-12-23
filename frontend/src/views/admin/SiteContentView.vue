<script setup lang="ts">
import ToggleSwitch from '@/admin/ToggleSwitch.vue'
import { reactive, ref } from 'vue'
import { ApiError, get, put } from '@/api/client'
import ListEditor from '@/admin/ListEditor.vue'
import IconField from '@/admin/IconField.vue'
import NamedImage from '@/admin/NamedImage.vue'
import type { Field } from '@/admin/resources'
import { useResource, useTitle } from '@/composables/page'

useTitle('Conteúdo da home · Admin')
const tabs = { identity: 'Identidade', menus: 'Menus e rodapé', sections: 'Seções da home', notices: 'Avisos' } as const
const tab = ref<keyof typeof tabs>('identity')
const c = reactive<Record<string, any>>({ site: {}, why_univag: {}, courses: {}, scholarships: {}, structure: {} })
const errors = ref<Record<string, string>>({})
const flash = ref('')
const loaded = ref(false)

const NETWORKS = [['bi-instagram', 'Instagram'], ['bi-facebook', 'Facebook'], ['bi-youtube', 'YouTube'], ['bi-linkedin', 'LinkedIn'], ['bi-twitter-x', 'X (Twitter)'], ['bi-tiktok', 'TikTok'], ['bi-whatsapp', 'WhatsApp']]
const labelUrl: Field[] = [{ name: 'label', label: 'Texto' }, { name: 'url', label: 'Link' }]

useResource(async () => {
  const r = await get<{ content: Record<string, any> }>('/api/admin/site-content')
  Object.assign(c, r.content)
  for (const k of ['social_links', 'main_menu', 'top_links', 'footer_ctas', 'addresses', 'footer_columns']) c.site[k] ??= []
  for (const col of c.site.footer_columns) col.links ??= []
  c.site.whatsapp_button ??= {}
  c.site.cookie_banner ??= {}
  c.why_univag.cards ??= []
  c.scholarships.items ??= []
  // Tags de cursos são editadas uma por linha.
  c.courses.items = (c.courses.items ?? []).map((i: any) => ({ ...i, tags: (i.tags ?? []).join('\n') }))
  loaded.value = true
})

async function save() {
  errors.value = {}
  flash.value = ''
  try {
    await put('/api/admin/site-content', { site: c.site, why_univag: c.why_univag, courses: c.courses, scholarships: c.scholarships, structure: c.structure })
    flash.value = 'Conteúdo salvo com sucesso.'
  } catch (e) {
    if (e instanceof ApiError) errors.value = e.errors
    else errors.value = { geral: 'Falha ao salvar.' }
  }
}
</script>

<template>
  <h1>Conteúdo da home</h1>
  <div v-if="flash" class="adm-flash">{{ flash }}</div>
  <div v-if="Object.keys(errors).length" class="adm-flash error">Corrija os campos: {{ Object.values(errors).join(' · ') }}</div>
  <div class="adm-tabs"><button v-for="(label, k) in tabs" :key="k" :class="{ on: tab === k }" @click="tab = k">{{ label }}</button></div>

  <form v-if="loaded" @submit.prevent="save">
    <div v-show="tab === 'identity'">
      <div class="adm-card adm-form">
        <h2>Marca</h2>
        <NamedImage image-key="logo_nav" label="Logo do cabeçalho" help="Enviado na hora, sem precisar salvar." />
        <NamedImage image-key="logo_footer" label="Logo do rodapé" help="Enviado na hora, sem precisar salvar." />
        <NamedImage image-key="favicon" label="Favicon (PNG quadrado)" help="Enviado na hora, sem precisar salvar." />
        <h2>Dados do site</h2>
        <div class="adm-field"><label>Nome do site *</label><input v-model="c.site.site_name" type="text" /></div>
        <div class="adm-field"><label>Texto do logo *</label><input v-model="c.site.logo_text" type="text" /></div>
        <div class="adm-field"><label>Copyright</label><input v-model="c.site.copyright" type="text" /></div>
        <div class="adm-field"><label>Texto do botão "campus"</label><input v-model="c.site.campus_cta_text" type="text" /></div>
        <div class="adm-field"><label>Cor do botão "campus"</label><input v-model="c.site.campus_cta_color" type="color" /></div>
        <h2>Botão do WhatsApp</h2>
        <div class="adm-field chk"><ToggleSwitch v-model="c.site.whatsapp_button.enabled">Exibir botão flutuante</ToggleSwitch></div>
        <div class="adm-field"><label>Telefone (DDI+DDD+número)</label><input v-model="c.site.whatsapp_button.phone" type="text" /></div>
        <div class="adm-field"><label>Cor</label><input v-model="c.site.whatsapp_button.color" type="color" /></div>
        <div class="adm-field"><label>Ícone</label><IconField v-model="c.site.whatsapp_button.icon" :prefix="false" /></div>
        <h2>e-MEC</h2>
        <div class="adm-field"><label>Texto</label><input v-model="c.site.emec_qr_label" type="text" /></div>
        <div class="adm-field"><label>Link</label><input v-model="c.site.emec_qr_url" type="text" /></div>
        <NamedImage image-key="emec_qr" label="QR Code e-MEC" help="Enviado na hora, sem precisar salvar." />
      </div>
    </div>

    <div v-show="tab === 'menus'">
      <ListEditor title="Menu principal" path="site.main_menu" :rows="c.site.main_menu" :fields="labelUrl" :blank="{ label: '', url: '' }" :errors="errors" />
      <ListEditor title="Links do topo" path="site.top_links" :rows="c.site.top_links" :fields="[...labelUrl, { name: 'icon', label: 'Ícone', type: 'icon' }]" :blank="{ label: '', url: '', icon: '' }" :errors="errors" />
      <ListEditor title="Botões do rodapé" path="site.footer_ctas" :rows="c.site.footer_ctas" :fields="labelUrl" :blank="{ label: '', url: '' }" :errors="errors" />
      <ListEditor title="Endereços" path="site.addresses" :rows="c.site.addresses" :fields="[{ name: 'title', label: 'Título' }, { name: 'description', label: 'Descrição', type: 'textarea' }, { name: 'url', label: 'Link' }]" :blank="{ title: '', description: '', url: '' }" :errors="errors" />
      <ListEditor title="Redes sociais" path="site.social_links" :rows="c.site.social_links" :fields="[{ name: 'icon', label: 'Rede', type: 'select', options: NETWORKS.map(([value, label]) => ({ value, label })) }, { name: 'label', label: 'Nome' }, { name: 'color', label: 'Cor', type: 'color' }, { name: 'url', label: 'Link' }]" :blank="{ icon: 'bi-instagram', color: '#E1306C', label: 'Instagram', url: '' }" :errors="errors" />
      <div class="adm-card">
        <h2>Colunas do rodapé</h2>
        <div v-for="(col, i) in (c.site.footer_columns)" :key="i" class="adm-list-item">
          <div class="adm-field"><label>Título da coluna</label><input v-model="col.title" type="text" /></div>
          <div class="adm-field"><label>Cor do título</label><input v-model="col.title_color" type="color" /></div>
          <ListEditor title="Links" :path="`site.footer_columns.${i}.links`" :rows="col.links" :fields="labelUrl" :blank="{ label: '', url: '' }" :errors="errors" />
          <div class="adm-actions"><button type="button" class="adm-btn danger" @click="c.site.footer_columns.splice(i, 1)">Remover coluna</button></div>
        </div>
        <button type="button" class="adm-btn" @click="c.site.footer_columns.push({ title: '', title_color: '', links: [] })">+ Coluna</button>
      </div>
    </div>

    <div v-show="tab === 'sections'">
      <ListEditor title="Por que a UNIVAG (cards)" path="why_univag.cards" :rows="c.why_univag.cards" :fields="[{ name: 'title', label: 'Título' }, { name: 'slug', label: 'Slug' }, { name: 'url', label: 'Link' }, { name: 'image', label: 'Imagem (URL)' }, { name: 'icon', label: 'Ícone', type: 'icon' }, { name: 'filter_color', label: 'Cor do filtro' }]" :blank="{ title: '', slug: '', url: '', image: '', icon: '', filter_color: '' }" :errors="errors" />
      <ListEditor title="Cursos" path="courses.items" :rows="c.courses.items" :fields="[{ name: 'title', label: 'Título' }, { name: 'image', label: 'Imagem (URL)' }, { name: 'url', label: 'Link' }, { name: 'tags', label: 'Tags (uma por linha)', type: 'lines' }]" :blank="{ title: '', image: '', url: '', tags: '' }" :errors="errors" />
      <div class="adm-card adm-form">
        <h2>Bolsas</h2>
        <div class="adm-field chk"><ToggleSwitch v-model="c.scholarships.enabled">Exibir seção</ToggleSwitch></div>
        <NamedImage image-key="scholarships_cover" label="Capa da seção Bolsas" help="Enviado na hora, sem precisar salvar." />
      </div>
      <ListEditor title="Itens de bolsas" path="scholarships.items" :rows="c.scholarships.items" :fields="labelUrl" :blank="{ label: '', url: '' }" :errors="errors" />
    </div>

    <div v-show="tab === 'notices'" class="adm-card adm-form">
      <h2>Aviso de cookies</h2>
      <div class="adm-field chk"><ToggleSwitch v-model="c.site.cookie_banner.enabled">Exibir aviso</ToggleSwitch></div>
      <div class="adm-field"><label>Texto</label><textarea v-model="c.site.cookie_banner.text" /></div>
      <div class="adm-field"><label>Texto do botão</label><input v-model="c.site.cookie_banner.button_text" type="text" /></div>
      <div class="adm-field"><label>Texto do link da política</label><input v-model="c.site.cookie_banner.policy_text" type="text" /></div>
      <div class="adm-field"><label>URL da política (sobrepõe o PDF)</label><input v-model="c.site.cookie_banner.policy_url" type="text" /></div>
      <NamedImage image-key="cookie_policy_pdf" label="PDF da política de privacidade" pdf help="Enviado na hora, sem precisar salvar." />
    </div>

    <div class="adm-actions" style="margin-top:12px"><button class="adm-btn primary">Salvar conteúdo</button></div>
  </form>
</template>
