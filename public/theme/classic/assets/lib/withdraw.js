import { h } from './dom.js';
import { t } from './i18n.js';
import { api } from './api.js?v=1.7.5.2685.2237';
import { button, field, input, modal, select, toast } from './ui.js';

export function withdrawModal(config, onDone) {
    const methods = (config && config.withdraw_methods) || [];
    const methodSelect = select(methods.map(method => ({ value: method, label: method })), methods[0] || '', null);
    const accountInput = input({ placeholder: t('请输入提现账号') });
    const submit = button(t('确认'), {
        type: 'primary',
        onClick: async () => {
            if (!methodSelect.value) {
                toast(t('请选择提现方式'), 'error');
                return;
            }
            if (!accountInput.value.trim()) {
                toast(t('请输入提现账号'), 'error');
                accountInput.focus();
                return;
            }
            submit.disabled = true;
            try {
                await api.post('/user/ticket/withdraw', {
                    withdraw_method: methodSelect.value,
                    withdraw_account: accountInput.value.trim()
                });
                toast(t('已提交提现申请'));
                controller.close();
                onDone();
            } catch (error) {
                toast(error.message || t('请求失败'), 'error');
                submit.disabled = false;
            }
        }
    });
    const controller = modal({
        title: t('佣金提现'),
        body: h('div', {},
            field({ label: t('提现方式'), control: methodSelect, required: true }),
            field({ label: t('提现账号'), control: accountInput, required: true })
        ),
        footer: [
            h('button', { class: 'btn', type: 'button', onClick: () => controller.close() }, t('取消')),
            submit
        ]
    });
}
