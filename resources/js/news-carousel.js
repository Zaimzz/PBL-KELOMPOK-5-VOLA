export default (pages, articleIds = []) => ({
    page: 0,
    selected: null,
    manualPaused: false,
    reading: false,
    timer: null,
    get paused() {
        return this.manualPaused || this.reading;
    },
    init() {
        this.manualPaused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.startTimer();
        const articleId = Number(new URL(window.location.href).searchParams.get('berita'));

        if (articleIds.includes(articleId)) {
            queueMicrotask(() => this.open(articleId));
        }
    },
    startTimer() {
        clearInterval(this.timer);
        this.timer = setInterval(() => {
            if (!this.paused && !document.hidden) {
                this.page = (this.page + 1) % pages;
            }
        }, 6500);
    },
    togglePause() {
        this.manualPaused = !this.manualPaused;
        this.startTimer();
    },
    open(id) {
        this.reading = true;
        this.selected = id;
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'news-reading' }));
    },
    closed(name) {
        if (name !== 'news-reading') {
            return;
        }

        this.reading = false;
        this.startTimer();
    },
    goTo(page) {
        this.page = (page + pages) % pages;
        this.startTimer();
    },
    next() {
        this.goTo(this.page + 1);
    },
    previous() {
        this.goTo(this.page - 1);
    },
    destroy() {
        clearInterval(this.timer);
    },
});
