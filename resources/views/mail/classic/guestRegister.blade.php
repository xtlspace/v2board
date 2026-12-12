<div style="background:#f2f7fb;padding:24px 12px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI','PingFang SC','Microsoft YaHei',sans-serif">
    <table width="600" border="0" align="center" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 8px 28px rgba(41,86,128,.12)">
        <tr>
            <td style="padding:26px 32px;background:linear-gradient(135deg,#7cc7f5,#a9e4e0);color:#0f3b57;font-size:22px;font-weight:600">
                {{ $name }}
            </td>
        </tr>
        <tr>
            <td style="padding:30px 32px 10px 32px;color:#173a52;font-size:20px;font-weight:600">
                账号开通成功
            </td>
        </tr>
        <tr>
            <td style="padding:0 32px 24px 32px;color:#45657a;font-size:14px;line-height:1.8">
                您好，您购买的订阅已完成支付，账号与订阅均已开通。
                <br>
                请妥善保存以下登录信息：
            </td>
        </tr>
        <tr>
            <td style="padding:0 32px 24px 32px">
                <table width="100%" cellpadding="0" cellspacing="0" style="background:#f7fbfe;border:1px solid #dcecf7;border-radius:10px">
                    <tr>
                        <td style="padding:16px 18px;color:#6a8292;font-size:13px;width:90px">邮箱</td>
                        <td style="padding:16px 18px;color:#173a52;font-size:14px;font-family:Menlo,Consolas,monospace">{{ $email }}</td>
                    </tr>
                    <tr>
                        <td style="padding:0 18px 16px 18px;color:#6a8292;font-size:13px">密码</td>
                        <td style="padding:0 18px 16px 18px;color:#173a52;font-size:16px;font-family:Menlo,Consolas,monospace;font-weight:600">{{ $password }}</td>
                    </tr>
                    @if (!empty($plan))
                    <tr>
                        <td style="padding:0 18px 16px 18px;color:#6a8292;font-size:13px">套餐</td>
                        <td style="padding:0 18px 16px 18px;color:#173a52;font-size:14px">{{ $plan }}</td>
                    </tr>
                    @endif
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding:0 32px 30px 32px">
                <a href="{{ $url }}" style="display:inline-block;padding:11px 22px;background:#3f9fd6;color:#ffffff;text-decoration:none;border-radius:999px;font-size:14px">进入用户中心</a>
            </td>
        </tr>
        <tr>
            <td style="padding:18px 32px;background:#f7fbfe;color:#8aa0ae;font-size:12px;line-height:1.6">
                为了账号安全，请勿将密码转发给他人。如非本人操作，请及时联系站点管理员。
            </td>
        </tr>
    </table>
</div>
