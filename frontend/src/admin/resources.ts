export interface Option {
  value: string
  label: string
}

export type FieldType = 'text' | 'textarea' | 'number' | 'date' | 'checkbox' | 'select' | 'image' | 'pdf' | 'lines' | 'color' | 'password' | 'email'

export interface Field {
  name: string
  label: string
  type?: FieldType
  required?: boolean
  help?: string
  options?: Option[]
  /** Opções carregadas da API (ex.: categorias). */
  optionsFrom?: { url: string; value: string; label: string; extra?: Option[] }
  /** Pasta de upload (image/pdf) e campo que guarda o nome original do arquivo. */
  folder?: string
  filenameField?: string
  /** Mostra como coluna na listagem. */
  col?: boolean
  /** Só aparece ao criar. */
  createOnly?: boolean
}

export interface ResourceConfig {
  title: string
  singular: string
  endpoint: string
  idField?: string
  fields: Field[]
  /** Valores iniciais de um novo registro. */
  defaults?: Record<string, unknown>
  toggle?: boolean
  /** Ação extra por linha (ex.: destacar notícia). */
  featured?: boolean
  adminOnly?: boolean
  noDelete?: boolean
}

const common: Field[] = [
  { name: 'sortOrder', label: 'Ordem', type: 'number' },
  { name: 'active', label: 'Ativo', type: 'checkbox', col: true },
]

export const resources: Record<string, ResourceConfig> = {
  modalities: {
    title: 'Modalidades', singular: 'modalidade', endpoint: '/api/admin/modalities', toggle: true,
    defaults: { active: true, sortOrder: 0 },
    fields: [
      { name: 'title', label: 'Título', required: true, col: true },
      { name: 'content', label: 'Conteúdo', type: 'textarea' },
      { name: 'ctaLabel', label: 'Botão (texto)' },
      { name: 'ctaUrl', label: 'Botão (link)' },
      { name: 'imagePath', label: 'Imagem', type: 'image', folder: 'modalities', filenameField: 'imageFilename' },
      ...common,
    ],
  },
  news: {
    title: 'Notícias', singular: 'notícia', endpoint: '/api/admin/news', toggle: true, featured: true,
    defaults: { active: true, sortOrder: 0, featured: false },
    fields: [
      { name: 'title', label: 'Título', required: true, col: true },
      { name: 'publishedAt', label: 'Data de publicação', type: 'date', required: true, col: true },
      { name: 'author', label: 'Autor' },
      { name: 'url', label: 'Link externo (opcional)', help: 'https://… ou /caminho do site.' },
      { name: 'excerpt', label: 'Resumo', type: 'textarea' },
      { name: 'contentHtml', label: 'Conteúdo (HTML)', type: 'textarea' },
      { name: 'imagePath', label: 'Imagem', type: 'image', folder: 'news', filenameField: 'imageFilename' },
      { name: 'featured', label: 'Destaque', type: 'checkbox', col: true, help: 'Só uma notícia fica em destaque.' },
      ...common,
    ],
  },
  'contact-cards': {
    title: 'Cartões de atendimento', singular: 'cartão', endpoint: '/api/admin/contact-cards', toggle: true,
    defaults: { active: true, sortOrder: 0, showTutors: false },
    fields: [
      { name: 'title', label: 'Título', required: true, col: true },
      { name: 'phones', label: 'Telefones', type: 'lines', help: 'Um por linha.' },
      { name: 'whatsapps', label: 'WhatsApp', type: 'lines', help: 'Um por linha.' },
      { name: 'emails', label: 'E-mails', type: 'lines', help: 'Um por linha.' },
      { name: 'hours', label: 'Horário', type: 'textarea' },
      { name: 'address', label: 'Endereço', type: 'textarea' },
      { name: 'mapsEmbed', label: 'Mapa (Google Maps)', help: 'Cole o link ou o código de incorporação.' },
      { name: 'showTutors', label: 'Mostrar tutores neste cartão', type: 'checkbox', col: true },
      { name: 'imagePath', label: 'Imagem do cartão', type: 'image', folder: 'contact-cards', filenameField: 'imageFilename' },
      { name: 'localImagePath', label: 'Foto do local', type: 'image', folder: 'contact-cards', filenameField: 'localImageFilename' },
      ...common,
    ],
  },
  tutors: {
    title: 'Tutores', singular: 'tutor', endpoint: '/api/admin/tutors', toggle: true,
    defaults: { active: true, sortOrder: 0 },
    fields: [
      { name: 'name', label: 'Nome', required: true, col: true },
      { name: 'email', label: 'E-mail', type: 'email', col: true },
      { name: 'avaChatUrl', label: 'Link do chat no AVA' },
      { name: 'schedule', label: 'Horário de atendimento', type: 'textarea' },
      { name: 'courses', label: 'Cursos', type: 'lines', help: 'Um por linha.' },
      { name: 'modalities', label: 'Modalidades', type: 'lines', help: 'Um por linha.' },
      { name: 'photoPath', label: 'Foto', type: 'image', folder: 'tutors' },
      ...common,
    ],
  },
  nivelamento: {
    title: 'Nivelamento', singular: 'curso', endpoint: '/api/admin/nivelamento', toggle: true,
    defaults: { active: true, sortOrder: 0 },
    fields: [
      { name: 'title', label: 'Título', required: true, col: true },
      { name: 'cargaHoraria', label: 'Carga horária', col: true },
      { name: 'ementa', label: 'Ementa', type: 'textarea', required: true },
      { name: 'instructorName', label: 'Instrutor(a)' },
      { name: 'instructorEmail', label: 'E-mail do instrutor', type: 'email' },
      { name: 'registrationStart', label: 'Início das inscrições', type: 'date' },
      { name: 'registrationEnd', label: 'Fim das inscrições', type: 'date' },
      { name: 'classesStart', label: 'Início das aulas', type: 'date' },
      { name: 'enrollmentUrl', label: 'Link de inscrição' },
      { name: 'coverPath', label: 'Capa', type: 'image', folder: 'nivelamento', filenameField: 'coverFilename' },
      { name: 'certificatePath', label: 'Modelo de certificado', type: 'image', folder: 'nivelamento', filenameField: 'certificateFilename' },
      { name: 'instructorPhotoPath', label: 'Foto do instrutor', type: 'image', folder: 'nivelamento', filenameField: 'instructorPhotoFilename' },
      { name: 'editalPath', label: 'Edital (PDF)', type: 'pdf', folder: 'nivelamento', filenameField: 'editalFilename' },
      ...common,
    ],
  },
  faqs: {
    title: 'Perguntas frequentes', singular: 'pergunta', endpoint: '/api/admin/faqs', toggle: true,
    defaults: { active: true, sortOrder: 0 },
    fields: [
      { name: 'question', label: 'Pergunta', required: true, col: true },
      { name: 'answer', label: 'Resposta', type: 'textarea', required: true },
      { name: 'category', label: 'Categoria', type: 'select', required: true, col: true, optionsFrom: { url: '/api/admin/faq-categories', value: 'slug', label: 'name', extra: [{ value: 'other', label: 'Outros' }] } },
      ...common,
    ],
  },
  'faq-categories': {
    title: 'Categorias de FAQ', singular: 'categoria', endpoint: '/api/admin/faq-categories',
    fields: [{ name: 'name', label: 'Nome', required: true, col: true }, { name: 'sortOrder', label: 'Ordem', type: 'number', col: true }],
  },
  'calendar-events': {
    title: 'Eventos do calendário', singular: 'evento', endpoint: '/api/admin/calendar/events', toggle: true,
    defaults: { active: true },
    fields: [
      { name: 'title', label: 'Título', required: true, col: true },
      { name: 'description', label: 'Descrição', type: 'textarea' },
      { name: 'dateStart', label: 'Data inicial', type: 'date', required: true, col: true },
      { name: 'dateEnd', label: 'Data final', type: 'date' },
      { name: 'category', label: 'Categoria', type: 'select', required: true, col: true, optionsFrom: { url: '/api/admin/calendar/categories', value: 'slug', label: 'name', extra: [{ value: 'other', label: 'Outros' }] } },
      { name: 'active', label: 'Ativo', type: 'checkbox', col: true },
    ],
  },
  'calendar-categories': {
    title: 'Categorias do calendário', singular: 'categoria', endpoint: '/api/admin/calendar/categories',
    defaults: { colorPrimary: '#6366f1' },
    fields: [{ name: 'name', label: 'Nome', required: true, col: true }, { name: 'colorPrimary', label: 'Cor', type: 'color', col: true }],
  },
  manuals: {
    title: 'Manuais', singular: 'manual', endpoint: '/api/admin/manuals',
    defaults: { mediaType: 'pdf', sortOrder: 0 },
    fields: [
      { name: 'title', label: 'Título', required: true, col: true },
      { name: 'category', label: 'Categoria', type: 'select', required: true, col: true, optionsFrom: { url: '/api/admin/manual-categories', value: 'key', label: 'title' } },
      { name: 'description', label: 'Descrição', type: 'textarea' },
      { name: 'mediaType', label: 'Tipo', type: 'select', required: true, col: true, options: [{ value: 'pdf', label: 'PDF' }, { value: 'video', label: 'Vídeo' }] },
      { name: 'pdfPath', label: 'PDF (upload)', type: 'pdf', folder: 'manuals', filenameField: 'pdfFilename' },
      { name: 'pdfUrl', label: 'PDF (link externo)' },
      { name: 'videoUrl', label: 'Vídeo (YouTube/Vimeo)' },
      { name: 'imagePath', label: 'Capa', type: 'image', folder: 'manuals', filenameField: 'imageFilename' },
      { name: 'sortOrder', label: 'Ordem', type: 'number' },
    ],
  },
  'manual-videos': {
    title: 'Vídeos dos manuais', singular: 'vídeo', endpoint: '/api/admin/manual-videos',
    defaults: { sortOrder: 0 },
    fields: [
      { name: 'title', label: 'Título', required: true, col: true },
      { name: 'category', label: 'Categoria', type: 'select', required: true, col: true, optionsFrom: { url: '/api/admin/manual-categories', value: 'key', label: 'title' } },
      { name: 'videoUrl', label: 'URL do vídeo' },
      { name: 'sortOrder', label: 'Ordem', type: 'number' },
    ],
  },
  'manual-categories': {
    title: 'Categorias de manuais', singular: 'categoria', endpoint: '/api/admin/manual-categories', idField: 'key',
    defaults: { sortOrder: 0 },
    fields: [
      { name: 'key', label: 'Chave', required: true, col: true, createOnly: true, help: 'Só letras minúsculas, números, _ e -. Não muda depois.' },
      { name: 'title', label: 'Título', required: true, col: true },
      { name: 'manualsTitle', label: 'Título da seção de manuais' },
      { name: 'videosTitle', label: 'Título da seção de vídeos' },
      { name: 'sortOrder', label: 'Ordem', type: 'number', col: true },
    ],
  },
  users: {
    title: 'Usuários', singular: 'usuário', endpoint: '/api/admin/users', adminOnly: true,
    defaults: { role: 'editor', active: true },
    fields: [
      { name: 'username', label: 'Usuário', required: true, col: true },
      { name: 'name', label: 'Nome', col: true },
      { name: 'email', label: 'E-mail', type: 'email', required: true, col: true },
      { name: 'role', label: 'Papel', type: 'select', required: true, col: true, options: [{ value: 'editor', label: 'Editor' }, { value: 'admin', label: 'Administrador' }] },
      { name: 'password', label: 'Senha', type: 'password', help: 'Deixe vazio para manter a atual (mínimo 8 caracteres).' },
      { name: 'passwordConfirmation', label: 'Confirmar senha', type: 'password' },
      { name: 'active', label: 'Ativo', type: 'checkbox', col: true },
    ],
  },
}
