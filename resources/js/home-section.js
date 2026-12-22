export default function homeSection() {
    const changes = new Map();
    return {
        saving: false,
        status: '',
        error: '',
        dirty: false,

        markDirty() {
            this.dirty = true;
            this.status = '';
        },

        changeImage(preview, file) {
            const key = preview.dataset.key;
            if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
            changes.set(key, { preview, file });
            preview.src = file ? URL.createObjectURL(file) : preview.dataset.original;
            this.markDirty();
        },

        editImage(preview) {
            this.$dispatch('edit-home-image', {
                src: preview.src,
                apply: file => this.changeImage(preview, file),
            });
        },

        async saveSection(form) {
            if (this.saving) return;
            const data = new FormData(form);
            for (const [key, { file }] of changes) {
                if (file) data.set(key, file);
                else data.set('restore_' + key, '1');
            }
            this.saving = true;
            this.error = this.status = '';
            try {
                const response = await fetch(form.action, {
                    method: 'POST', body: data, headers: { Accept: 'application/json' },
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.images) {
                    throw new Error(Object.values(result.errors ?? {}).flat()[0] ?? 'Could not save this section. Refresh the page and try again.');
                }
                for (const [key, { preview, file }] of changes) {
                    if (file) {
                        URL.revokeObjectURL(preview.src);
                        preview.src = result.images[key];
                    }
                }
                changes.clear();
                this.dirty = false;
                this.status = result.message;
            } catch (error) {
                this.error = error.message;
            } finally {
                this.saving = false;
            }
        },
    };
}
