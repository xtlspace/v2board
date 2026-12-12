import { h, raw, icon } from './dom.js';
import { t } from './i18n.js';
import { api } from './api.js?v=1.7.5.2685.2237';
import { button, modal } from './ui.js';

let activePromise = null;

async function fetchHomeNotices() {
    try {
        const response = await api.get('/guest/notice/home');
        return response && Array.isArray(response.data) ? response.data : [];
    } catch (error) {
        return [];
    }
}

function noticeItem(notice) {
    return h('section', { class: 'home-notice-item' },
        h('div', { class: 'notice-content' }, raw(notice.content || ''))
    );
}

export function showHomeNotice(isActive = () => true) {
    if (activePromise) return activePromise;
    activePromise = (async () => {
        if (!isActive()) return false;
        const notices = await fetchHomeNotices();
        if (!notices.length || !isActive()) return false;
        const headerTitle = notices
            .map(notice => String(notice.title || '').trim())
            .filter(Boolean)
            .join(' · ') || t('公告');
        return new Promise(resolve => {
            let settled = false;
            let controller = null;
            const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const closeWithAnimation = () => {
                if (!controller) return;
                const mask = controller.el ? controller.el.parentElement : null;
                if (!mask || reduceMotion) {
                    controller.close();
                    return;
                }
                if (mask.classList.contains('closing')) return;
                mask.classList.add('closing');
                window.setTimeout(() => controller.close(), 200);
            };
            const finish = () => {
                if (settled) return;
                settled = true;
                closeWithAnimation();
                resolve(true);
            };
            controller = modal({
                title: '',
                closable: false,
                width: '',
                body: h('div', { class: 'home-notice' },
                    h('div', { class: 'home-notice-hero' },
                        h('span', { class: 'home-notice-icon' }, icon('info', 18)),
                        h('span', { class: 'home-notice-badge' }, headerTitle)
                    ),
                    notices.map(noticeItem)
                ),
                footer: [
                    button(t('我知道了'), {
                        type: 'primary',
                        onClick: finish
                    })
                ],
                onClose: () => {
                    if (!settled) {
                        settled = true;
                        resolve(true);
                    }
                }
            });
            if (controller.el) controller.el.classList.add('home-notice-modal');
            if (controller.el && controller.el.parentElement) {
                const mask = controller.el.parentElement;
                mask.classList.add('home-notice-mask');
                mask.addEventListener('mousedown', event => {
                    if (event.target === mask) finish();
                });
            }
        });
    })().finally(() => {
        activePromise = null;
    });
    return activePromise;
}
