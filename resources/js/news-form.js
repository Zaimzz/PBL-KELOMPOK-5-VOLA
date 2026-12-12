export default function newsForm(existingCover = null) {
    return {
        coverPreview: existingCover,
        coverName: existingCover ? 'Sampul saat ini' : '',
        coverError: '',
        dragging: false,
        previewObjectUrl: null,

        selectCover(file) {
            this.coverError = '';

            if (!file) {
                this.restoreCover();
                return;
            }

            if (!['image/jpeg', 'image/png', 'image/webp', 'image/avif'].includes(file.type) || file.size > 2097152) {
                this.coverError = 'Pilih gambar JPG, PNG, WebP, atau AVIF maksimal 2 MB.';
                this.$refs.coverInput.value = '';
                this.restoreCover();
                return;
            }

            this.releasePreview();
            this.previewObjectUrl = URL.createObjectURL(file);
            this.coverPreview = this.previewObjectUrl;
            this.coverName = `${file.name} (${Math.ceil(file.size / 1024)} KB)`;
        },

        dropCover(event) {
            this.dragging = false;
            const file = event.dataTransfer.files[0];

            if (!file) {
                return;
            }

            const selection = new DataTransfer();
            selection.items.add(file);
            this.$refs.coverInput.files = selection.files;
            this.selectCover(file);
        },

        clearCover() {
            this.$refs.coverInput.value = '';
            this.coverError = '';
            this.restoreCover();
        },

        restoreCover() {
            this.releasePreview();
            this.coverPreview = existingCover;
            this.coverName = existingCover ? 'Sampul saat ini' : '';
        },

        releasePreview() {
            if (this.previewObjectUrl) {
                URL.revokeObjectURL(this.previewObjectUrl);
                this.previewObjectUrl = null;
            }
        },

        destroy() {
            this.releasePreview();
        },
    };
}
