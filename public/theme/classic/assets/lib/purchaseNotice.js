import { h, raw, icon } from './dom.js';
import { t } from './i18n.js';
import { api } from './api.js?v=1.7.5.2685.2237';
import { button, modal } from './ui.js';

let activePromise = null;

async function fetchPurchaseNotices() {
    try {
        const response = await api.get('/guest/notice/purchase');
        return response && Array.isArray(response.data) ? response.data : [];
    } catch (error) {
        // 提醒失败不应阻塞购买流程。
        return [];
    }
}

function noticeContent(notice) {
    return h('section', { class: 'purchase-notice-item' },
        h('div', { class: 'notice-content' }, raw(notice.content || ''))
    );
}

export function showPurchaseNotice() {
    if (activePromise) return activePromise;
    activePromise = (async () => {
        const notices = await fetchPurchaseNotices();
        if (!notices.length) return true;
        return new Promise(resolve => {
            let settled = false;
            let controller = null;
            const finish = value => {
                if (settled) return;
                settled = true;
                if (controller) controller.close();
                resolve(value);
            };
            controller = modal({
                title: '',
                closable: false,
                width: 'narrow',
                body: h('div', { class: 'purchase-notice' },
                    h('div', { class: 'purchase-notice-tip' },
                        icon('alert-circle', 18),
                        h('span', {}, t('下单前请确认以下内容'))
                    ),
                    notices.map(noticeContent)
                ),
                footer: [
                    h('button', {
                        class: 'btn',
                        type: 'button',
                        onClick: () => finish(false)
                    }, t('取消')),
                    button(t('继续购买'), {
                        type: 'primary',
                        onClick: () => finish(true)
                    })
                ],
                onClose: () => {
                    if (!settled) {
                        settled = true;
                        resolve(false);
                    }
                }
            });
            if (controller.el) controller.el.classList.add('purchase-notice-modal');
            if (controller.el && controller.el.parentElement) {
                controller.el.parentElement.classList.add('purchase-notice-mask');
            }
        });
    })().finally(() => {
        activePromise = null;
    });
    return activePromise;
}
