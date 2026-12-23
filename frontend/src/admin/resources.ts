export interface Option {
  value: string
  label: string
}

export type FieldType = 'text' | 'textarea' | 'number' | 'date' | 'checkbox' | 'select' | 'image' | 'pdf' | 'lines' | 'color' | 'password' | 'email' | 'icon'

export interface Field {
  name: string
  label: string
  type?: FieldType
  required?: boolean
  help?: string
  options?: Option[]
  /** Opções carregadas da API (ex.: categorias). */
  optionsFrom?: { url: string; value: string; label: string; extra?: Option[]; /** Texto da opção vazia (campo opcional, sem pré-seleção). */ blank?: string }
  /** Pasta de upload (image/pdf) e campo que guarda o nome original do arquivo. */
  folder?: string
  filenameField?: string
  /** Mostra como coluna na listagem. */
  col?: boolean
  /** Só aparece ao criar. */
  createOnly?: boolean
  /** Só administradores veem e editam (ex.: CPF). */
  adminOnly?: boolean
  /** Campo 'icon': guardar só o nome ("whatsapp") em vez de "bi-whatsapp". */
  noPrefix?: boolean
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
  /** Ações da linha numa engrenagem (menu com Editar e Excluir). */
  gear?: boolean
  /** Imagens/arquivos nomeados do site que pertencem a esta tela (aparecem acima da lista). */
  images?: { key: string; label: string; pdf?: boolean; help?: string }[]
}

export const MAT_PHASES = ['1ª Fase', '2ª Fase']
const opts = (xs: string[]): Option[] => xs.map((x) => ({ value: x, label: x }))
const people = { url: '/api/admin/materials/people', value: 'id', label: 'name', blank: '— nenhum —' }

const common: Field[] = [
  { name: 'sortOrder', label: 'Ordem', type: 'number' },
  { name: 'active', label: 'Ativo', type: 'checkbox', col: true },
]

const terms = { url: '/api/admin/ava/terms', value: 'id', label: 'name' }
const avaCourses = { url: '/api/admin/ava/courses', value: 'id', label: 'name' }
const delivery = { url: '/api/admin/ava/options/by-kind/delivery', value: 'name', label: 'name', blank: '— nenhum —' }

export const resources: Record<string, ResourceConfig> = {
  'ava-terms': {
    title: 'Períodos (Montagem AVA)', singular: 'período', endpoint: '/api/admin/ava/terms', gear: true, toggle: true,
    defaults: { active: true },
    fields: [
      { name: 'name', label: 'Período', required: true, col: true, help: 'Ex.: 2026/2.' },
      { name: 'active', label: 'Ativo', type: 'checkbox', col: true },
    ],
  },
  'ava-courses': {
    title: 'Cursos (Montagem AVA)', singular: 'curso', endpoint: '/api/admin/ava/courses', gear: true,
    defaults: { active: true },
    fields: [
      { name: 'name', label: 'Nome do curso', required: true, col: true },
      { name: 'code', label: 'Sigla', col: true, help: 'Como aparece na planilha: EDF, FONO, TAD…' },
      { name: 'area', label: 'Área do conhecimento', col: true },
      { name: 'active', label: 'Ativo', type: 'checkbox', col: true },
    ],
  },
  'ava-options': {
    title: 'Listas de opções (Montagem AVA)', singular: 'opção', endpoint: '/api/admin/ava/options', gear: true,
    defaults: { active: true, isDone: false, color: '#6b7280', sortOrder: 0, kind: 'status' },
    fields: [
      { name: 'kind', label: 'Lista', type: 'select', required: true, col: true, createOnly: true, optionsFrom: { url: '/api/admin/ava/options/kinds', value: 'kind', label: 'label' } },
      { name: 'name', label: 'Nome', required: true, col: true },
      { name: 'color', label: 'Cor', type: 'color', col: true },
      { name: 'isDone', label: 'Conta como concluído', type: 'checkbox', col: true, help: 'Usado nos percentuais do painel.' },
      { name: 'sortOrder', label: 'Ordem', type: 'number', col: true },
      { name: 'active', label: 'Ativo', type: 'checkbox', col: true, help: 'Opção inativa some das listas de escolha, mas continua nos registros antigos.' },
    ],
  },
  'ava-controls': {
    title: 'Controle por curso (Montagem AVA)', singular: 'controle', endpoint: '/api/admin/ava/controls', gear: true,
    defaults: { phase: '1' },
    fields: [
      { name: 'termId', label: 'Período', type: 'select', required: true, col: true, optionsFrom: terms },
      { name: 'phase', label: 'Fase', type: 'select', required: true, col: true, options: [{ value: '1', label: '1ª fase' }, { value: '2', label: '2ª fase' }] },
      { name: 'courseId', label: 'Curso', type: 'select', required: true, col: true, optionsFrom: avaCourses },
      { name: 'responsible', label: 'Responsável', col: true },
      { name: 'contentsReceivedAt', label: 'Recebimento dos conteúdos', type: 'date' },
      { name: 'contentsStatus', label: 'Conteúdos', type: 'select', col: true, optionsFrom: delivery },
      { name: 'offersReceivedAt', label: 'Recebimento das ofertas', type: 'date' },
      { name: 'offersStatus', label: 'Ofertas', type: 'select', col: true, optionsFrom: delivery },
      { name: 'schedulesReceivedAt', label: 'Recebimento dos cronogramas', type: 'date' },
      { name: 'schedulesStatus', label: 'Cronogramas', type: 'select', col: true, optionsFrom: delivery },
      { name: 'notes', label: 'Observações', type: 'textarea' },
    ],
  },
  'ava-term-dates': {
    title: 'Início das aulas (Montagem AVA)', singular: 'data', endpoint: '/api/admin/ava/term-dates', gear: true,
    fields: [
      { name: 'termId', label: 'Período', type: 'select', required: true, col: true, optionsFrom: terms },
      { name: 'modality', label: 'Modalidade', required: true, col: true },
      { name: 'audience', label: 'Público', col: true },
      { name: 'startDate', label: 'Início das aulas', type: 'date', col: true },
    ],
  },
  'ava-offer-formats': {
    title: 'Formato de oferta (Montagem AVA)', singular: 'formato', endpoint: '/api/admin/ava/offer-formats', gear: true,
    fields: [
      { name: 'termId', label: 'Período', type: 'select', required: true, col: true, optionsFrom: terms },
      { name: 'courseName', label: 'Curso', required: true, col: true },
      { name: 'presencialPremium', label: 'Presencial Premium (Matutino)', col: true },
      { name: 'presencialNoturno', label: 'Presencial (Noturno)', col: true },
      { name: 'semipresencial', label: 'Semipresencial', col: true },
      { name: 'eadAoVivo', label: 'EaD ao Vivo', col: true },
      { name: 'eadDigital', label: 'EaD Digital', col: true },
    ],
  },
  'mat-statuses': {
    title: 'Status (Materiais)', singular: 'status', endpoint: '/api/admin/materials/statuses', gear: true, toggle: true,
    defaults: { active: true, isDone: false, color: '#6b7280', sortOrder: 0 },
    fields: [
      { name: 'name', label: 'Nome', required: true, col: true },
      { name: 'color', label: 'Cor', type: 'color', col: true },
      { name: 'isDone', label: 'Conta como concluído', type: 'checkbox', col: true, help: 'Usado no percentual de andamento do painel.' },
      { name: 'sortOrder', label: 'Ordem', type: 'number', col: true },
      { name: 'active', label: 'Ativo', type: 'checkbox', col: true, help: 'Status inativo some das listas de escolha, mas continua nos registros antigos.' },
    ],
  },
  'mat-courses': {
    title: 'Cursos (Materiais)', singular: 'curso', endpoint: '/api/admin/materials/courses', gear: true, noDelete: false,
    defaults: { active: true },
    fields: [
      { name: 'name', label: 'Nome do curso', required: true, col: true },
      { name: 'active', label: 'Ativo', type: 'checkbox', col: true },
    ],
  },
  'mat-people': {
    title: 'Autores e equipe', singular: 'pessoa', endpoint: '/api/admin/materials/people', gear: true,
    defaults: { active: true, role: 'autor' },
    fields: [
      { name: 'name', label: 'Nome', required: true, col: true },
      { name: 'role', label: 'Função', type: 'select', required: true, col: true, options: [{ value: 'autor', label: 'Autor(a)' }, { value: 'designer', label: 'Designer' }, { value: 'redator', label: 'Redator(a)' }] },
      { name: 'email', label: 'E-mail', type: 'email', col: true },
      { name: 'cpf', label: 'CPF', adminOnly: true, help: 'Dado pessoal (LGPD): visível só para administradores.' },
      { name: 'active', label: 'Ativo', type: 'checkbox', col: true },
    ],
  },
  'mat-disciplines': {
    title: 'Disciplinas (Materiais)', singular: 'disciplina', endpoint: '/api/admin/materials/disciplines', gear: true,
    defaults: { status: 'Pendente' },
    fields: [
      { name: 'courseId', label: 'Curso', type: 'select', required: true, col: true, optionsFrom: { url: '/api/admin/materials/courses', value: 'id', label: 'name' } },
      { name: 'name', label: 'Disciplina', required: true, col: true },
      { name: 'authorId', label: 'Autor(a)', type: 'select', col: true, optionsFrom: people },
      { name: 'designerId', label: 'Designer', type: 'select', col: true, optionsFrom: people },
      { name: 'workloadHours', label: 'Carga horária (h)', type: 'number' },
      { name: 'phase', label: 'Fase', type: 'select', options: [{ value: '', label: '—' }, ...opts(MAT_PHASES)] },
      { name: 'deadlineText', label: 'Prazo', help: 'Como na planilha, ex.: 2026/2 ou 2024/2-1 (Agosto).', col: true },
      { name: 'status', label: 'Status', type: 'select', col: true, optionsFrom: { url: '/api/admin/materials/statuses', value: 'name', label: 'name' } },
      { name: 'plannedContents', label: 'Quantidade de conteúdos prevista', type: 'number' },
      { name: 'folderPath', label: 'Pasta dos arquivos' },
      { name: 'notes', label: 'Observações', type: 'textarea' },
    ],
  },
  modalities: {
    title: 'Modalidades', singular: 'modalidade', endpoint: '/api/admin/modalities', gear: true, toggle: true,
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
    title: 'Notícias', singular: 'notícia', endpoint: '/api/admin/news', gear: true, toggle: true, featured: true,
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
    title: 'Cartões de atendimento', singular: 'cartão', endpoint: '/api/admin/contact-cards', gear: true, toggle: true,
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
    title: 'Tutores', singular: 'tutor', endpoint: '/api/admin/tutors', gear: true, toggle: true,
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
    title: 'Nivelamento', singular: 'curso', endpoint: '/api/admin/nivelamento', gear: true, toggle: true,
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
    title: 'Perguntas frequentes', singular: 'pergunta', endpoint: '/api/admin/faqs', gear: true, toggle: true,
    defaults: { active: true, sortOrder: 0 },
    fields: [
      { name: 'question', label: 'Pergunta', required: true, col: true },
      { name: 'answer', label: 'Resposta', type: 'textarea', required: true },
      { name: 'category', label: 'Categoria', type: 'select', required: true, col: true, optionsFrom: { url: '/api/admin/faq-categories', value: 'slug', label: 'name', extra: [{ value: 'other', label: 'Outros' }] } },
      ...common,
    ],
  },
  'faq-categories': {
    title: 'Categorias de FAQ', singular: 'categoria', endpoint: '/api/admin/faq-categories', gear: true,
    fields: [{ name: 'name', label: 'Nome', required: true, col: true }, { name: 'sortOrder', label: 'Ordem', type: 'number', col: true }],
  },
  'calendar-events': {
    title: 'Eventos do calendário', singular: 'evento', endpoint: '/api/admin/calendar/events', gear: true, toggle: true,
    images: [{ key: 'calendar_pdf', label: 'PDF do calendário', pdf: true }],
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
    title: 'Categorias do calendário', singular: 'categoria', endpoint: '/api/admin/calendar/categories', gear: true,
    defaults: { colorPrimary: '#6366f1' },
    fields: [{ name: 'name', label: 'Nome', required: true, col: true }, { name: 'colorPrimary', label: 'Cor', type: 'color', col: true }],
  },
  manuals: {
    title: 'Manuais', singular: 'manual', endpoint: '/api/admin/manuals', gear: true,
    images: [{ key: 'manuals_banner', label: 'Banner da página de manuais' }],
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
    title: 'Vídeos dos manuais', singular: 'vídeo', endpoint: '/api/admin/manual-videos', gear: true,
    defaults: { sortOrder: 0 },
    fields: [
      { name: 'title', label: 'Título', required: true, col: true },
      { name: 'category', label: 'Categoria', type: 'select', required: true, col: true, optionsFrom: { url: '/api/admin/manual-categories', value: 'key', label: 'title' } },
      { name: 'videoUrl', label: 'URL do vídeo' },
      { name: 'sortOrder', label: 'Ordem', type: 'number' },
    ],
  },
  'manual-categories': {
    title: 'Categorias de manuais', singular: 'categoria', endpoint: '/api/admin/manual-categories', gear: true, idField: 'key',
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
    title: 'Usuários', singular: 'usuário', endpoint: '/api/admin/users', gear: true, adminOnly: true,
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
