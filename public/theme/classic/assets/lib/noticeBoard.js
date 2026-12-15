import { h, raw, formatDate, copyText, icon } from './dom.js';
import { t } from './i18n.js';
import { modal, toast } from './ui.js';

const NOTICE_DISMISS_KEY = 'classic_notice_dismissed';

export function noticeTime(notice) {
    return Number(notice.updated_at || notice.created_at || 0);
}

function noticeSignature(notice) {
    const source = [
        notice.id,
        noticeTime(notice),
        notice.title || '',
        notice.content || '',
        notice.tags || ''
    ].join('|');
    let hash = 2166136261;
    for (let index = 0; index < source.length; index += 1) {
        hash ^= source.charCodeAt(index);
        hash = Math.imul(hash, 16777619);
    }
    return `${notice.id}|${noticeTime(notice)}|${(hash >>> 0).toString(36)}`;
}

function readDismissedNotices() {
    try {
        const value = JSON.parse(localStorage.getItem(NOTICE_DISMISS_KEY) || '{}');
        return value && typeof value === 'object' ? value : {};
    } catch {
        return {};
    }
}

function isNoticeDismissed(notice) {
    const dismissed = readDismissedNotices();
    return dismissed[notice.id] === noticeSignature(notice);
}

function dismissNotice(notice) {
    try {
        const dismissed = readDismissedNotices();
        dismissed[notice.id] = noticeSignature(notice);
        localStorage.setItem(NOTICE_DISMISS_KEY, JSON.stringify(dismissed));
    } catch {
        /* localStorage may be unavailable */
    }
}

function noticeTags(notice) {
    const tags = notice && notice.tags;
    if (Array.isArray(tags)) {
        return tags.map(tag => String(tag).trim()).filter(Boolean);
    }
    return String(tags || '')
        .split(',')
        .map(tag => tag.trim())
        .filter(Boolean);
}

function isPurchaseNotice(notice) {
    return noticeTags(notice).includes('购买');
}

function isHomeNotice(notice) {
    return noticeTags(notice).includes('首页');
}

function isTicketNotice(notice) {
    return noticeTags(notice).includes('工单');
}

function visibleNotices(notices, excludeSpecial) {
    if (!excludeSpecial) return notices.slice();
    return notices.filter(notice => !isPurchaseNotice(notice) && !isHomeNotice(notice) && !isTicketNotice(notice));
}

function bindCopyableCode(body) {
    if (!body) return;
    body.querySelectorAll('.notice-content pre.notice-copy').forEach(pre => {
        if (pre.querySelector('.notice-copy-hint')) return;
        pre.appendChild(h('span', { class: 'notice-copy-hint' }, icon('copy', 12), h('span', {}, t('复制'))));
        pre.title = t('复制');
        pre.addEventListener('click', async () => {
            const code = pre.querySelector('code') || pre;
            const ok = await copyText(code.textContent || '');
            toast(ok ? t('已复制到剪贴板') : t('复制失败，请手动复制'), ok ? 'success' : 'error');
        });
    });
}

function showNotice(notice) {
    let controller = null;
    controller = modal({
        title: notice.title || t('公告详情'),
        body: h('div', {},
            h('div', { class: 'small faint mb-12' }, formatDate(noticeTime(notice), true)),
            h('div', { class: 'notice-content' }, raw(notice.content || ''))
        ),
        footer: [
            h('button', {
                class: 'btn left',
                type: 'button',
                onClick: () => {
                    dismissNotice(notice);
                    if (controller) controller.close();
                    toast(t('已设置不再弹出'));
                }
            }, t('不再显示')),
            h('button', {
                class: 'btn',
                type: 'button',
                onClick: () => {
                    if (controller) controller.close();
                }
            }, t('关闭'))
        ]
    });
    bindCopyableCode(controller.body);
}

export function showNoticeList(notices, options = {}) {
    const excludeSpecial = options.excludeSpecial !== false;
    const visible = visibleNotices(notices, excludeSpecial);
    if (!visible.length) return;
    let controller = null;
    controller = modal({
        title: '',
        closable: false,
        body: h('div', {},
            visible.map((notice, index) => h('section', {
                class: index > 0 ? 'mt-16' : ''
            },
                h('div', { class: 'notice-content' }, raw(notice.content || ''))
            ))
        ),
        footer: [
            h('button', {
                class: 'btn',
                type: 'button',
                onClick: () => {
                    if (controller) controller.close();
                }
            }, t('关闭'))
        ]
    });
    if (controller.el) controller.el.classList.add('ticket-notice-modal');
    bindCopyableCode(controller.body);
}

export function noticeBanner(notices, options = {}) {
    const excludeSpecial = options.excludeSpecial !== false;
    const visible = visibleNotices(notices, excludeSpecial);
    if (!visible.length) return null;
    const slides = visible.map(notice => h('button', {
        class: 'notice-slide',
        type: 'button',
        'aria-label': notice.title || t('公告'),
        onClick: () => showNotice(notice)
    },
        h('div', { class: 'notice-slide-inner' },
            h('span', { class: 'notice-badge' }, t('公告')),
            h('div', { class: 'notice-banner-title' }, notice.title || '')
        )
    ));

    const track = h('div', { class: 'notice-track' }, slides);
    const dots = h('div', { class: 'notice-dots' });
    let current = 0;
    let timer = null;
    let dragging = false;
    let swiping = false;
    let startX = 0;
    let startY = 0;
    let deltaX = 0;
    let suppressClick = false;

    const slideWidth = () => track.getBoundingClientRect().width || 1;

    const goTo = index => {
        if (!slides.length) return;
        current = (index + slides.length) % slides.length;
        track.style.transform = `translateX(-${current * 100}%)`;
        Array.from(dots.children).forEach((dot, dotIndex) => {
            dot.classList.toggle('active', dotIndex === current);
        });
    };

    const stop = () => {
        if (timer) {
            window.clearInterval(timer);
            timer = null;
        }
    };

    const start = () => {
        if (slides.length <= 1) return;
        stop();
        timer = window.setInterval(() => {
            if (!track.isConnected) {
                stop();
                return;
            }
            goTo(current + 1);
        }, 5000);
    };

    if (slides.length > 1) {
        slides.forEach((slide, index) => {
            dots.appendChild(h('button', {
                class: `notice-dot ${index === 0 ? 'active' : ''}`.trim(),
                type: 'button',
                'aria-label': `${index + 1}`,
                onClick: event => {
                    event.stopPropagation();
                    goTo(index);
                    start();
                }
            }));
        });

        const beginDrag = event => {
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            dragging = true;
            swiping = false;
            startX = event.clientX;
            startY = event.clientY;
            deltaX = 0;
            track.style.transition = 'none';
            track.classList.add('dragging');
            stop();
        };

        const moveDrag = event => {
            if (!dragging) return;
            const dx = event.clientX - startX;
            const dy = event.clientY - startY;
            if (!swiping) {
                if (Math.abs(dx) < 6 && Math.abs(dy) < 6) return;
                if (Math.abs(dy) > Math.abs(dx)) {
                    dragging = false;
                    track.classList.remove('dragging');
                    track.style.transition = '';
                    start();
                    return;
                }
                swiping = true;
                if (track.setPointerCapture) {
                    try {
                        track.setPointerCapture(event.pointerId);
                    } catch {
                        /* pointer may already be released */
                    }
                }
            }
            deltaX = dx;
            const width = slideWidth();
            const min = -(slides.length - 1) * width;
            let offset = -current * width + dx;
            if (offset > 0) offset *= 0.3;
            if (offset < min) offset = min + (offset - min) * 0.3;
            track.style.transform = `translateX(${offset}px)`;
        };

        const endDrag = () => {
            if (!dragging) return;
            dragging = false;
            track.classList.remove('dragging');
            track.style.transition = '';
            if (swiping && Math.abs(deltaX) > Math.min(80, slideWidth() * 0.15)) {
                goTo(current + (deltaX < 0 ? 1 : -1));
                suppressClick = true;
                window.setTimeout(() => {
                    suppressClick = false;
                }, 50);
            } else {
                goTo(current);
            }
            deltaX = 0;
            start();
        };

        track.addEventListener('pointerdown', beginDrag);
        track.addEventListener('pointermove', moveDrag);
        track.addEventListener('pointerup', endDrag);
        track.addEventListener('pointercancel', endDrag);
        track.addEventListener('click', event => {
            if (!suppressClick) return;
            event.preventDefault();
            event.stopPropagation();
        }, true);

        track.addEventListener('mouseenter', stop);
        track.addEventListener('mouseleave', () => {
            if (!dragging) start();
        });
        start();
    }

    const banner = h('section', { class: 'notice-carousel' }, track, dots);

    return banner;
}

export function autoShowNotice(notices, options = {}) {
    const excludeSpecial = options.excludeSpecial !== false;
    const visible = visibleNotices(notices, excludeSpecial);
    const notice = visible.find(item => !isNoticeDismissed(item));
    if (notice) showNotice(notice);
}
