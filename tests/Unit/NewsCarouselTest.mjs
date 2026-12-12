import assert from 'node:assert/strict';
import { test } from 'node:test';
import newsCarousel from '../../resources/js/news-carousel.js';

function carousel(t, reducedMotion = false, url = 'http://localhost:8000/') {
    const originalWindow = globalThis.window;
    const originalDocument = globalThis.document;
    globalThis.window = { matchMedia: () => ({ matches: reducedMotion }), location: new URL(url), dispatchEvent: () => {} };
    globalThis.document = { hidden: false };
    t.mock.timers.enable({ apis: ['setInterval'] });
    const component = newsCarousel(5);
    component.$dispatch = () => {};
    component.init();
    t.after(() => {
        component.destroy();
        globalThis.window = originalWindow;
        globalThis.document = originalDocument;
    });
    return component;
}

test('carousel advances after 6.5 seconds and wraps after the last group', (t) => {
    const component = carousel(t);
    t.mock.timers.tick(6499);
    assert.equal(component.page, 0);
    t.mock.timers.tick(1);
    assert.equal(component.page, 1);
    t.mock.timers.tick(6500 * 4);
    assert.equal(component.page, 0);
});

test('opening news pauses rotation and closing it resumes with a full duration', (t) => {
    const component = carousel(t);
    component.open(42);
    t.mock.timers.tick(6500 * 2);
    assert.equal(component.page, 0);
    component.closed('news-reading');
    t.mock.timers.tick(6499);
    assert.equal(component.page, 0);
    t.mock.timers.tick(1);
    assert.equal(component.page, 1);
});

test('manual pause survives opening and closing news until the user continues', (t) => {
    const component = carousel(t);
    component.togglePause();
    component.open(42);
    component.closed('news-reading');
    t.mock.timers.tick(6500 * 2);
    assert.equal(component.page, 0);
    component.togglePause();
    t.mock.timers.tick(6500);
    assert.equal(component.page, 1);
});

test('arrows and page dots change groups without pausing automatic rotation', (t) => {
    const component = carousel(t);
    component.previous();
    assert.equal(component.page, 4);
    component.next();
    assert.equal(component.page, 0);
    component.goTo(2);
    t.mock.timers.tick(6500);
    assert.equal(component.page, 3);
    assert.equal(component.manualPaused, false);
});

test('closing another modal does not resume news while it is still open', (t) => {
    const component = carousel(t);
    component.open(42);
    component.closed('login-prompt');
    t.mock.timers.tick(6500);
    assert.equal(component.page, 0);
    assert.equal(component.reading, true);
});

test('reduced motion starts paused and can be explicitly continued', (t) => {
    const component = carousel(t, true);
    t.mock.timers.tick(6500);
    assert.equal(component.page, 0);
    component.togglePause();
    t.mock.timers.tick(6500);
    assert.equal(component.page, 1);
});

test('after login deep link reopens a saved article popup without adding it to daily cards', async (t) => {
    const component = carousel(t, false, 'http://localhost:8000/?berita=91#berita');
    let opened;
    globalThis.window.dispatchEvent = (event) => { opened = event.detail; };
    const deepLinkCarousel = newsCarousel(5, [91, 108]);
    deepLinkCarousel.init();
    await Promise.resolve();

    assert.equal(deepLinkCarousel.selected, 91);
    assert.equal(deepLinkCarousel.reading, true);
    assert.equal(opened, 'news-reading');
    deepLinkCarousel.destroy();
    component.destroy();
});

test('an expired article ID cannot be restored into the popup by a stale link', (t) => {
    const component = carousel(t, false, 'http://localhost:8000/?berita=91#berita');
    assert.equal(component.selected, null);
    assert.equal(component.reading, false);
});
