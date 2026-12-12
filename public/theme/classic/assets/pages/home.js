import { h, icon, money, raw, setCurrencySymbol } from '../lib/dom.js';
import { t } from '../lib/i18n.js';
import { api, isLoggedIn, fetchGuestConfig } from '../lib/api.js?v=1.7.5.2685.2237';
import { navigate } from '../lib/router.js';
import {
    button, emptyBlock, errorBlock, field, input, loadingBlock, modal,
    periodLabel, select, tag, toast
} from '../lib/ui.js';
import { mountRecaptcha } from './auth.js';
import { mountGlobe } from '../lib/globe.js?v=1.7.5.2685.2288';
import { showPurchaseNotice } from '../lib/purchaseNotice.js?v=1.7.5.2685.2280';
import { showHomeNotice } from '../lib/homeNotice.js?v=1.7.5.2685.2284';

const PERIODS = ['month_price', 'quarter_price', 'half_year_price', 'year_price', 'two_year_price', 'three_year_price', 'onetime_price'];
const MONTH_WEIGHT = {
    month_price: 1,
    quarter_price: 3,
    half_year_price: 6,
    year_price: 12,
    two_year_price: 24,
    three_year_price: 36
};
const isEn = window.settings && window.settings.language === 'en-US';
const tx = (zh, en) => (isEn ? en : zh);

function cloud(className) {
    const wrapper = raw(`<svg class="home-cloud ${className}" viewBox="0 0 180 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M35 82 C16 82 10 68 22 59 C18 40 40 29 57 39 C64 16 96 12 108 34 C128 24 152 38 146 57 C167 59 170 80 151 82 Z" fill="#fffdf8" stroke="#4a2c1a" stroke-width="4" stroke-linejoin="round"/>
        <path d="M46 63 C58 55 74 56 84 63" fill="none" stroke="#e4f7ff" stroke-width="3" stroke-linecap="round"/>
    </svg>`);
    return wrapper.firstElementChild;
}

function availablePeriods(plan) {
    return PERIODS.filter(period => plan[period] !== null && plan[period] !== undefined && Number(plan[period]) > 0);
}

function displayPrice(plan) {
    const periods = availablePeriods(plan);
    if (!periods.length) return null;
    let best = null;
    periods.forEach(period => {
        const price = Number(plan[period]);
        const weight = MONTH_WEIGHT[period] || 1;
        const monthly = price / weight;
        if (!best || monthly < best.monthly) best = { period, price, monthly };
    });
    return best;
}

function priceText(plan) {
    const best = displayPrice(plan);
    if (!best) return { amount: '-', unit: '' };
    if (best.period === 'onetime_price') return { amount: money(best.price), unit: tx('一次性', 'one-time') };
    return { amount: money(Math.round(best.monthly)), unit: tx('/ 月起', '/ mo') };
}

function couponDiscount(coupon, base) {
    if (!coupon) return 0;
    if (Number(coupon.type) === 1) return Math.min(base, Number(coupon.value || 0));
    if (Number(coupon.type) === 2) return Math.round(base * (Number(coupon.value || 0) / 100));
    return 0;
}

function planCard(plan, onBuy) {
    const soldOut = plan.capacity_limit !== null && plan.capacity_limit !== undefined && Number(plan.capacity_limit) <= 0;
    const price = priceText(plan);
    const description = plan.content ? raw(plan.content) : null;

    return h('article', { class: `home-plan ${soldOut ? 'is-sold-out' : ''}`.trim() },
        h('div', { class: 'home-plan-top' },
            h('div', {},
                h('h3', { class: 'home-plan-name', title: plan.name }, plan.name),
                description
                    ? h('div', { class: 'home-plan-desc' }, description)
                    : h('p', { class: 'home-plan-desc' }, soldOut ? tx('当前套餐已售罄', 'Sold out') : '')
            ),
            soldOut ? tag(tx('售罄', 'Sold out'), 'danger') : null
        ),
        h('div', { class: 'home-plan-price' },
            h('span', { class: 'amount' }, price.amount),
            h('span', { class: 'unit' }, price.unit)
        ),
        button(soldOut ? tx('已售罄', 'Sold out') : tx('立即购买', 'Buy now'), {
            type: 'primary',
            block: true,
            disabled: soldOut,
            onClick: () => onBuy(plan)
        })
    );
}

function brandVisual() {
    if (window.settings.logo) {
        return h('img', { src: window.settings.logo, alt: window.settings.title || 'V2Board' });
    }
    const iconLink = document.querySelector('link[rel~="icon"]');
    const src = iconLink && iconLink.getAttribute('href') ? iconLink.href : '/favicon.ico';
    return h('img', {
        class: 'home-brand-favicon',
        alt: '',
        style: { display: 'none' },
        onLoad: event => { event.target.style.display = 'block'; },
        onError: event => { event.target.remove(); },
        src
    });
}

function publicHeader(inviteCode = '') {
    const loggedIn = isLoggedIn();
    const registerPath = inviteCode ? `/register?code=${encodeURIComponent(inviteCode)}` : '/register';
    return h('header', { class: 'home-header' },
        h('a', { class: 'home-brand', href: '#/' },
            brandVisual(),
            h('span', { class: 'home-brand-name' }, window.settings.title || 'V2Board')
        ),
        h('nav', { class: 'home-nav' },
            h('a', { href: 'javascript:void(0);', onClick: event => scrollTo(event, 'plans') }, tx('套餐', 'Plans')),
            h('a', { href: 'javascript:void(0);', onClick: event => scrollTo(event, 'features') }, tx('优势', 'Features')),
            h('a', { href: 'javascript:void(0);', onClick: event => scrollTo(event, 'faq') }, tx('常见问题', 'FAQ'))
        ),
        h('div', { class: 'home-actions' },
            loggedIn
                ? button(tx('进入用户中心', 'Dashboard'), { type: 'primary', onClick: () => navigate('/dashboard') })
                : [
                    button(tx('登录', 'Sign in'), { onClick: () => navigate('/login') }),
                    button(tx('注册', 'Sign up'), { type: 'primary', onClick: () => navigate(registerPath) })
                ]
        )
    );
}

function scrollTo(event, id) {
    event.preventDefault();
    const node = document.getElementById(id);
    if (node) node.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function coverItems(stats) {
    return h('div', { class: 'home-stats' },
        h('div', { class: 'home-stat' },
            h('strong', {}, String(stats.nodes || 0)),
            h('span', {}, tx('全球节点', 'Nodes'))
        ),
        h('div', { class: 'home-stat' },
            h('strong', {}, String(stats.regions || 0)),
            h('span', {}, tx('覆盖地区', 'Regions'))
        )
    );
}

function openPurchase(plan, guest, initialInviteCode = '') {
    const periods = availablePeriods(plan);
    if (!periods.length) {
        toast(tx('该套餐暂不可购买', 'This plan is not available'), 'error');
        return;
    }
    let selectedPeriod = periods[0];

    const suffixes = Array.isArray(guest.email_whitelist_suffix)
        ? guest.email_whitelist_suffix.filter(Boolean)
        : [];
    const whitelist = suffixes.length > 0;
    const emailInput = input({
        type: whitelist ? 'text' : 'email',
        name: 'email',
        autocomplete: 'email',
        placeholder: t('请输入邮箱')
    });
    const suffixSelect = whitelist ? select(
        suffixes.map(suffix => ({ label: `@${suffix}`, value: suffix })),
        suffixes[0]
    ) : null;
    const emailControl = whitelist
        ? h('div', { class: 'input-group email-whitelist' }, emailInput, suffixSelect)
        : emailInput;
    const getEmail = () => {
        const value = emailInput.value.trim();
        if (!whitelist) return value;
        return `${value.split('@')[0]}@${suffixSelect.value}`;
    };

    const inviteForce = Number(guest.is_invite_force) === 1;
    const inviteInput = input({
        type: 'text',
        placeholder: inviteForce
            ? tx('请输入邀请码', 'Invitation code')
            : tx('邀请码（选填）', 'Invitation code (optional)'),
        value: initialInviteCode
    });

    let coupon = null;
    const couponInput = input({
        type: 'text',
        autocomplete: 'off',
        placeholder: tx('有优惠券？', 'Have a coupon?')
    });
    const couponResult = h('div', { class: 'field-hint' });
    couponInput.addEventListener('input', () => {
        if (!coupon) return;
        coupon = null;
        couponResult.textContent = '';
        renderSummary();
    });
    const couponButton = button(tx('验证', 'Verify'), {
        size: 'sm',
        onClick: async () => {
            const code = couponInput.value.trim();
            if (!code) {
                toast(tx('请输入优惠券', 'Please enter a coupon code'), 'error');
                couponInput.focus();
                return;
            }
            couponButton.disabled = true;
            try {
                const response = await api.post('/guest/coupon/check', {
                    code,
                    plan_id: plan.id,
                    period: selectedPeriod
                });
                coupon = response ? response.data : null;
                couponResult.textContent = coupon
                    ? (Number(coupon.type) === 1
                        ? `${tx('优惠', 'Discount')} ${money(coupon.value)}`
                        : `${tx('优惠', 'Discount')} ${coupon.value}%`)
                    : '';
                renderSummary();
                toast(tx('验证成功', 'Verified'));
            } catch (error) {
                coupon = null;
                couponResult.textContent = '';
                renderSummary();
                toast(error.message || tx('优惠券无效', 'Invalid coupon'), 'error');
            } finally {
                couponButton.disabled = false;
            }
        }
    });

    const tosUrl = guest.tos_url || '';
    const tosCheckbox = tosUrl ? h('label', { class: 'checkbox' },
        h('input', { type: 'checkbox' }),
        h('span', {}, tx('我同意', 'I agree to the ')),
        h('a', { href: tosUrl, target: '_blank', rel: 'noopener noreferrer' }, tx('服务条款', 'Terms of Service'))
    ) : null;

    const recaptchaBox = h('div', { class: 'mb-16' });
    let getRecaptchaToken = null;
    if (Number(guest.is_recaptcha) === 1 && guest.recaptcha_site_key) {
        mountRecaptcha(recaptchaBox, guest.recaptcha_site_key).then(fn => {
            getRecaptchaToken = fn;
        });
    }

    const periodList = h('div', { class: 'radio-list' });
    const summary = h('div', { class: 'home-pay-summary' });
    const renderSummary = () => {
        const base = Number(plan[selectedPeriod] || 0);
        const discount = couponDiscount(coupon, base);
        const total = Math.max(0, base - discount);
        const rows = [
            h('div', { class: 'hps-row' },
                h('span', {}, `${plan.name} · ${periodLabel(selectedPeriod)}`),
                h('span', {}, money(base))
            )
        ];
        if (discount > 0) {
            rows.push(h('div', { class: 'hps-row hps-discount' },
                h('span', {}, tx('优惠', 'Discount')),
                h('span', {}, `- ${money(discount)}`)
            ));
        }
        rows.push(h('div', { class: 'hps-total' },
            h('span', {}, tx('应付金额', 'Total')),
            h('strong', {}, money(total))
        ));
        summary.replaceChildren(...rows);
    };
    periods.forEach(period => {
        const item = h('div', {
            class: `radio-card ${period === selectedPeriod ? 'selected' : ''}`.trim(),
            role: 'button',
            tabindex: '0',
            onClick: () => {
                selectedPeriod = period;
                if (coupon) {
                    coupon = null;
                    couponResult.textContent = '';
                }
                Array.from(periodList.children).forEach(child => child.classList.remove('selected'));
                item.classList.add('selected');
                renderSummary();
            }
        },
            h('div', {},
                h('div', { class: 'rc-name' }, periodLabel(period)),
                period === 'onetime_price' ? h('div', { class: 'rc-desc' }, tx('一次性流量包，到期不续费', 'One-time data package')) : null
            ),
            h('div', { class: 'rc-price' }, money(plan[period]))
        );
        periodList.appendChild(item);
    });
    renderSummary();

    const submit = button(tx('立即购买', 'Buy now'), { type: 'primary' });
    const controller = modal({
        title: tx('选择套餐', 'Choose a plan'),
        width: '',
        body: h('div', {},
            h('div', { class: 'home-purchase-head' },
                h('div', {},
                    h('h3', {}, plan.name),
                    h('p', { class: 'muted' }, tx('支付成功后自动注册，账号密码会显示在支付页并发送到邮箱。', 'Your account will be created after payment. The password will be shown and sent to your email.'))
                )
            ),
            h('div', { class: 'field-label mt-16' }, tx('选择周期', 'Billing cycle')),
            periodList,
            h('div', { class: 'mt-16' }, field({ label: tx('邮箱', 'Email'), control: emailControl, required: true })),
            h('div', { class: 'mt-12' }, field({
                label: inviteForce ? tx('邀请码', 'Invitation code') : tx('邀请码（选填）', 'Invitation code (optional)'),
                control: inviteInput,
                required: inviteForce
            })),
            h('div', { class: 'mt-12' },
                h('div', { class: 'field-label' }, tx('有优惠券？', 'Have a coupon?')),
                h('div', { class: 'input-group' }, couponInput, couponButton),
                couponResult
            ),
            recaptchaBox,
            tosCheckbox,
            summary,
            h('div', { class: 'mt-12 small faint' }, tx('已有账号？', 'Already have an account? '),
                h('a', { href: '#/login?redirect=%2Fplan' }, tx('登录后购买', 'Sign in to purchase'))
            ),
            submit
        ),
        footer: [
            h('button', { class: 'btn', type: 'button', onClick: () => controller.close() }, tx('取消', 'Cancel'))
        ]
    });

    submit.addEventListener('click', async () => {
        const email = getEmail();
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            toast(tx('请输入正确的邮箱', 'Please enter a valid email'), 'error');
            emailInput.focus();
            return;
        }
        if (inviteForce && !inviteInput.value.trim()) {
            toast(tx('请输入邀请码', 'Please enter the invitation code'), 'error');
            inviteInput.focus();
            return;
        }
        if (tosCheckbox && !tosCheckbox.querySelector('input').checked) {
            toast(tx('请同意服务条款', 'Please agree to the Terms of Service'), 'error');
            return;
        }
        let recaptchaData = '';
        if (Number(guest.is_recaptcha) === 1 && guest.recaptcha_site_key) {
            recaptchaData = getRecaptchaToken ? getRecaptchaToken() : '';
            if (!recaptchaData) {
                toast(tx('请完成人机验证', 'Please complete the verification'), 'error');
                return;
            }
        }
        const noticeOk = await showPurchaseNotice();
        if (!noticeOk) return;
        submit.disabled = true;
        try {
            const response = await api.post('/guest/order/save', {
                plan_id: plan.id,
                period: selectedPeriod,
                email,
                invite_code: inviteInput.value.trim() || undefined,
                coupon_code: coupon ? couponInput.value.trim() : undefined,
                recaptcha_data: recaptchaData || undefined
            });
            const data = response && response.data ? response.data : {};
            if (!data.trade_no || !data.guest_token) throw new Error(tx('下单失败', 'Failed to create order'));
            try {
                window.sessionStorage.setItem(`guest_pay_${data.trade_no}`, data.guest_token);
                window.localStorage.setItem(`guest_pay_${data.trade_no}`, data.guest_token);
                window.localStorage.setItem(`guest_pay_email_${data.trade_no}`, email);
            } catch (e) {
                /* ignore storage errors */
            }
            controller.close();
            navigate(`/pay/${data.trade_no}`);
        } catch (error) {
            toast(error.message || tx('请求失败', 'Request failed'), 'error', 3600);
            submit.disabled = false;
        }
    });
}

export async function mount(el, ctx = {}) {
    el.replaceChildren(loadingBlock());
    const initialInviteCode = String((ctx && ctx.query && ctx.query.code) || '').trim();

    const [planResult, locationResult, guestResult] = await Promise.allSettled([
        api.get('/guest/plan/fetch'),
        api.get('/guest/server/locations'),
        fetchGuestConfig()
    ]);

    if (planResult.status === 'rejected') {
        el.replaceChildren(errorBlock(planResult.reason, () => mount(el)));
        return;
    }
    const plans = (planResult.value && planResult.value.data) || [];
    const locations = locationResult.status === 'fulfilled' && locationResult.value
        ? (locationResult.value.data || {})
        : {};
    const guest = guestResult.status === 'fulfilled' && guestResult.value ? guestResult.value : {};
    if (guest.currency_symbol) setCurrencySymbol(guest.currency_symbol);
    const nodeLocations = locations.locations || [];
    const stats = locations.stats || {};

    const globeBox = h('div', { class: 'home-globe' });
    mountGlobe(globeBox, nodeLocations, {
        label: tx('节点分布地球', 'Node locations globe')
    });

    const planGrid = h('div', { class: 'home-plan-grid' });
    if (!plans.length) {
        planGrid.appendChild(emptyBlock({
            title: tx('暂无可用套餐', 'No plans available'),
            desc: tx('请稍后再试或联系管理员', 'Please try again later or contact the administrator')
        }));
    } else {
        plans.forEach(plan => planGrid.appendChild(planCard(plan, () => {
            if (isLoggedIn()) {
                navigate(`/plan?plan_id=${plan.id}`);
                return;
            }
            openPurchase(plan, guest, initialInviteCode);
        })));
    }

    const hero = h('section', { class: 'home-hero' },
        h('div', { class: 'home-hero-copy' },
            h('div', { class: 'home-eyebrow' }, icon('sparkles', 14), tx('全球加速 · 即买即用', 'Global network · instant access')),
            h('h1', {}, tx('跨越山海，', 'Connect beyond'), h('br'), tx('连接世界的每一端', 'the horizon')),
            h('p', { class: 'home-hero-desc' }, tx(
                '清澈、稳定、轻盈的全球网络加速服务。',
                'A clear, stable and lightweight global acceleration service.'
            )),
            h('div', { class: 'home-hero-actions' },
                button(tx('立即选择套餐', 'Choose a plan'), { type: 'primary', size: 'lg', onClick: () => scrollTo({ preventDefault() {} }, 'plans') })
            ),
            coverItems(stats)
        ),
        h('div', { class: 'home-hero-visual' },
            h('div', { class: 'home-globe-card' }, globeBox)
        )
    );

    const features = h('section', { class: 'home-section', id: 'features' },
        h('div', { class: 'home-section-head' },
            h('h2', {}, tx('为什么选择我们', 'Why choose us')),
            h('p', {}, tx('把复杂留给我们，把清澈留给你。', 'We handle the complexity, you enjoy the clarity.'))
        ),
        h('div', { class: 'home-feature-grid' },
            [
                ['server', tx('全球节点', 'Global nodes'), tx('覆盖多个国家和地区的优质线路，就近接入。', 'Quality routes across regions, connect from nearby.')],
                ['wifi', tx('高速稳定', 'Fast & stable'), tx('优化传输链路，流媒体与日常办公都从容。', 'Optimized routes for streaming and daily work.')],
                ['shield', tx('多设备使用', 'Multi-device'), tx('手机、电脑、平板同时在线，按套餐灵活扩展。', 'Use on phones, computers and tablets at the same time.')],
                ['ticket', tx('安心支持', 'Support'), tx('遇到问题可提交工单，我们会尽快协助处理。', 'Open a ticket whenever you need help.')]
            ].map(([iconName, title, desc]) => h('div', { class: 'home-feature' },
                h('div', { class: 'home-feature-icon' }, icon(iconName, 22)),
                h('h3', {}, title),
                h('p', {}, desc)
            ))
        )
    );

    const faqItems = [
        [tx('支付成功后多久开通？', 'How soon is my account activated?'), tx('支付完成后系统会自动开通，通常在3分钟内完成。', 'Your account is activated automatically after payment, usually within 3 minutes.')]
    ];
    const faq = h('section', { class: 'home-section', id: 'faq' },
        h('div', { class: 'home-section-head' },
            h('h2', {}, tx('常见问题', 'FAQ')),
            h('p', {}, tx('还有疑问？登录后可以通过工单联系我们。', 'Still have questions? Open a ticket after signing in.'))
        ),
        h('div', { class: 'home-faq' },
            faqItems.map(([question, answer]) => h('details', { class: 'home-faq-item' },
                h('summary', {}, question),
                h('p', {}, answer)
            ))
        )
    );

    const plansSection = h('section', { class: 'home-section', id: 'plans' },
        h('div', { class: 'home-section-head' },
            h('h2', {}, tx('选择适合你的套餐', 'Find your plan')),
            h('p', {}, tx('所有套餐均支持全球节点，支付后立即开通。', 'All plans include global nodes and activate instantly after payment.'))
        ),
        planGrid
    );

    const footer = h('footer', { class: 'home-footer' },
        h('div', { class: 'home-footer-inner' },
            h('div', {}, `${window.settings.title || 'V2Board'} · ${tx('清澈连接，抵达每一片海。', 'Clear connections across the sea.')}`),
            h('div', { class: 'home-footer-links' },
                h('a', { href: '#/login' }, tx('登录', 'Sign in')),
                h('a', { href: initialInviteCode ? `#/register?code=${encodeURIComponent(initialInviteCode)}` : '#/register' }, tx('注册', 'Sign up'))
            )
        )
    );

    el.replaceChildren(h('div', { class: 'home' },
        h('div', { class: 'home-backdrop', 'aria-hidden': 'true' },
            cloud('cloud-a'),
            cloud('cloud-b'),
            cloud('cloud-d')
        ),
        publicHeader(initialInviteCode),
        h('main', { class: 'home-main' },
            hero,
            plansSection,
            features,
            faq
        ),
        footer
    ));
    window.scrollTo(0, 0);
    window.setTimeout(() => {
        if (el.isConnected) showHomeNotice(() => el.isConnected);
    }, 350);
}
