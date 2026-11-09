/**
 * Quill editor helper — shared by pages.php and news.php
 * initQuillEditor(containerEl, hiddenTextarea, uploadUrl)
 */
function initQuillEditor(containerEl, hiddenTextarea, uploadUrl) {
    const toolbarOptions = [
        [{ header: [1, 2, 3, 4, false] }],
        ['bold', 'italic', 'underline', 'strike'],
        [{ color: [] }, { background: [] }],
        [{ list: 'ordered' }, { list: 'bullet' }],
        [{ align: [] }],
        ['blockquote', 'code-block'],
        ['link', 'image', 'video'],
        ['clean']
    ];

    const quill = new Quill(containerEl, {
        theme: 'snow',
        placeholder: 'Escreva o conteúdo aqui…',
        modules: {
            toolbar: {
                container: toolbarOptions,
                handlers: {
                    image: function () {
                        const input = document.createElement('input');
                        input.type = 'file';
                        input.accept = 'image/jpeg,image/png,image/webp,image/gif';
                        input.onchange = function () {
                            const file = this.files[0];
                            if (!file) return;
                            const fd = new FormData();
                            fd.append('file', file, file.name);
                            const csrf = document.querySelector('meta[name="csrf-token"]');
                            if (csrf) fd.append('_csrf', csrf.content);
                            fetch(uploadUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                                .then(r => r.json())
                                .then(data => {
                                    if (data.location) {
                                        const range = quill.getSelection(true);
                                        quill.insertEmbed(range ? range.index : 0, 'image', data.location);
                                    } else {
                                        alert(data.error || 'Erro no upload da imagem.');
                                    }
                                })
                                .catch(() => alert('Erro de rede ao enviar imagem.'));
                        };
                        input.click();
                    }
                }
            }
        }
    });

    // Load existing content
    if (hiddenTextarea.value.trim()) {
        quill.root.innerHTML = hiddenTextarea.value;
    }

    // Sync on every change
    quill.on('text-change', function () {
        hiddenTextarea.value = quill.root.innerHTML === '<p><br></p>' ? '' : quill.root.innerHTML;
    });

    // Ensure sync on form submit
    const form = hiddenTextarea.closest('form');
    if (form) {
        form.addEventListener('submit', function () {
            hiddenTextarea.value = quill.root.innerHTML === '<p><br></p>' ? '' : quill.root.innerHTML;
        }, { once: false });
    }

    return quill;
}
