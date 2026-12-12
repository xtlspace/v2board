import { h, money, formatDate, copyText, setCurrencySymbol } from '../lib/dom.js';
import { t } from '../lib/i18n.js';
import { api, setAuthData, clearCaches, fetchGuestConfig } from '../lib/api.js?v=1.7.5.2685.2237';
import { navigate } from '../lib/router.js';
import {
    alert, button, card, errorBlock, loadingBlock, modal,
    periodLabel, qrImage, statusTag, toast
} from '../lib/ui.js';

const STRIPE_SCRIPT = 'https://js.stripe.com/v3/';
const isEn = window.settings && window.settings.language === 'en-US';
const tx = (zh, en) => (isEn ? en : zh);

function tokenKey(tradeNo) {
    return `guest_pay_${tradeNo}`;
}

function getGuestToken(tradeNo) {
    try {
        return window.sessionStorage.getItem(tokenKey(tradeNo))
            || window.localStorage.getItem(tokenKey(tradeNo))
            || '';
    } catch (e) {
        return '';
    }
}

function clearGuestToken(tradeNo) {
    try {
        window.sessionStorage.removeItem(tokenKey(tradeNo));
        window.localStorage.removeItem(tokenKey(tradeNo));
        window.localStorage.removeItem(`guest_pay_email_${tradeNo}`);
    } catch (e) {
        /* ignore */
    }
}

function loadStripe() {
    if (window.Stripe) return Promise.resolve(window.Stripe);
    return new Promise((resolve, reject) => {
        const existing = document.querySelector('script[data-stripe]');
        if (existing) {
            existing.addEventListener('load', () => resolve(window.Stripe));
            existing.addEventListener('error', () => reject(new Error('Stripe failed to load')));
            return;
        }
        const script = document.createElement('script');
        script.src = STRIPE_SCRIPT;
        script.async = true;
        script.dataset.stripe = '1';
        script.onload = () => resolve(window.Stripe);
        script.onerror = () => reject(new Error('Stripe failed to load'));
        document.head.appendChild(script);
    });
}

function paymentFee(method, amount) {
    const fixed = Number(method.handling_fee_fixed || 0);
    const percent = Number(method.handling_fee_percent || 0);
    if (!fixed && !percent) return 0;
    return Math.round((amount * percent) / 100 + fixed);
}

function methodBadge(method) {
    if (method.icon) return h('img', { src: method.icon, alt: method.name });
    return h('span', {
        class: 'logo-mark',
        style: { width: '26px', height: '26px', borderRadius: '6px', fontSize: '12px' }
    }, String(method.name || '?').slice(0, 1));
}

function summaryItem(label, value, options = {}) {
    return h('div', { class: 'summary-item' },
        h('div', { class: 'si-label' }, label),
        h('div', { class: `si-value ${options.className || ''}`.trim() }, value)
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

function pageFrame(body) {
    return h('div', { class: 'pay-page' },
        h('header', { class: 'pay-header' },
            h('a', { class: 'home-brand', href: '#/' },
                brandVisual(),
                h('span', { class: 'home-brand-name' }, window.settings.title || 'V2Board')
            ),
            h('a', { class: 'pay-home-link', href: '#/' }, tx('返回首页', 'Back to home'))
        ),
        h('main', { class: 'pay-main' }, body),
        h('footer', { class: 'pay-footer' },
            `${window.settings.title || 'V2Board'} · ${tx('支付完成后账号会自动开通', 'Your account activates automatically after payment')}`
        )
    );
}

function invalidPage(reason) {
    return pageFrame(card({
        title: tx('支付链接不可用', 'Payment link unavailable'),
        body: h('div', {},
            h('p', { class: 'muted' }, reason || tx('支付凭证已失效，请重新下单；如果已经付款，请检查邮箱或登录查看订单。', 'The payment credential has expired. Please place a new order. If you already paid, check your email or sign in.')),
            h('div', { class: 'btn-group mt-16' },
                button(tx('重新选购', 'Choose again'), { type: 'primary', onClick: () => navigate('/') }),
                button(tx('登录查看订单', 'Sign in'), { onClick: () => navigate('/login') })
            )
        )
    }));
}

async function payWithStripe(order, method, token, onDone) {
    let pk = '';
    try {
        const response = await api.post('/guest/order/stripeKey', { id: method.id });
        pk = response ? response.data : '';
    } catch (error) {
        toast(error.message || tx('请求失败', 'Request failed'), 'error');
        return;
    }
    if (!pk) {
        toast(tx('Stripe 未配置', 'Stripe is not configured'), 'error');
        return;
    }
    const cardBox = h('div', {
        style: {
            padding: '12px',
            border: '1px solid var(--border-strong)',
            borderRadius: '4px',
            marginTop: '12px'
        }
    });
    const submit = button(tx('立即支付', 'Pay now'), { type: 'primary' });
    const controller = modal({
        title: tx('填写信用卡支付信息', 'Card details'),
        body: h('div', {},
            alert('info', '', tx('您的信用卡信息只会被用作当次扣款，系统并不会保存。', 'Your card details are used for this payment only and are not stored.')),
            cardBox
        ),
        footer: [
            h('button', { class: 'btn', type: 'button', onClick: () => controller.close() }, tx('取消', 'Cancel')),
            submit
        ]
    });
    try {
        const Stripe = await loadStripe();
        const stripe = Stripe(pk);
        const elements = stripe.elements();
        const card = elements.create('card', { hidePostalCode: true });
        card.mount(cardBox);
        submit.addEventListener('click', async () => {
            submit.disabled = true;
            try {
                const result = await stripe.createToken(card);
                if (result.error) {
                    toast(result.error.message, 'error');
                    submit.disabled = false;
                    return;
                }
                controller.close();
                await checkout(order, method, result.token.id, token, onDone);
            } catch (error) {
                toast(error.message || tx('请求失败', 'Request failed'), 'error');
                submit.disabled = false;
            }
        });
    } catch (error) {
        toast(error.message || tx('请求失败', 'Request failed'), 'error');
        controller.close();
    }
}

function qrPay(order, data, token, onDone) {
    let polling = null;
    const checkStatus = async (manual = false) => {
        try {
            const response = await api.get('/guest/order/check', {
                trade_no: order.trade_no,
                guest_token: token
            });
            const status = response ? Number(response.data) : 0;
            if (status !== 0) {
                if (polling) window.clearInterval(polling);
                controller.close();
                toast(tx('订单支付成功', 'Payment successful'));
                onDone();
            } else if (manual) {
                toast(tx('尚未收到支付结果，请稍后再试', 'Payment not received yet, please try again later'), 'info');
            }
        } catch (error) {
            if (manual) toast(error.message || tx('请求失败', 'Request failed'), 'error');
        }
    };
    const controller = modal({
        title: tx('二维码支付', 'Scan to pay'),
        width: 'narrow',
        body: h('div', {},
            h('p', { class: 'muted' }, tx('请使用手机扫描二维码完成支付', 'Scan the QR code with your phone to pay')),
            qrImage(data)
        ),
        footer: [
            h('button', { class: 'btn', type: 'button', onClick: () => controller.close() }, tx('关闭', 'Close')),
            button(tx('我已完成支付', 'I have paid'), { type: 'primary', onClick: () => checkStatus(true) })
        ],
        onClose: () => {
            if (polling) window.clearInterval(polling);
        }
    });
    polling = window.setInterval(() => checkStatus(false), 5000);
}

async function checkout(order, method, stripeToken, token, onDone) {
    const response = await api.post('/guest/order/checkout', {
        trade_no: order.trade_no,
        guest_token: token,
        method: method.id,
        stripe_token: stripeToken || undefined
    });
    const type = response ? Number(response.type) : 0;
    const data = response ? response.data : null;
    if (type === -1) {
        toast(tx('订单支付成功', 'Payment successful'));
        onDone();
        return;
    }
    if (type === 1) {
        toast(tx('正在跳转到支付页面...', 'Redirecting to payment...'), 'info');
        window.location.href = data;
        return;
    }
    if (type === 0) {
        qrPay(order, data, token, onDone);
        return;
    }
    if (type === 2) {
        if (data) {
            toast(tx('订单支付成功', 'Payment successful'));
            onDone();
        } else {
            toast(tx('支付失败，请重试', 'Payment failed, please try again'), 'error');
        }
    }
}

export async function mount(el, ctx) {
    const tradeNo = ctx.params.tradeNo;
    const token = getGuestToken(tradeNo);
    el.replaceChildren(loadingBlock());

    if (!token) {
        el.replaceChildren(invalidPage());
        return;
    }

    let resultCache = null;
    let pollTimer = null;
    let rendering = false;

    const stopPolling = () => {
        if (pollTimer) {
            window.clearInterval(pollTimer);
            pollTimer = null;
        }
    };

    const render = async () => {
        if (rendering) return;
        rendering = true;
        stopPolling();
        try {
            const [detailResponse, methodsResponse, guestConfig] = await Promise.all([
                api.get('/guest/order/detail', { trade_no: tradeNo, guest_token: token }),
                api.get('/guest/order/getPaymentMethod'),
                fetchGuestConfig()
            ]);
            if (guestConfig && guestConfig.currency_symbol) setCurrencySymbol(guestConfig.currency_symbol);
            const order = detailResponse ? detailResponse.data : null;
            const methods = methodsResponse ? (methodsResponse.data || []) : [];
            if (!order) throw new Error(tx('订单不存在', 'Order not found'));

            const status = Number(order.status);
            let result = resultCache;
            if (status === 3) {
                try {
                    const response = await api.post('/guest/order/result', { trade_no: tradeNo, guest_token: token });
                    result = response ? response.data : null;
                    resultCache = result;
                } catch (error) {
                    result = null;
                }
            }

            const plan = order.plan || {};
            const summary = h('div', { class: 'order-summary' });
            summary.appendChild(summaryItem(tx('商品信息', 'Plan'), `${plan.name || '-'} · ${periodLabel(order.period)}`));
            summary.appendChild(summaryItem(tx('订单金额', 'Amount'), money(order.total_amount), { className: 'price' }));
            if (order.handling_amount) summary.appendChild(summaryItem(tx('支付手续费', 'Handling fee'), `+ ${money(order.handling_amount)}`));
            summary.appendChild(summaryItem(tx('订单状态', 'Status'), statusTag(status)));
            summary.appendChild(summaryItem(tx('创建时间', 'Created'), formatDate(order.created_at, true)));
            summary.appendChild(summaryItem(tx('订单号', 'Order no.'), h('span', { class: 'mono' }, order.trade_no)));
            if (plan.transfer_enable) summary.appendChild(summaryItem(tx('总流量', 'Traffic'), `${Number(plan.transfer_enable)} GB`));

            const nodes = [
                h('div', { class: 'pay-title-row' },
                    h('div', {},
                        h('h1', { class: 'page-title' }, tx('完成支付', 'Complete payment')),
                        h('div', { class: 'page-desc' }, tx('支付成功后账号会自动开通，密码会显示在下方并发送到邮箱。', 'Your account activates after payment; the password is shown below and sent to your email.'))
                    )
                ),
                card({ title: tx('订单信息', 'Order'), body: summary })
            ];

            if (status === 3) {
                const password = result ? result.password : null;
                const email = result ? result.email : '';
                nodes.push(card({
                    title: tx('账号已开通', 'Account activated'),
                    body: h('div', { class: 'guest-success' },
                        alert('success', tx('已完成', 'Completed'), tx('订单已支付并开通，请妥善保存账号信息。', 'Your order is paid and activated. Please keep your account details safe.')),
                        h('div', { class: 'guest-credential' },
                            h('div', { class: 'guest-credential-row' },
                                h('span', {}, tx('邮箱', 'Email')),
                                h('strong', {}, email || '-')
                            ),
                            h('div', { class: 'guest-credential-row' },
                                h('span', {}, tx('密码', 'Password')),
                                h('strong', { class: 'mono' }, password || tx('已发送至邮箱', 'Sent to your email'))
                            )
                        ),
                        password ? h('div', { class: 'mt-12' },
                            button(tx('复制密码', 'Copy password'), {
                                size: 'sm',
                                iconName: 'copy',
                                onClick: async () => {
                                    await copyText(password);
                                    toast(tx('密码已复制', 'Password copied'));
                                }
                            })
                        ) : null,
                        h('div', { class: 'small faint mt-12' }, tx('注册信息已发送到您的邮箱，如未收到请检查垃圾邮件。', 'Your account details have been sent to your email. Please check the spam folder if needed.')),
                        h('div', { class: 'btn-group mt-16' },
                            button(tx('进入用户中心', 'Open dashboard'), {
                                type: 'primary',
                                onClick: async event => {
                                    const btn = event.currentTarget;
                                    btn.disabled = true;
                                    try {
                                        let authPayload = result && result.auth_data;
                                        if (!authPayload) {
                                            const response = await api.post('/guest/order/result', {
                                                trade_no: tradeNo,
                                                guest_token: token
                                            });
                                            const fresh = response ? response.data : null;
                                            if (fresh) {
                                                result = fresh;
                                                resultCache = fresh;
                                                authPayload = fresh.auth_data;
                                            }
                                        }
                                        const jwt = typeof authPayload === 'string'
                                            ? authPayload
                                            : authPayload && authPayload.auth_data;
                                        if (!jwt) {
                                            toast(tx('登录状态获取失败，请使用邮箱中的账号密码登录', 'Unable to get the login state. Please sign in with the account sent to your email.'), 'error', 4000);
                                            navigate(`/login?email=${encodeURIComponent((result && result.email) || '')}`);
                                            return;
                                        }
                                        setAuthData(jwt);
                                        clearCaches();
                                        clearGuestToken(tradeNo);
                                        navigate('/dashboard');
                                    } catch (error) {
                                        toast(error.message || tx('请求失败', 'Request failed'), 'error');
                                        btn.disabled = false;
                                    }
                                }
                            }),
                            button(tx('返回首页', 'Back to home'), { onClick: () => navigate('/') })
                        )
                    )
                }));
            } else if (status === 1) {
                nodes.push(alert('info', tx('开通中', 'Activating'), tx('订单系统正在处理，请稍等 1-3 分钟。', 'The order is being processed. Please wait 1-3 minutes.')));
                pollTimer = window.setInterval(render, 5000);
            } else if (status === 2 || status === 4) {
                nodes.push(alert('warning', tx('已取消', 'Canceled'), tx('订单已取消或超时，请重新下单。', 'This order was canceled or expired. Please place a new order.'),
                    button(tx('重新选购', 'Choose again'), { size: 'sm', type: 'primary', onClick: () => navigate('/') })));
            } else {
                const feeBox = h('div', { class: 'field-hint' });
                const totalBox = h('div', { class: 'plan-name', style: { margin: '8px 0 0', fontSize: '22px' } }, money(order.total_amount));
                const payButton = button(tx('立即支付', 'Pay now'), {
                    type: 'primary',
                    size: 'lg',
                    onClick: async () => {
                        if (!methodState.selected) {
                            toast(tx('请选择支付方式', 'Please select a payment method'), 'error');
                            return;
                        }
                        payButton.disabled = true;
                        try {
                            if (methodState.selected.payment === 'StripeCredit') {
                                payWithStripe(order, methodState.selected, token, render);
                            } else {
                                await checkout(order, methodState.selected, null, token, render);
                            }
                        } catch (error) {
                            toast(error.message || tx('请求失败', 'Request failed'), 'error');
                        } finally {
                            payButton.disabled = false;
                        }
                    }
                });
                const payList = h('div', { class: 'pay-list' });
                const methodState = { selected: methods.length ? methods[0] : null };
                const refreshTotal = () => {
                    const method = methodState.selected;
                    const fee = method ? paymentFee(method, Number(order.total_amount || 0)) : 0;
                    totalBox.textContent = money(Number(order.total_amount || 0) + fee);
                    feeBox.textContent = fee > 0 ? `${tx('支付手续费', 'Handling fee')}: + ${money(fee)}` : '';
                };
                methods.forEach(method => {
                    const node = h('div', {
                        class: 'pay-item',
                        role: 'button',
                        tabindex: '0',
                        onClick: () => {
                            methodState.selected = method;
                            Array.from(payList.children).forEach(child => child.classList.remove('selected'));
                            node.classList.add('selected');
                            refreshTotal();
                        }
                    },
                        methodBadge(method),
                        h('div', {},
                            h('div', { class: 'pay-name' }, method.name),
                            paymentFee(method, Number(order.total_amount || 0)) > 0
                                ? h('div', { class: 'pay-fee' }, `+ ${money(paymentFee(method, Number(order.total_amount || 0)))}`)
                                : null
                        )
                    );
                    if (methodState.selected && method.id === methodState.selected.id) node.classList.add('selected');
                    payList.appendChild(node);
                });
                refreshTotal();
                nodes.push(card({
                    title: tx('选择支付方式', 'Payment method'),
                    body: h('div', {},
                        methods.length
                            ? h('div', {},
                                h('div', { class: 'field-label' }, tx('支付方式', 'Payment method')),
                                payList
                            )
                            : alert('warning', '', tx('暂无可用支付方式', 'No payment methods available')),
                        h('div', { class: 'divider' }),
                        h('div', { class: 'flex-between' },
                            h('div', {},
                                h('div', { class: 'muted' }, tx('应付金额', 'Total')),
                                feeBox,
                                totalBox
                            ),
                            payButton
                        )
                    )
                }));
                pollTimer = window.setInterval(render, 8000);
            }

            el.replaceChildren(pageFrame(h('div', { class: 'stack pay-stack' }, nodes)));
        } catch (error) {
            stopPolling();
            el.replaceChildren(pageFrame(errorBlock(error, () => render())));
        } finally {
            rendering = false;
        }
    };

    await render();
}
