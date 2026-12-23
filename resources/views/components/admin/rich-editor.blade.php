@props(['model', 'value' => '', 'height' => 500])
{{--
    TinyMCE 7 (pt_BR) bound to a Livewire property, like the legacy pages/sobre/news
    editors. Usage: <x-admin.rich-editor model="form.content_html" :value="$form['content_html']" />
    Content syncs to Livewire (deferred) on every change; images/PDFs go to
    route('admin.editor.upload'). wire:ignore keeps Livewire from clobbering the
    editor DOM; Alpine's destroy() removes the instance when the field leaves the page.

    TinyMCE's own script is loaded lazily, right here, the first time any editor on the
    page actually mounts — not from the admin layout's <head> (every admin page used to
    pay for a ~500KB+ blocking CDN script even when it had no rich editor at all). A
    shared window-level promise avoids loading it twice if several editors appear.
--}}
<div wire:ignore
     x-data="{
        editor: null,
        loadTinyMCE() {
            if (window.tinymce) return Promise.resolve();
            if (!window.__tinymceLoading) {
                window.__tinymceLoading = new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js';
                    script.referrerPolicy = 'origin';
                    script.onload = resolve;
                    script.onerror = reject;
                    document.head.appendChild(script);
                });
            }
            return window.__tinymceLoading;
        },
        init() {
            this.loadTinyMCE().then(() => this.initEditor());
        },
        initEditor() {
            const upload = (file) => {
                const fd = new FormData();
                fd.append('file', file, file.name);
                return fetch(@js(route('admin.editor.upload')), {
                    method: 'POST', body: fd, credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': @js(csrf_token()), 'Accept': 'application/json' },
                }).then(r => r.json());
            };
            tinymce.init({
                target: this.$refs.textarea,
                license_key: 'gpl',
                language: 'pt_BR',
                language_url: 'https://cdn.jsdelivr.net/npm/tinymce-i18n@25.1.27/langs7/pt_BR.js',
                height: {{ (int) $height }},
                menubar: 'file edit view insert format tools',
                plugins: ['advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview', 'anchor', 'searchreplace',
                          'visualblocks', 'code', 'fullscreen', 'insertdatetime', 'media', 'table', 'wordcount', 'emoticons'],
                toolbar: 'undo redo | styles | bold italic underline strikethrough | forecolor backcolor | ' +
                         'alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | ' +
                         'link image media | table | code fullscreen | removeformat',
                image_title: true,
                automatic_uploads: true,
                convert_urls: false,
                file_picker_types: 'image file',
                images_upload_handler: (blobInfo) => upload(blobInfo.blob()).then(d => d.location ? d.location : Promise.reject({ message: d.error || 'Erro no upload', remove: true })),
                file_picker_callback: (callback, value, meta) => {
                    const input = document.createElement('input');
                    input.type = 'file';
                    input.accept = meta.filetype === 'image' ? 'image/*' : 'application/pdf,image/*';
                    input.onchange = () => upload(input.files[0]).then(d => d.location ? callback(d.location, { title: input.files[0].name }) : alert(d.error || 'Erro no upload'));
                    input.click();
                },
                content_style: 'body { font-family: \'Segoe UI\', sans-serif; font-size: 15px; line-height: 1.6; padding: 16px; }',
                promotion: false,
                branding: false,
                setup: (ed) => {
                    this.editor = ed;
                    ed.on('change input undo redo keyup', () => $wire.$set(@js($model), ed.getContent(), false));
                },
            });
        },
        destroy() { if (this.editor) { this.editor.remove(); } },
     }">
    <textarea x-ref="textarea" style="min-height:{{ (int) $height }}px;width:100%">{{ $value }}</textarea>
</div>
