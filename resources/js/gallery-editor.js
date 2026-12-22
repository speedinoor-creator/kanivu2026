const clamp = (value, limit) => Math.max(-limit, Math.min(limit, value));

export default function galleryEditor(uploadLimit) {
    let image, file, drag, loadId = 0;

    return {
        filter: '',
        homeTarget: null,
        editing: false,
        busy: false,
        loading: false,
        ready: false,
        cropping: false,
        dragging: false,
        error: '',
        ratio: 0,
        zoom: 1,
        rotation: 0,
        mirror: false,
        x: 0,
        y: 0,
        dimensions: '',

        openHomeImage(target) {
            this.openEditor(null, target);
            if (target.src) this.load(target.src);
        },

        openEditor(photo = null, target = null) {
            this.homeTarget = target;
            const form = this.$refs.form;
            form.reset();
            this.editing = !!photo;
            form.action = photo?.url ?? form.dataset.create;
            this.error = '';
            this.dragging = false;
            this.cropping = false;
            if (photo) {
                for (const name of ['title', 'caption', 'category', 'event_date']) {
                    form.elements[name].value = photo[name] ?? '';
                }
                form.elements.is_featured.checked = photo.is_featured;
                this.load(photo.image);
            }
            this.$refs.dialog.showModal();
            this.$refs.dialog.scrollTop = 0;
        },

        clearImage() {
            loadId++;
            image = file = drag = null;
            this.ready = this.loading = this.cropping = false;
            this.$refs.canvas.width = 0;
        },

        chooseFile(candidate) {
            this.dragging = false;
            if (!candidate || this.busy) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(candidate.type) || candidate.size > 20 * 1024 ** 2) {
                this.error = 'Choose a JPG, PNG or WebP photo up to 20 MB.';
                return;
            }
            this.load(URL.createObjectURL(candidate), candidate);
        },

        async load(url, candidate = null) {
            const id = ++loadId;
            this.error = '';
            this.loading = true;
            try {
                const source = new Image();
                source.crossOrigin = 'anonymous';
                source.src = url;
                await source.decode();
                if (id !== loadId) return;
                image = source;
                file = candidate;
                this.ready = true;
                this.cropping = false;
                this.reset();
            } catch {
                if (id === loadId) this.error = 'Cannot preview this image. Choose another photo or try again.';
            } finally {
                if (candidate) URL.revokeObjectURL(url);
                if (id === loadId) this.loading = false;
            }
        },

        reset() {
            this.zoom = 1;
            this.rotation = this.ratio = this.x = this.y = 0;
            this.mirror = false;
            this.draw();
        },

        rotate() {
            this.rotation = (this.rotation + 90) % 360;
            this.x = this.y = 0;
            this.draw();
        },

        // Pan offsets are fractions of the crop frame, shared by the preview and full export.
        draw(canvas = this.$refs.canvas, maxSide = 960) {
            if (!image) return;
            const sideways = this.rotation % 180 !== 0;
            const width = sideways ? image.naturalHeight : image.naturalWidth;
            const height = sideways ? image.naturalWidth : image.naturalHeight;
            const aspect = this.ratio || width / height;
            const frameWidth = Math.min(width, height * aspect) / this.zoom;
            const frameHeight = frameWidth / aspect;
            const scale = Math.min(1, maxSide / Math.max(frameWidth, frameHeight));
            canvas.width = Math.max(1, Math.round(frameWidth * scale));
            canvas.height = Math.max(1, Math.round(frameHeight * scale));
            this.x = clamp(this.x, Math.max(0, (width / frameWidth - 1) / 2));
            this.y = clamp(this.y, Math.max(0, (height / frameHeight - 1) / 2));
            this.dimensions = Math.round(frameWidth) + ' × ' + Math.round(frameHeight) + ' px';

            const ctx = canvas.getContext('2d');
            ctx.imageSmoothingQuality = 'high';
            ctx.translate(canvas.width * (0.5 + this.x), canvas.height * (0.5 + this.y));
            ctx.scale((this.mirror ? -1 : 1) * canvas.width / frameWidth, canvas.height / frameHeight);
            ctx.rotate(this.rotation * Math.PI / 180);
            ctx.drawImage(image, -image.naturalWidth / 2, -image.naturalHeight / 2);
        },

        startPan(event) {
            if (!this.cropping || !event.isPrimary) return;
            event.currentTarget.setPointerCapture(event.pointerId);
            drag = { id: event.pointerId, x: event.clientX, y: event.clientY };
        },

        pan(event) {
            if (drag?.id !== event.pointerId) return;
            this.x += (event.clientX - drag.x) / event.currentTarget.clientWidth;
            this.y += (event.clientY - drag.y) / event.currentTarget.clientHeight;
            drag.x = event.clientX;
            drag.y = event.clientY;
            this.draw();
        },

        stopPan() {
            drag = null;
        },

        nudge(event) {
            if (!this.cropping || !event.key.startsWith('Arrow')) return;
            event.preventDefault();
            this.x += ({ ArrowLeft: -0.025, ArrowRight: 0.025 })[event.key] ?? 0;
            this.y += ({ ArrowUp: -0.025, ArrowDown: 0.025 })[event.key] ?? 0;
            this.draw();
        },

        async exportImage() {
            const changed = this.zoom !== 1 || this.ratio || this.rotation || this.mirror;
            if (!changed && (!file || file.size <= uploadLimit)) return file;
            const canvas = document.createElement('canvas');
            for (const size of [2400, 1920, 1440, 1080, 720]) {
                this.draw(canvas, size);
                const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/webp', 0.9));
                if (blob && blob.size <= uploadLimit) {
                    return new File([blob], blob.type === 'image/webp' ? 'photo.webp' : 'photo.png', { type: blob.type });
                }
            }
            throw new Error('This photo is too large to save. Try a smaller crop.');
        },

        async save() {
            if (this.busy || this.loading) return;
            if (!this.editing && !this.ready) {
                this.error = 'Choose a photo before uploading.';
                return;
            }
            this.busy = true;
            this.error = '';
            try {
                const form = this.$refs.form;
                const data = new FormData(form);
                if (this.editing) data.set('_method', 'PATCH');
                const photo = this.ready ? await this.exportImage() : null;
                if (this.homeTarget) {
                    if (photo) this.homeTarget.apply(photo);
                    this.busy = false;
                    this.$refs.dialog.close();
                    return;
                }
                if (photo) data.set('image', photo);
                const response = await fetch(form.action, {
                    method: 'POST', body: data, headers: { Accept: 'application/json' },
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.redirect) {
                    if (response.status === 419) throw new Error('Your session expired. Refresh the page and sign in again.');
                    throw new Error(Object.values(result.errors ?? {}).flat()[0] ?? 'Could not save the photo. Please try again.');
                }
                window.location.assign(result.redirect);
            } catch (error) {
                this.error = error.message;
                this.busy = false;
            }
        },
    };
}
