import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('siteGallery', (images) => ({
    images,
    active: null,
    previousOverflow: '',

    get current() {
        return this.active === null ? null : this.images[this.active];
    },

    get position() {
        return this.active === null ? '' : `Photo ${this.active + 1} of ${this.images.length}`;
    },

    show(index) {
        this.active = index;
        this.previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        this.$refs.viewer.showModal();
    },

    previous() {
        this.active = (this.active - 1 + this.images.length) % this.images.length;
    },

    next() {
        this.active = (this.active + 1) % this.images.length;
    },

    restore() {
        document.body.style.overflow = this.previousOverflow;
        this.active = null;
    },
}));

Alpine.start();
