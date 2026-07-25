import './echo';
import tinymce from 'tinymce/tinymce';
import 'tinymce/models/dom';
import 'tinymce/icons/default';
import 'tinymce/themes/silver';
import 'tinymce/plugins/advlist';
import 'tinymce/plugins/anchor';
import 'tinymce/plugins/autolink';
import 'tinymce/plugins/charmap';
import 'tinymce/plugins/code';
import 'tinymce/plugins/codesample';
import 'tinymce/plugins/directionality';
import 'tinymce/plugins/emoticons';
import 'tinymce/plugins/fullscreen';
import 'tinymce/plugins/help';
import 'tinymce/plugins/image';
import 'tinymce/plugins/insertdatetime';
import 'tinymce/plugins/link';
import 'tinymce/plugins/lists';
import 'tinymce/plugins/media';
import 'tinymce/plugins/nonbreaking';
import 'tinymce/plugins/pagebreak';
import 'tinymce/plugins/preview';
import 'tinymce/plugins/quickbars';
import 'tinymce/plugins/searchreplace';
import 'tinymce/plugins/table';
import 'tinymce/plugins/visualblocks';
import 'tinymce/plugins/wordcount';
import 'tinymce/skins/ui/oxide/skin.min.css';
import '../css/editor.css';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

document.querySelectorAll('[data-menu-toggle]').forEach((button) => {
    button.addEventListener('click', () => document.body.classList.toggle('menu-open'));
});

document.querySelectorAll('[data-dialog-open]').forEach((button) => {
    button.addEventListener('click', () => document.getElementById(button.dataset.dialogOpen)?.showModal());
});

document.querySelectorAll('[data-dialog-close]').forEach((button) => {
    button.addEventListener('click', () => button.closest('dialog')?.close());
});

document.querySelectorAll('dialog').forEach((dialog) => {
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = button.parentElement.querySelector('input');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Ẩn' : 'Hiện';
    });
});

const parseData = (id) => {
    const element = document.getElementById(id);
    return element ? JSON.parse(element.textContent) : null;
};

document.querySelectorAll('[data-task-edit]').forEach((button) => {
    button.addEventListener('click', () => {
        const task = parseData(`task-data-${button.dataset.taskEdit}`);
        const dialog = document.getElementById('edit-task');
        const form = dialog?.querySelector('[data-task-edit-form]');
        if (!task || !form) return;

        form.action = task.update_url;
        ['title', 'description', 'status', 'priority', 'due_at', 'assignee_id', 'lock_version'].forEach((name) => {
            const field = form.elements[name];
            if (field) field.value = task[name] ?? '';
        });

        const deleteButton = dialog.querySelector('[data-task-delete]');
        const deleteForm = dialog.querySelector('[data-task-delete-form]');
        deleteButton.hidden = !task.can_delete;
        deleteForm.action = task.delete_url;
        dialog.showModal();
    });
});

document.querySelectorAll('[data-note-edit]').forEach((button) => {
    button.addEventListener('click', () => {
        const note = parseData(`note-data-${button.dataset.noteEdit}`);
        const dialog = document.getElementById('edit-note');
        const form = dialog?.querySelector('[data-note-edit-form]');
        if (!note || !form) return;

        form.action = note.update_url;
        ['title', 'content', 'remind_at', 'reminder_status', 'result'].forEach((name) => {
            const field = form.elements[name];
            if (field) field.value = note[name] ?? '';
        });
        form.elements.pinned_desktop.checked = note.pinned_desktop;
        const color = form.querySelector(`input[name="color"][value="${note.color}"]`);
        if (color) color.checked = true;

        const deleteButton = dialog.querySelector('[data-note-delete]');
        const deleteForm = dialog.querySelector('[data-note-delete-form]');
        deleteButton.hidden = !note.can_delete;
        deleteForm.action = note.delete_url;
        dialog.showModal();
    });
});

document.querySelectorAll('[data-user-edit]').forEach((button) => {
    button.addEventListener('click', () => {
        const user = parseData(`user-data-${button.dataset.userEdit}`);
        const dialog = document.getElementById('edit-user');
        const form = dialog?.querySelector('[data-user-edit-form]');
        if (!user || !form) return;

        form.action = user.update_url;
        form.elements.name.value = user.name;
        form.elements.email.value = user.email;
        form.elements.role_id.value = user.role_id;
        form.elements.is_active.checked = user.is_active;
        form.elements.password.value = '';
        form.elements.password_confirmation.value = '';

        const deleteButton = dialog.querySelector('[data-user-delete]');
        const deleteForm = dialog.querySelector('[data-user-delete-form]');
        deleteButton.hidden = !user.can_delete;
        deleteForm.action = user.delete_url;
        dialog.showModal();
    });
});

document.querySelectorAll('[data-task-delete], [data-user-delete], [data-note-delete]').forEach((button) => {
    button.addEventListener('click', () => {
        if (!window.confirm('Bạn chắc chắn muốn xóa? Thao tác này không thể hoàn tác.')) return;
        const selector = button.hasAttribute('data-task-delete')
            ? '[data-task-delete-form]'
            : button.hasAttribute('data-note-delete')
                ? '[data-note-delete-form]'
                : '[data-user-delete-form]';
        button.closest('dialog')?.querySelector(selector)?.requestSubmit();
    });
});

document.querySelectorAll('[data-reminder-minutes]').forEach((button) => {
    button.addEventListener('click', () => {
        const form = button.closest('form');
        const input = form?.elements.remind_at;
        if (!input) return;

        const date = new Date(Date.now() + Number(button.dataset.reminderMinutes) * 60_000);
        const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60_000);
        input.value = localDate.toISOString().slice(0, 16);
    });
});

const showToast = (message, tone = 'info') => {
    const stack = document.getElementById('toast-stack');
    if (!stack) return;
    const toast = document.createElement('div');
    toast.className = `toast toast-${tone}`;
    toast.innerHTML = `<span>${tone === 'success' ? '✓' : '↻'}</span><p>${message}</p>`;
    stack.append(toast);
    setTimeout(() => toast.classList.add('is-visible'), 20);
    setTimeout(() => {
        toast.classList.remove('is-visible');
        setTimeout(() => toast.remove(), 250);
    }, 4200);
};

if (document.body.dataset.realtime === 'true' && window.Echo) {
    const state = document.getElementById('connection-state');
    const currentUserId = Number(document.body.dataset.userId);
    const connection = window.Echo.connector.pusher.connection;

    connection.bind('state_change', ({ current }) => {
        if (!state) return;
        const online = current === 'connected';
        state.classList.toggle('is-offline', !online);
        state.querySelector('span:last-child').textContent = online ? 'Đồng bộ trực tiếp' : 'Đang kết nối lại';
    });

    window.Echo.private('work').listen('.task.changed', (event) => {
        if (Number(event.actor_id) === currentUserId) return;
        showToast(event.message, 'success');

        const editing = [...document.querySelectorAll('dialog[open]')].length > 0;
        if (!editing && (location.pathname === '/tasks' || location.pathname === '/dashboard')) {
            setTimeout(() => location.reload(), 900);
        }
    });

    window.Echo.private(`user.${currentUserId}`).listen('.sticky-note.changed', (event) => {
        window.appworkDesktop?.refreshNotes?.();

        if (event.action === 'position') return;

        const editing = [...document.querySelectorAll('dialog[open]')].length > 0;
        if (!editing && location.pathname === '/sticky-notes') {
            setTimeout(() => location.reload(), 700);
        }
    });
}

if (window.appworkDesktop && csrf) {
    window.appworkDesktop.syncContext({
        csrfToken: csrf,
        userId: Number(document.body.dataset.userId),
    }).then(() => window.appworkDesktop.refreshNotes());
}

if (new URLSearchParams(location.search).get('create') === '1') {
    document.getElementById('create-task')?.showModal();
}

if (new URLSearchParams(location.search).get('create_note') === '1') {
    document.getElementById('create-note')?.showModal();
}

const liveClock = document.getElementById('live-clock');
if (liveClock) {
    const updateClock = () => {
        liveClock.textContent = new Intl.DateTimeFormat('vi-VN', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        }).format(new Date());
    };
    updateClock();
    setInterval(updateClock, 1000);
}

const contentEditorForm = document.querySelector('[data-content-editor-form]');
if (contentEditorForm) {
    const titleInput = contentEditorForm.querySelector('[data-editor-title]');
    const slugInput = contentEditorForm.querySelector('[data-editor-slug]');
    const saveState = contentEditorForm.querySelector('[data-editor-save-state]');
    const statusSelect = contentEditorForm.querySelector('[data-editor-status]');
    const statusLabel = contentEditorForm.querySelector('[data-editor-status-label]');
    const seoTitleInput = contentEditorForm.querySelector('[data-seo-title-input]');
    const seoDescriptionInput = contentEditorForm.querySelector('[data-seo-description-input]');
    const seoTitle = contentEditorForm.querySelector('[data-seo-title]');
    const seoDescription = contentEditorForm.querySelector('[data-seo-description]');
    const seoUrl = contentEditorForm.querySelector('[data-seo-url]');
    const imageInput = contentEditorForm.querySelector('[data-editor-image]');
    const imagePreview = contentEditorForm.querySelector('[data-editor-image-preview]');
    let slugWasEdited = Boolean(slugInput?.value);

    const makeSlug = (value) => value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    const updateSeoPreview = () => {
        if (seoTitle) seoTitle.textContent = seoTitleInput?.value.trim() || titleInput?.value.trim() || 'Tiêu đề nội dung';
        if (seoDescription) {
            const excerpt = contentEditorForm.querySelector('[name="excerpt"]')?.value.trim();
            seoDescription.textContent = seoDescriptionInput?.value.trim() || excerpt || 'Mô tả nội dung sẽ hiển thị tại đây.';
        }
        if (seoUrl && slugInput) {
            const base = seoUrl.textContent.split('/').slice(0, 3).join('/');
            seoUrl.textContent = `${base}/${slugInput.value || 'duong-dan'}`;
        }
    };

    titleInput?.addEventListener('input', () => {
        if (slugInput && !slugWasEdited) slugInput.value = makeSlug(titleInput.value);
        updateSeoPreview();
    });
    slugInput?.addEventListener('input', () => {
        slugWasEdited = true;
        slugInput.value = makeSlug(slugInput.value);
        updateSeoPreview();
    });
    seoTitleInput?.addEventListener('input', updateSeoPreview);
    seoDescriptionInput?.addEventListener('input', updateSeoPreview);
    contentEditorForm.querySelector('[name="excerpt"]')?.addEventListener('input', updateSeoPreview);

    statusSelect?.addEventListener('change', () => {
        if (!statusLabel) return;
        statusLabel.textContent = statusSelect.options[statusSelect.selectedIndex].text;
        statusLabel.className = `state-chip state-${statusSelect.value}`;
    });

    imageInput?.addEventListener('input', () => {
        if (!imagePreview) return;
        imagePreview.innerHTML = '';
        imagePreview.classList.toggle('has-image', Boolean(imageInput.value.trim()));
        if (imageInput.value.trim()) {
            const image = document.createElement('img');
            image.src = imageInput.value.trim();
            image.alt = '';
            imagePreview.append(image);
        } else {
            imagePreview.innerHTML = '<span>▧</span><small>Chưa chọn ảnh</small>';
        }
    });

    contentEditorForm.addEventListener('input', () => {
        if (saveState) saveState.textContent = 'Có thay đổi chưa lưu';
        contentEditorForm.classList.add('is-dirty');
    });
    contentEditorForm.addEventListener('submit', () => {
        contentEditorForm.classList.remove('is-dirty');
        if (saveState) saveState.textContent = 'Đang lưu...';
    });

    updateSeoPreview();
}

const fullEditorTextarea = document.querySelector('[data-tinymce-editor]');
if (contentEditorForm && fullEditorTextarea) {
    const editorKind = fullEditorTextarea.dataset.editorKind || 'article';
    const editorHeight = editorKind === 'page' ? 650 : 680;
    const markFullEditorDirty = () => {
        const saveState = contentEditorForm.querySelector('[data-editor-save-state]');
        if (saveState) saveState.textContent = 'Có thay đổi chưa lưu';
        contentEditorForm.classList.add('is-dirty');
    };

    tinymce.init({
        target: fullEditorTextarea,
        license_key: 'gpl',
        height: editorHeight,
        min_height: 520,
        menubar: 'file edit view insert format tools table help',
        plugins: [
            'advlist', 'anchor', 'autolink', 'charmap', 'code', 'codesample',
            'directionality', 'emoticons', 'fullscreen', 'help', 'image',
            'insertdatetime', 'link', 'lists', 'media', 'nonbreaking',
            'pagebreak', 'preview', 'quickbars', 'searchreplace', 'table',
            'visualblocks', 'wordcount',
        ],
        toolbar: [
            'htmlsource | undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | forecolor backcolor | removeformat',
            'alignleft aligncenter alignright alignjustify | bullist numlist | outdent indent | blockquote | link image media table',
            `${editorKind === 'page' ? 'insertsection | ' : ''}searchreplace visualblocks | charmap emoticons insertdatetime | anchor pagebreak | ltr rtl | preview code fullscreen | help`,
        ],
        toolbar_mode: 'wrap',
        toolbar_sticky: false,
        statusbar: true,
        branding: false,
        promotion: false,
        resize: true,
        skin: false,
        content_css: false,
        browser_spellcheck: true,
        contextmenu: 'link image table',
        quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote',
        quickbars_insert_toolbar: false,
        image_advtab: true,
        image_caption: true,
        image_title: true,
        media_live_embeds: true,
        object_resizing: true,
        paste_data_images: false,
        relative_urls: false,
        remove_script_host: false,
        convert_urls: false,
        link_default_target: '_blank',
        link_assume_external_targets: 'https',
        table_toolbar: 'tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol',
        font_family_formats: 'Instrument Sans=Instrument Sans,Segoe UI,sans-serif; Arial=arial,helvetica,sans-serif; Georgia=georgia,palatino,serif; Times New Roman=times new roman,times,serif; Courier New=courier new,courier,monospace',
        font_size_formats: '8px 9px 10px 11px 12px 14px 16px 18px 20px 24px 28px 32px 36px 48px',
        block_formats: 'Đoạn văn=p; Tiêu đề 1=h1; Tiêu đề 2=h2; Tiêu đề 3=h3; Tiêu đề 4=h4; Trích dẫn=blockquote; Mã nguồn=pre',
        content_style: `
            body {
                margin: 28px 32px;
                color: #2c2921;
                font-family: "Instrument Sans", "Segoe UI", sans-serif;
                font-size: 15px;
                line-height: 1.75;
            }
            h1, h2, h3, h4 { color: #211e16; line-height: 1.22; letter-spacing: -.025em; }
            h1 { font-size: 34px; } h2 { font-size: 27px; } h3 { font-size: 21px; } h4 { font-size: 17px; }
            a { color: #806000; text-decoration-color: #d9b900; text-underline-offset: 3px; }
            img { max-width: 100%; height: auto; border-radius: 10px; }
            blockquote { margin: 1.4em 0; padding: 12px 18px; border-left: 4px solid #ffd300; background: #fff9d8; }
            table { width: 100%; border-collapse: collapse; }
            th, td { padding: 9px 11px; border: 1px solid #ded8ca; }
            th { background: #fff4bc; }
            pre { padding: 14px; overflow: auto; border-radius: 8px; background: #25231f; color: #f6f1e3; }
        `,
        setup(editor) {
            editor.ui.registry.addButton('htmlsource', {
                icon: 'sourcecode',
                text: 'Mã HTML',
                tooltip: 'Chỉnh sửa mã HTML',
                onAction: () => editor.execCommand('mceCodeEditor'),
            });

            if (editorKind === 'page') {
                editor.ui.registry.addButton('insertsection', {
                    icon: 'plus',
                    text: 'Khối nội dung',
                    tooltip: 'Chèn một section mới',
                    onAction: () => editor.insertContent('<section><h2>Tiêu đề khối</h2><p>Nội dung của khối.</p></section><p></p>'),
                });
            }

            editor.on('input change undo redo', () => {
                editor.save();
                markFullEditorDirty();
            });
        },
    });

    contentEditorForm.querySelector('[data-editor-open-preview]')?.addEventListener('click', () => {
        tinymce.get(fullEditorTextarea.id)?.execCommand('mcePreview');
    });

    contentEditorForm.addEventListener('submit', () => {
        tinymce.get(fullEditorTextarea.id)?.save();
    });
}

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';
