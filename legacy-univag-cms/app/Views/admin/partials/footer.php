    </main>

<!-- ── Icon Picker Modal ──────────────────────────────────────────────── -->
<div id="icon-picker" class="imodal" hidden role="dialog" aria-modal="true" aria-label="Escolher ícone">
    <div class="imodal__backdrop" onclick="iconPickerClose()"></div>
    <div class="imodal__box">
        <div class="imodal__header">
            <h3 class="imodal__title">Ícone</h3>
            <div class="imodal__search-wrap">
                <i class="bi bi-search imodal__search-icon"></i>
                <input type="search" id="icon-search" class="imodal__search" placeholder="Buscar ícone…" autocomplete="off">
            </div>
            <button type="button" class="imodal__close" onclick="iconPickerClose()" aria-label="Fechar">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="imodal__count" id="icon-count"></div>
        <div class="imodal__grid" id="icon-grid"></div>
        <div class="imodal__footer">
            <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm" onclick="iconPickerSelect('')">
                <i class="bi bi-x-circle"></i> Remover ícone
            </button>
        </div>
    </div>
</div>

<script>
// ── Image remove / undo helpers ────────────────────────────────────────
function imgRemove(wrapId, cbId) {
    var wrap = document.getElementById(wrapId);
    var cb   = document.getElementById(cbId);
    if (!wrap || !cb) return;
    cb.checked = true;
    wrap.classList.add('admin-img-wrap--removing');
}
function imgUndo(wrapId, cbId) {
    var wrap = document.getElementById(wrapId);
    var cb   = document.getElementById(cbId);
    if (!wrap || !cb) return;
    cb.checked = false;
    wrap.classList.remove('admin-img-wrap--removing');
}

// ── Bootstrap Icons — lista curada ~250 ícones ─────────────────────────
const ICON_LIST = [
  // Pessoas & comunicação
  'person','person-fill','person-circle','person-badge-fill','people','people-fill',
  'telephone','telephone-fill','telephone-inbound-fill','telephone-outbound-fill',
  'chat','chat-fill','chat-dots','chat-dots-fill','chat-left-dots-fill','chat-square-dots-fill',
  'envelope','envelope-fill','envelope-open-fill','envelope-at-fill','mailbox','mailbox2-fill',
  // Localização & navegação
  'house','house-fill','house-door','house-door-fill',
  'geo-alt','geo-alt-fill','map','map-fill','pin-map','pin-map-fill',
  'compass','compass-fill','signpost','signpost-fill','signpost-2','signpost-2-fill',
  'arrow-right-circle-fill','arrow-left-circle-fill','arrow-up-circle-fill','arrow-down-circle-fill',
  // Mídia
  'play-circle','play-circle-fill','pause-circle','pause-circle-fill','stop-circle','stop-circle-fill',
  'camera','camera-fill','camera-video','camera-video-fill',
  'image','image-fill','images','film','music-note-beamed','music-note-list',
  'mic','mic-fill','volume-up','volume-up-fill','broadcast','broadcast-pin',
  // Arquivos & documentos
  'file-earmark','file-earmark-fill','file-earmark-text','file-earmark-text-fill',
  'file-earmark-pdf','file-earmark-pdf-fill','file-earmark-word-fill','file-earmark-excel-fill',
  'file-earmark-zip-fill','file-earmark-image-fill','file-earmark-play-fill',
  'folder','folder-fill','folder-open','folder-open-fill',
  'download','upload','cloud-download-fill','cloud-upload-fill','cloud-check-fill',
  // Negócios & trabalho
  'briefcase','briefcase-fill','building','buildings','bank','bank2',
  'calendar','calendar-fill','calendar-event-fill','calendar-check-fill','calendar-date-fill',
  'clock','clock-fill','alarm','alarm-fill','stopwatch','stopwatch-fill',
  'graph-up','graph-up-arrow','graph-down-arrow','bar-chart','bar-chart-fill','pie-chart','pie-chart-fill',
  'clipboard','clipboard-fill','clipboard-data-fill','clipboard-check-fill',
  'printer','printer-fill','display','display-fill','laptop','tablet','phone',
  // Educação
  'book','book-fill','bookmarks','bookmarks-fill','bookmark','bookmark-fill','bookmark-star-fill',
  'journal','journal-fill','journal-text','journal-bookmark-fill',
  'mortarboard','mortarboard-fill','pencil','pencil-fill','pencil-square',
  'pen','pen-fill','eraser','eraser-fill','ruler','rulers',
  'award','award-fill','trophy','trophy-fill','patch-check','patch-check-fill','patch-star-fill',
  // UI & ações
  'star','star-fill','heart','heart-fill','hand-thumbs-up-fill','hand-thumbs-down-fill',
  'search','search-heart-fill','zoom-in','zoom-out',
  'plus-circle-fill','dash-circle-fill','check-circle-fill','x-circle-fill',
  'info-circle','info-circle-fill','exclamation-circle-fill','exclamation-triangle-fill',
  'question-circle','question-circle-fill',
  'gear','gear-fill','sliders','sliders2','tools','wrench','wrench-adjustable-fill',
  'lock','lock-fill','unlock','unlock-fill','shield','shield-fill','shield-check-fill','shield-lock-fill',
  'eye','eye-fill','eye-slash','bell','bell-fill','bell-slash-fill',
  'share','share-fill','link','link-45deg','box-arrow-up-right',
  'globe','globe2','wifi','bluetooth','router-fill','hdd-network-fill',
  // Social
  'facebook','instagram','twitter-x','linkedin','youtube','whatsapp','telegram',
  'tiktok','discord','github','slack','skype',
  // Compras & finanças
  'bag','bag-fill','cart','cart-fill','cart-check-fill',
  'credit-card','credit-card-fill','currency-dollar','currency-exchange',
  'cash','cash-stack','wallet','wallet-fill','piggy-bank','piggy-bank-fill',
  'tag','tag-fill','tags','tags-fill','percent','receipt','receipt-cutoff',
  // Saúde & bem-estar
  'heart-pulse','heart-pulse-fill','activity','bandaid','bandaid-fill',
  'hospital','hospital-fill','capsule','thermometer','clipboard2-pulse-fill',
  // Natureza & misc
  'flag','flag-fill','lightning','lightning-fill','fire','snow','sun','sun-fill','moon','moon-fill',
  'tree','tree-fill','flower1','flower2','droplet','droplet-fill',
  'emoji-smile','emoji-smile-fill','emoji-heart-eyes-fill','emoji-laughing-fill',
  'send','send-fill','reply','reply-fill','forward','forward-fill',
  'three-dots','three-dots-vertical','grid','grid-fill','list-ul','list-ol',
  'newspaper','rss','rss-fill','qr-code','qr-code-scan','barcode',
  'recycle','infinity','hourglass-split','hourglass-bottom',
  'cpu','cpu-fill','robot','robot-fill','magic','magic-2','stars',
];

let _activeInput  = null;
let _activePreview = null;
let _renderTimer  = null;

function iconPickerOpen(inputId, previewId) {
    _activeInput   = document.getElementById(inputId);
    _activePreview = previewId ? document.getElementById(previewId) : null;
    const modal = document.getElementById('icon-picker');
    const search = document.getElementById('icon-search');
    modal.removeAttribute('hidden');
    search.value = '';
    _renderIcons('');
    search.focus();
    document.addEventListener('keydown', _pickerEsc);
}

function iconPickerClose() {
    document.getElementById('icon-picker').setAttribute('hidden', '');
    _activeInput = _activePreview = null;
    document.removeEventListener('keydown', _pickerEsc);
}

function iconPickerSelect(value) {
    if (_activeInput) {
        _activeInput.value = value;
        _activeInput.dispatchEvent(new Event('change'));
    }
    if (_activePreview) {
        _activePreview.className = value ? 'bi ' + value + ' admin-icon-preview__icon' : '';
        _activePreview.closest('.admin-icon-preview').dataset.empty = value ? '' : '1';
    }
    iconPickerClose();
}

function _pickerEsc(e) {
    if (e.key === 'Escape') iconPickerClose();
}

function _renderIcons(filter) {
    const grid = document.getElementById('icon-grid');
    const countEl = document.getElementById('icon-count');
    const q = filter.trim().toLowerCase();
    const list = q ? ICON_LIST.filter(n => n.includes(q)) : ICON_LIST;
    countEl.textContent = list.length + ' ícone' + (list.length !== 1 ? 's' : '');
    grid.innerHTML = list.map(name =>
        '<button type="button" class="imodal-icon" onclick="iconPickerSelect(\'bi-' + name + '\')" title="bi-' + name + '">' +
        '<i class="bi bi-' + name + '"></i>' +
        '<span>' + name + '</span>' +
        '</button>'
    ).join('');
}

document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('icon-search');
    if (!search) return;
    search.addEventListener('input', function () {
        clearTimeout(_renderTimer);
        _renderTimer = setTimeout(() => _renderIcons(this.value), 180);
    });
});
</script>

<script>
// ── PDF file input live preview ─────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[type="file"][accept*="pdf"]').forEach(function (input) {
        input.addEventListener('change', function () {
            if (!this.files.length) return;
            var wrap  = this.closest('.admin-img-wrap');
            var label = this.closest('label.admin-img-upload__preview');
            if (!label) return;
            var icon = label.querySelector('i');
            if (icon) {
                icon.className = 'bi bi-file-earmark-pdf-fill';
                icon.style.fontSize = '1.8rem';
                icon.style.color = '#dc2626';
            }
            // Cancel any pending removal
            if (wrap) {
                wrap.classList.remove('admin-img-wrap--removing');
                var cb = wrap.querySelector('input[type="checkbox"]');
                if (cb) cb.checked = false;
            }
        });
    });
    // Generic image file input live preview
    document.querySelectorAll('label.admin-img-upload__preview input[type="file"]:not([accept*="pdf"])').forEach(function (input) {
        input.addEventListener('change', function () {
            if (!this.files.length) return;
            var label = this.closest('label.admin-img-upload__preview');
            if (!label) return;
            var reader = new FileReader();
            reader.onload = function (e) {
                var img = label.querySelector('img');
                var icon = label.querySelector('i');
                if (!img) {
                    img = document.createElement('img');
                    img.style.cssText = 'width:100%;height:100%;object-fit:cover;';
                    label.insertBefore(img, label.firstChild);
                }
                if (icon) icon.style.display = 'none';
                img.src = e.target.result;
                img.style.display = 'block';
                // Cancel pending removal
                var wrap = label.closest('.admin-img-wrap');
                if (wrap) {
                    wrap.classList.remove('admin-img-wrap--removing');
                    var cb = wrap.querySelector('input[type="checkbox"]');
                    if (cb) cb.checked = false;
                }
            };
            reader.readAsDataURL(this.files[0]);
        });
    });
});
</script>

<script>
// Auto-inject CSRF token into all POST forms
(function () {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    if (!token) return;
    document.querySelectorAll('form[method="post"], form[method="POST"]').forEach(function (form) {
        if (form.querySelector('input[name="_csrf"]')) return;
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = '_csrf';
        input.value = token;
        form.prepend(input);
    });
})();
</script>
</body>
</html>
