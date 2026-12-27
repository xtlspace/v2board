import React, { useEffect, useRef, useState } from 'react'
import { Button, Input, Select, Switch, Space, message, Drawer } from 'antd'
import { api } from '../api/client'
import { copyText } from '../utils'

const { TextArea } = Input

const protocolMeta = {
  shadowsocks: { name: 'Shadowsocks', color: '#489851' },
  vless: { name: 'VLess', color: '#4080FF' },
  hysteria: { name: 'Hysteria', color: '#1A1A1A' },
  hysteria2: { name: 'Hysteria2', color: '#1A1A1A' },
  tuic: { name: 'Tuic', color: '#9400D3' },
  anytls: { name: 'AnyTLS', color: '#FF8C00' }
}

const protocolOptions = ['anytls', 'hysteria2', 'shadowsocks', 'tuic', 'vless']

const bbrProfileOptions = [
  { value: 'standard', label: 'standard' },
  { value: 'conservative', label: 'conservative（保守）' },
  { value: 'aggressive', label: 'aggressive（激进）' }
]

const shadowsocksCiphers = [
  'aes-128-gcm',
  'aes-256-gcm',
  'chacha20-ietf-poly1305',
  'xchacha20-ietf-poly1305',
  '2022-blake3-aes-128-gcm',
  '2022-blake3-aes-256-gcm',
  '2022-blake3-chacha20-poly1305'
]

function stringifyPlaceholder(value, level = 0) {
  const pad = '  '.repeat(level)
  const childPad = '  '.repeat(level + 1)
  if (Array.isArray(value)) {
    if (!value.length) return '[]'
    if (value.every((item) => item === null || typeof item !== 'object')) {
      return '[' + value.map((item) => JSON.stringify(item)).join(', ') + ']'
    }
    return '[\n' + value.map((item) => childPad + stringifyPlaceholder(item, level + 1)).join(',\n') + '\n' + pad + ']'
  }
  if (value && typeof value === 'object') {
    const keys = Object.keys(value)
    if (!keys.length) return '{}'
    return '{\n' + keys.map((key) => {
      return childPad + JSON.stringify(key) + ': ' + stringifyPlaceholder(value[key], level + 1)
    }).join(',\n') + '\n' + pad + '}'
  }
  return JSON.stringify(value)
}

const networkPlaceholder = {
  tcp: stringifyPlaceholder({
    header: {
      type: 'http',
      request: {
        method: 'GET',
        path: ['/'],
        headers: {
          Host: ['www.baidu.com', 'www.bing.com'],
          Connection: ['keep-alive']
        }
      },
      response: {}
    }
  }),
  http: stringifyPlaceholder({ path: '/', Host: 'xtls.github.io' }),
  ws: stringifyPlaceholder({ path: '/', headers: { Host: 'xtls.github.io' } }),
  grpc: stringifyPlaceholder({
    serviceName: 'GunService',
    multiMode: false,
    idle_timeout: 60,
    health_check_timeout: 20,
    permit_without_stream: false,
    initial_windows_size: 0
  }),
  httpupgrade: stringifyPlaceholder({ path: '/', host: 'xtls.github.io' }),
  xhttp: stringifyPlaceholder({ path: '/', mode: 'auto', host: 'xtls.github.io', extra: {} })
}

const paddingPlaceholder = stringifyPlaceholder([
  'stop=8',
  '0=30-30',
  '1=100-400',
  '2=400-500,c,500-1000,c,500-1000,c,500-1000,c,500-1000',
  '3=9-9,500-1000',
  '4=500-1000',
  '5=500-1000',
  '6=500-1000',
  '7=500-1000'
])

const defaultTlsSettings = () => ({
  server_name: '',
  cert_mode: 'self',
  reject_unknown_sni: '0',
  allow_insecure: '0'
})

const defaultEncryptionSettings = () => ({
  mode: 'native',
  rtt: '0rtt',
  ticket: '600s'
})

const emptyNode = () => ({
  name: '',
  group_id: [],
  access_type: 0,
  user_ids: [],
  route_id: [],
  tags: [],
  parent_id: null,
  host: '',
  listen_ip: '',
  port: '',
  server_port: '',
  protocol: '',
  tls: 0,
  flow: null,
  network: 'tcp',
  cipher: '',
  encryption: null,
  obfs: null,
  obfs_password: '',
  up_mbps: 0,
  down_mbps: 0,
  rate: 1,
  speed_limit: 0,
  show: 1,
  dialer_proxy_in: 0,
  dialer_proxy_out: 0,
  realm_ip: 0,
  accept_proxy_protocol: 0,
  disable_sni: 0,
  zero_rtt_handshake: 0,
  udp_relay_mode: 'native',
  congestion_control: 'cubic',
  bbr_profile: 'standard',
  congestion: 'bbr',
  sort: 0,
  install_command: ''
})

function pretty(value) {
  if (value === null || value === undefined || value === '') return ''
  try {
    return typeof value === 'string' ? value : JSON.stringify(value, null, 2)
  } catch (e) {
    return ''
  }
}

export function protocolColor(protocol) {
  return (protocolMeta[protocol] || { color: '#FF0000' }).color
}

export function protocolName(protocol) {
  return (protocolMeta[protocol] || { name: protocol }).name
}

function mergeUserOptions(...lists) {
  const map = new Map()
  lists.flat().forEach((item) => {
    if (item && item.value !== undefined && item.value !== null) {
      map.set(String(item.value), item)
    }
  })
  return Array.from(map.values())
}

function buildRecord(row) {
  const data = row || {}
  // 后端 group_id / route_id 是字符串数组，统一转成字符串避免与下拉选项类型不匹配。
  const groupIds = Array.isArray(data.group_id) ? data.group_id : data.group_id ? [data.group_id] : []
  const routeIds = Array.isArray(data.route_id) ? data.route_id : data.route_id ? [data.route_id] : []
  const userIds = Array.isArray(data.user_ids)
    ? data.user_ids
    : Array.isArray(data.users)
      ? data.users.map((user) => user.id)
      : []
  const result = {
    ...emptyNode(),
    ...data,
    access_type: Number(data.access_type) === 1 ? 1 : 0,
    user_ids: userIds.map(Number),
    group_id: groupIds.map(String),
    route_id: routeIds.map(String)
  }
  // Shadowsocks 必须指定加密算法，旧数据没有时使用后端默认值。
  if (result.protocol === 'shadowsocks' && !result.cipher) result.cipher = 'aes-128-gcm'
  return result
}

function buildTlsSettings(row) {
  return { ...defaultTlsSettings(), ...((row || {}).tls_settings || {}) }
}

function buildEncryptionSettings(row) {
  return { ...defaultEncryptionSettings(), ...((row || {}).encryption_settings || {}) }
}

function buildNetworkText(row) {
  return pretty((row || {}).network_settings)
}

function buildPaddingText(row) {
  const value = (row || {}).padding_scheme
  return typeof value === 'string' ? value : pretty(value)
}

export default function NodeEditDrawer({ open, node, groups = [], routes = [], nodes = [], onClose, onSaved }) {
  const [record, setRecord] = useState(() => buildRecord(node))
  const [tlsSettings, setTlsSettings] = useState(() => buildTlsSettings(node))
  const [encryptionSettings, setEncryptionSettings] = useState(() => buildEncryptionSettings(node))
  const [networkText, setNetworkText] = useState(() => buildNetworkText(node))
  const [paddingText, setPaddingText] = useState(() => buildPaddingText(node))
  const [saving, setSaving] = useState(false)
  const [child, setChild] = useState({ open: false, type: '', title: '' })
  const [userOptions, setUserOptions] = useState([])
  const searchTimer = useRef(null)

  useEffect(() => {
    if (!open) return
    setRecord(buildRecord(node))
    setTlsSettings(buildTlsSettings(node))
    setEncryptionSettings(buildEncryptionSettings(node))
    setNetworkText(buildNetworkText(node))
    setPaddingText(buildPaddingText(node))
    setChild({ open: false, type: '', title: '' })
    const users = Array.isArray(node && node.users) ? node.users : []
    setUserOptions(
      users.map((user) => ({ value: Number(user.id), label: `${user.email} (#${user.id})` }))
    )
  }, [open, node])

  useEffect(() => {
    return () => {
      if (searchTimer.current) clearTimeout(searchTimer.current)
    }
  }, [])

  const parseJson = (text, label) => {
    if (!text || !text.trim()) return null
    try {
      return JSON.parse(text)
    } catch (e) {
      message.error(`${label} 不是合法的 JSON`)
      throw e
    }
  }

  const isCustom = Number(record.access_type) === 1

  const searchUsers = (keyword) => {
    if (searchTimer.current) clearTimeout(searchTimer.current)
    const value = (keyword || '').trim()
    if (!value) return
    searchTimer.current = setTimeout(() => {
      api
        .get('/user/fetch', {
          current: 1,
          pageSize: 20,
          filter: [{ key: 'email', condition: '模糊', value }]
        })
        .then((res) => {
          if (res.code !== 200) return
          const options = (res.data || []).map((user) => ({
            value: Number(user.id),
            label: `${user.email} (#${user.id})`
          }))
          setUserOptions((prev) => mergeUserOptions(prev, options))
        })
    }, 300)
  }

  const save = () => {
    if (!record.name || !record.host || !record.port || !record.server_port || !record.protocol) {
      message.warning('请填写节点名称、连接地址、连接端口、服务端口和节点协议')
      return
    }
    if (isCustom) {
      if (!record.user_ids || !record.user_ids.length) {
        message.warning('请选择授权用户')
        return
      }
    } else if (!record.group_id.length) {
      message.warning('请选择权限组')
      return
    }
    if (record.protocol === 'hysteria2' && (record.congestion || 'bbr') === 'brutal' && !(Number(record.up_mbps) > 0)) {
      message.warning('Brutal 模式必须填写上行带宽')
      return
    }
    let params
    try {
      let networkSettings = parseJson(networkText, '传输协议配置')
      if (networkSettings && typeof networkSettings === 'object' && !Array.isArray(networkSettings)) {
        delete networkSettings.acceptProxyProtocol
        if (!Object.keys(networkSettings).length) networkSettings = null
      }
      params = {
        ...record,
        listen_ip: record.listen_ip || '0.0.0.0',
        access_type: isCustom ? 1 : 0,
        user_ids: isCustom ? (record.user_ids || []).map(Number) : [],
        sort: Number(record.sort || 0),
        rate: Number(record.rate || 1),
        accept_proxy_protocol: Number(record.accept_proxy_protocol) === 1 ? 1 : 0,
        group_id: isCustom ? [] : record.group_id,
        route_id: record.route_id && record.route_id.length ? record.route_id : null,
        tags: record.tags && record.tags.length ? record.tags : null,
        parent_id: isCustom ? null : (record.parent_id || null),
        tls_settings: tlsSettings,
        network_settings: networkSettings,
        encryption_settings:
          record.encryption === 'mlkem768x25519plus' && Object.keys(encryptionSettings).length ? encryptionSettings : null,
        padding_scheme: paddingText && paddingText.trim() ? paddingText : null
      }
    } catch (e) {
      return
    }
    delete params.install_command
    delete params.users
    setSaving(true)
    api.post('/server/v2node/save', params).then((res) => {
      setSaving(false)
      if (res.code === 200) {
        message.success('保存成功')
        onClose()
        if (onSaved) onSaved()
      }
    })
  }

  const openChild = (type, title) => setChild({ open: true, type, title })
  const closeChild = () => setChild({ open: false, type: '', title: '' })

  const setField = (key, value) => setRecord((prev) => ({ ...prev, [key]: value }))

  const changeProtocol = (protocol) => {
    const next = { ...record, protocol }
    if (['anytls', 'hysteria2', 'tuic'].includes(protocol)) next.tls = 1
    if (protocol === 'shadowsocks' || protocol === 'hysteria2' || protocol === 'tuic') {
      next.network = 'tcp'
    }
    // XTLS 流控仅 VLESS 使用，加密方式仅 VLESS/Shadowsocks 使用。
    if (protocol !== 'vless') next.flow = null
    if (protocol !== 'vless') next.encryption = null
    if (protocol !== 'shadowsocks') next.cipher = null
    if (protocol === 'shadowsocks' && !next.cipher) next.cipher = 'aes-128-gcm'
    setRecord(next)
  }

  const isShadowsocks = record.protocol === 'shadowsocks'
  const isHysteria2 = record.protocol === 'hysteria2'
  const isTuic = record.protocol === 'tuic'
  const isAnyTLS = record.protocol === 'anytls'
  const isVless = record.protocol === 'vless'
  const showSecurity = !!record.protocol && !isShadowsocks
  const showSecuritySettings = record.tls !== 0 || isHysteria2 || isTuic

  const securityOptions = isVless
    ? [
        { value: 0, label: '无' },
        { value: 1, label: 'TLS' },
        { value: 2, label: 'Reality' }
      ]
    : isAnyTLS
      ? [
          { value: 1, label: 'TLS' },
          { value: 2, label: 'Reality' }
        ]
      : [{ value: 1, label: 'TLS' }]

  const networkOptions = isShadowsocks
    ? [
        { value: 'tcp', label: 'TCP' },
        { value: 'http', label: 'HTTP伪装' }
      ]
    : [
        { value: 'tcp', label: 'TCP' },
        { value: 'ws', label: 'WebSocket' },
        { value: 'grpc', label: 'gRPC' },
        { value: 'httpupgrade', label: 'HTTPUpgrade' },
        { value: 'xhttp', label: 'XHTTP' }
      ]

  const renderTlsSettings = () => {
    const settings = tlsSettings
    const change = (key, value) => setTlsSettings((prev) => ({ ...prev, [key]: value }))
    const tls = Number(record.tls) || 0
    return (
      <div>
        <div className="form-group">
          <label>Server Name(SNI)</label>
          <Input
            value={settings.server_name}
            placeholder={tls === 2 ? 'REALITY必填，与后端保持一致' : ''}
            onChange={(e) => change('server_name', e.target.value)}
          />
        </div>
        {tls === 1 && (
          <div className="form-group">
            <label>证书模式Cert Mode</label>
            <Select
              style={{ width: '100%' }}
              value={settings.cert_mode || 'self'}
              onChange={(value) => change('cert_mode', value)}
              options={[
                { value: 'self', label: '自签名' },
                { value: 'http', label: 'HTTP申请' },
                { value: 'none', label: '无证书(关闭TLS)' }
              ]}
            />
          </div>
        )}
        {tls === 1 && settings.cert_mode !== 'none' && (
          <>
            <div className="form-group">
              <label>证书公钥文件地址Cert File Path</label>
              <Input
                value={settings.cert_file}
                placeholder="留空在/etc/v2node/目录自动生成"
                onChange={(e) => change('cert_file', e.target.value)}
              />
            </div>
            <div className="form-group">
              <label>证书私钥文件地址Key File Path</label>
              <Input
                value={settings.key_file}
                placeholder="留空在/etc/v2node/目录自动生成"
                onChange={(e) => change('key_file', e.target.value)}
              />
            </div>
          </>
        )}
        {tls === 2 && (
          <>
            <div className="form-group">
              <label>Server Address</label>
              <Input
                value={settings.dest}
                placeholder="REALITY目标地址,默认使用SNI"
                onChange={(e) => change('dest', e.target.value)}
              />
            </div>
            <div className="form-group">
              <label>Server Port</label>
              <Input
                value={settings.server_port}
                placeholder="REALITY目标端口,默认为443"
                onChange={(e) => change('server_port', e.target.value)}
              />
            </div>
            <div className="form-group">
              <label>Proxy Protocol</label>
              <Select
                style={{ width: '100%' }}
                value={Number(settings.xver) || 0}
                onChange={(value) => change('xver', value)}
                options={[
                  { value: 0, label: '0' },
                  { value: 1, label: '1' },
                  { value: 2, label: '2' }
                ]}
              />
            </div>
            <div className="form-group">
              <label>Private Key</label>
              <Input value={settings.private_key} placeholder="留空自动生成" onChange={(e) => change('private_key', e.target.value)} />
            </div>
            <div className="form-group">
              <label>Public Key</label>
              <Input value={settings.public_key} placeholder="留空自动生成" onChange={(e) => change('public_key', e.target.value)} />
            </div>
            <div className="form-group">
              <label>ShortId</label>
              <Input value={settings.short_id} placeholder="留空自动生成" onChange={(e) => change('short_id', e.target.value)} />
            </div>
          </>
        )}
        <div className="form-group">
          <label>FingerPrint</label>
          <Select
            style={{ width: '100%' }}
            value={settings.fingerprint}
            placeholder="TLS指纹默认Chrome"
            onChange={(value) => change('fingerprint', value)}
            options={['chrome', 'firefox', 'safari', 'ios', 'android', 'edge', '360', 'qq'].map((value) => ({
              value,
              label: value === 'ios' ? 'IOS' : value === '360' ? '360' : value === 'qq' ? 'QQ' : value.charAt(0).toUpperCase() + value.slice(1)
            }))}
          />
        </div>
        {tls === 1 && (
          <div className="form-group">
            <label>Reject unknown sni</label>
            <div>
              <Switch
                checked={parseInt(settings.reject_unknown_sni) === 1}
                onChange={(checked) => change('reject_unknown_sni', checked ? '1' : '0')}
              />
            </div>
          </div>
        )}
        <div className="form-group">
          <label>Allow Insecure</label>
          <div>
            <Switch
              checked={parseInt(settings.allow_insecure) === 1}
              onChange={(checked) => change('allow_insecure', checked ? '1' : '0')}
            />
          </div>
        </div>
        <div className="form-group">
          <label>ECH (Encrypted Client Hello)</label>
          <Select
            style={{ width: '100%' }}
            value={settings.ech || ''}
            placeholder="选择 ECH 模式"
            onChange={(value) => change('ech', value)}
            options={[
              { value: '', label: '无' },
              { value: 'cloudflare', label: 'Cloudflare' },
              { value: 'custom', label: '自定义 SNI' }
            ]}
          />
        </div>
        {settings.ech === 'cloudflare' && (
          <div
            className="form-group"
            style={{ background: '#f6ffed', padding: '8px 12px', borderRadius: 4, border: '1px solid #b7eb8f' }}
          >
            <span style={{ color: '#52c41a' }}>
              ✓ Cloudflare 托管 ECH，密钥由 Cloudflare 自动管理，客户端从 DNS 自动获取配置，服务端无需配置
            </span>
          </div>
        )}
        {settings.ech === 'custom' && (
          <>
            <div className="form-group">
              <label>ECH Server Name (伪装域名/外层SNI)</label>
              <Input value={settings.ech_server_name || ''} placeholder="必填" onChange={(e) => change('ech_server_name', e.target.value)} />
            </div>
            <div className="form-group">
              <label>ECH Key (服务端私钥)</label>
              <Input value={settings.ech_key || ''} placeholder="留空自动生成" onChange={(e) => change('ech_key', e.target.value)} />
            </div>
            <div className="form-group">
              <label>ECH Config (客户端配置)</label>
              <Input value={settings.ech_config || ''} placeholder="留空自动生成" onChange={(e) => change('ech_config', e.target.value)} />
            </div>
          </>
        )}
      </div>
    )
  }

  const renderEncryptionSettings = () => {
    const settings = encryptionSettings
    const change = (key, value) => setEncryptionSettings((prev) => ({ ...prev, [key]: value }))
    return (
      <div>
        <div className="form-group">
          <label>Mode</label>
          <Select
            style={{ width: '100%' }}
            value={settings.mode}
            onChange={(value) => change('mode', value)}
            options={[
              { value: 'native', label: 'native' },
              { value: 'xorpub', label: 'xorpub' },
              { value: 'random', label: 'random' }
            ]}
          />
        </div>
        <div className="row">
          <div className="form-group col-md-6 col-xs-12">
            <label>RTT</label>
            <Select
              style={{ width: '100%' }}
              value={settings.rtt}
              onChange={(value) => change('rtt', value)}
              options={[
                { value: '0rtt', label: '0rtt' },
                { value: '1rtt', label: '1rtt' }
              ]}
            />
          </div>
          {settings.rtt === '0rtt' && (
            <div className="form-group col-md-6 col-xs-12">
              <label>Ticket time</label>
              <Input value={settings.ticket} placeholder="最长允许时间" onChange={(e) => change('ticket', e.target.value)} />
            </div>
          )}
        </div>
        <div className="form-group">
          <label>Server Padding</label>
          <Input
            value={settings.server_padding}
            placeholder="留空使用默认值100-111-1111.75-0-111.50-0-3333"
            onChange={(e) => change('server_padding', e.target.value)}
          />
        </div>
        <div className="form-group">
          <label>Private Key</label>
          <Input
            value={settings.private_key}
            placeholder="留空自动生成，需抗量子加密请自行替换"
            onChange={(e) => change('private_key', e.target.value)}
          />
        </div>
        <div className="form-group">
          <label>Client Padding</label>
          <Input
            value={settings.client_padding}
            placeholder="留空使用默认值100-111-1111.75-0-111.50-0-3333"
            onChange={(e) => change('client_padding', e.target.value)}
          />
        </div>
        <div className="form-group">
          <label>Password</label>
          <Input
            value={settings.password}
            placeholder="留空自动生成，需抗量子加密请自行替换"
            onChange={(e) => change('password', e.target.value)}
          />
        </div>
      </div>
    )
  }

  const nodeOptions = (nodes || [])
    .filter((item) => String(item.id) !== String(record.id))
    .map((item) => ({ value: item.id, label: item.name }))

  return (
    <>
      <Drawer
        title={isCustom ? (record.id ? '编辑定制节点' : '新建定制节点') : (record.id ? '编辑节点' : '新建节点')}
        open={open}
        onClose={onClose}
        width={500}
        footer={
          <div className="text-right">
            <Space>
              <Button onClick={onClose}>取消</Button>
              <Button type="primary" loading={saving} onClick={save}>
                提交
              </Button>
            </Space>
          </div>
        }
      >
        <div className="row">
          <div className="form-group col-8">
            <label>节点名称</label>
            <Input placeholder="请输入节点名称" value={record.name} onChange={(e) => setField('name', e.target.value)} />
          </div>
          <div className="form-group col-4">
            <label>倍率</label>
            <Input addonAfter="x" placeholder="请输入节点倍率" value={record.rate} onChange={(e) => setField('rate', e.target.value)} />
          </div>
        </div>

        <div className="form-group">
          <label>节点限速</label>
          <Input
            addonAfter="Mbps"
            placeholder="0 或留空表示不限速"
            value={record.speed_limit}
            onChange={(e) => setField('speed_limit', e.target.value)}
          />
        </div>

        <div className="form-group">
          <label>节点标签</label>
          <Select
            mode="tags"
            value={record.tags || []}
            style={{ width: '100%' }}
            placeholder="输入后回车添加标签"
            onChange={(value) => setField('tags', value.length ? value : null)}
            options={(record.tags || []).map((tag) => ({ value: tag, label: tag }))}
          />
        </div>

        <div className="form-group">
          <label>节点类型</label>
          <Select
            value={Number(record.access_type) === 1 ? 1 : 0}
            style={{ width: '100%' }}
            onChange={(value) => setField('access_type', value)}
            options={[
              { value: 0, label: '公共节点（按权限组开放）' },
              { value: 1, label: '定制节点（按用户授权）' }
            ]}
          />
        </div>

        {!isCustom && (
          <div className="form-group">
            <label>
              权限组{' '}
              <a href="javascript:void(0);" onClick={(e) => e.preventDefault()}>
                添加权限组
              </a>
            </label>
            <Select
              mode="multiple"
              value={record.group_id}
              placeholder="请选择权限组"
              style={{ width: '100%' }}
              onChange={(value) => setField('group_id', value)}
              options={groups.map((group) => ({ value: String(group.id), label: group.name }))}
            />
          </div>
        )}

        {isCustom && (
          <div className="form-group">
            <label>授权用户</label>
            <Select
              mode="multiple"
              showSearch
              filterOption={false}
              value={record.user_ids}
              placeholder="输入邮箱搜索用户"
              style={{ width: '100%' }}
              onSearch={searchUsers}
              onChange={(value) => setField('user_ids', value)}
              options={userOptions}
            />
            <div style={{ fontSize: 12, color: '#888', marginTop: 4 }}>
              仅这些用户可以在订阅和 v2node 中使用该节点
            </div>
          </div>
        )}

        <div className="row">
          <div className="form-group col-md-6 col-xs-12">
            <label>链式代理入口</label>
            <div>
              <input
                type="checkbox"
                checked={!!parseInt(record.dialer_proxy_in)}
                onChange={(e) => setField('dialer_proxy_in', e.target.checked ? 1 : 0)}
              />{' '}
              允许作为入口
            </div>
          </div>
          <div className="form-group col-md-6 col-xs-12">
            <label>链式代理出口</label>
            <div>
              <input
                type="checkbox"
                checked={!!parseInt(record.dialer_proxy_out)}
                onChange={(e) => setField('dialer_proxy_out', e.target.checked ? 1 : 0)}
              />{' '}
              允许作为出口
            </div>
          </div>
        </div>

        <div className="form-group">
          <label>PROXY Protocol</label>
          <div>
            <input
              type="checkbox"
              checked={!!parseInt(record.accept_proxy_protocol)}
              onChange={(e) => setField('accept_proxy_protocol', e.target.checked ? 1 : 0)}
            />{' '}
            接受 PROXY Protocol v2
          </div>
          <div style={{ fontSize: 12, color: '#888', marginTop: 4 }}>
            开启后节点会从 PROXY protocol v2 头中获取真实源地址，适用于前置代理转发场景
          </div>
        </div>

        <div className="row">
          <div className="form-group col-md-6 col-xs-12">
            <div style={{ display: 'flex', alignItems: 'center', gap: 8, marginBottom: 8 }}>
              <label style={{ margin: 0 }}>连接地址</label>
              <label
                title="勾选后将连接地址解析为节点真实 IP"
                style={{
                  display: 'inline-flex',
                  alignItems: 'center',
                  gap: 3,
                  margin: 0,
                  whiteSpace: 'nowrap',
                  fontSize: 12,
                  fontWeight: 600,
                  color: '#333'
                }}
              >
                <input
                  type="checkbox"
                  style={{ width: 12, height: 12, margin: 0, flex: '0 0 auto' }}
                  checked={!!parseInt(record.realm_ip)}
                  onChange={(e) => setField('realm_ip', e.target.checked ? 1 : 0)}
                />
                真实地址
              </label>
            </div>
            <Input placeholder="地址或IP" value={record.host} onChange={(e) => setField('host', e.target.value)} />
          </div>
          <div className="form-group col-md-6 col-xs-12">
            <label>监听地址</label>
            <Input
              placeholder="地址或IP默认为0.0.0.0"
              value={record.listen_ip}
              onChange={(e) => setField('listen_ip', e.target.value)}
            />
          </div>
        </div>

        <div className="row">
          <div className="form-group col-md-6 col-xs-12">
            <label>连接端口</label>
            <Input placeholder="用户连接端口" value={record.port} onChange={(e) => setField('port', e.target.value)} />
          </div>
          <div className="form-group col-md-6 col-xs-12">
            <label>服务端口</label>
            <Input placeholder="服务端开放端口" value={record.server_port} onChange={(e) => setField('server_port', e.target.value)} />
          </div>
        </div>

        <div className="row">
          <div className="form-group col-md-6 col-xs-12">
            <label>节点协议</label>
            <Select
              value={record.protocol || undefined}
              style={{ width: '100%' }}
              placeholder="选择节点协议"
              onChange={changeProtocol}
              options={protocolOptions.map((protocol) => ({ value: protocol, label: protocolName(protocol) }))}
            />
          </div>
          {showSecurity && (
            <div className="form-group col-md-6 col-xs-12">
              <label>
                安全性{' '}
                {showSecuritySettings && (
                  <a href="javascript:void(0);" onClick={(e) => { e.preventDefault(); openChild('tls_settings', '编辑安全性配置') }}>
                    编辑配置
                  </a>
                )}
              </label>
              <Select
                value={Number(record.tls) || 0}
                style={{ width: '100%' }}
                onChange={(value) => setField('tls', value)}
                options={securityOptions}
              />
            </div>
          )}
        </div>

        {record.protocol && (
          <div className="row">
            <div className="form-group col-md-12 col-xs-12">
              <label>
                传输协议{' '}
                <a href="javascript:void(0);" onClick={(e) => { e.preventDefault(); openChild('network_settings', '编辑协议配置') }}>
                  编辑配置
                </a>
              </label>
              {isHysteria2 || isTuic ? (
                <Select value="udp" disabled style={{ width: '100%' }} options={[{ value: 'udp', label: 'UDP' }]} />
              ) : (
                <Select
                  value={record.network || 'tcp'}
                  placeholder="选择传输协议"
                  style={{ width: '100%' }}
                  onChange={(value) => setField('network', value)}
                  options={networkOptions}
                />
              )}
            </div>
          </div>
        )}

        {isAnyTLS && (
          <div className="row">
            <div className="form-group col-md-12 col-xs-12">
              <label>
                <a href="javascript:void(0);" onClick={(e) => { e.preventDefault(); openChild('padding_scheme', '编辑填充方案') }}>
                  编辑填充方案
                </a>
              </label>
            </div>
          </div>
        )}

        {isHysteria2 && (
          <div className="row">
            <div className="form-group col-md-6 col-xs-12">
              <label>混淆方式obfs</label>
              <Select
                value={record.obfs || ''}
                style={{ width: '100%' }}
                onChange={(value) => setField('obfs', value || null)}
                options={[
                  { value: '', label: '无' },
                  { value: 'salamander', label: 'salamander' }
                ]}
              />
            </div>
            {record.obfs === 'salamander' && (
              <div className="form-group col-md-6 col-xs-12">
                <label>混淆密码obfs_password</label>
                <Input
                  value={record.obfs_password}
                  placeholder="留空自动生成"
                  onChange={(e) => setField('obfs_password', e.target.value)}
                />
              </div>
            )}
          </div>
        )}

        {isHysteria2 && (
          <div className="form-group">
            <label>拥塞控制 congestion</label>
            <Select
              value={record.congestion || 'bbr'}
              style={{ width: '100%' }}
              onChange={(value) => setField('congestion', value)}
              options={[
                { value: 'bbr', label: 'BBR' },
                { value: 'brutal', label: 'Brutal' }
              ]}
            />
          </div>
        )}

        {isHysteria2 && (record.congestion || 'bbr') === 'brutal' && (
          <div className="form-group">
            <label>上行带宽</label>
            <Input
              addonAfter="Mbps"
              placeholder="服务端发送带宽,留空或填0使用BBR"
              value={record.up_mbps}
              onChange={(e) => setField('up_mbps', e.target.value)}
            />
          </div>
        )}

        {isHysteria2 && (record.congestion || 'bbr') === 'brutal' && (
          <div className="form-group">
            <label>下行带宽</label>
            <Input
              addonAfter="Mbps"
              placeholder="服务端接收带宽,留空或填0使用BBR"
              value={record.down_mbps}
              onChange={(e) => setField('down_mbps', e.target.value)}
            />
          </div>
        )}

        {isHysteria2 && (record.congestion || 'bbr') !== 'brutal' && (
          <div className="form-group">
            <label>BBR配置 bbr-profile</label>
            <Select
              value={record.bbr_profile || 'standard'}
              style={{ width: '100%' }}
              onChange={(value) => setField('bbr_profile', value)}
              options={bbrProfileOptions}
            />
          </div>
        )}

        {isTuic && (
          <div className="row">
            <div className="form-group col-md-6 col-xs-12">
              <label>禁用SNI</label>
              <Select
                value={parseInt(record.disable_sni) ? 1 : 0}
                style={{ width: '100%' }}
                onChange={(value) => setField('disable_sni', value)}
                options={[
                  { value: 0, label: '否' },
                  { value: 1, label: '是' }
                ]}
              />
            </div>
            <div className="form-group col-md-6 col-xs-12">
              <label>UDP中继模式</label>
              <Select
                value={record.udp_relay_mode || 'native'}
                style={{ width: '100%' }}
                onChange={(value) => setField('udp_relay_mode', value)}
                options={[
                  { value: 'native', label: 'native' },
                  { value: 'quic', label: 'quic' }
                ]}
              />
            </div>
          </div>
        )}

        {isTuic && (
          <div className="row">
            <div className="form-group col-md-6 col-xs-12">
              <label>拥塞控制算法</label>
              <Select
                value={record.congestion_control || 'cubic'}
                style={{ width: '100%' }}
                onChange={(value) => setField('congestion_control', value)}
                options={[
                  { value: 'cubic', label: 'cubic' },
                  { value: 'new_reno', label: 'new_reno' },
                  { value: 'bbr', label: 'bbr' }
                ]}
              />
            </div>
            <div className="form-group col-md-6 col-xs-12">
              <label>客户端启用 0-RTT</label>
              <Select
                value={parseInt(record.zero_rtt_handshake) ? 1 : 0}
                style={{ width: '100%' }}
                onChange={(value) => setField('zero_rtt_handshake', value)}
                options={[
                  { value: 0, label: '否' },
                  { value: 1, label: '是' }
                ]}
              />
            </div>
          </div>
        )}

        {isTuic && record.congestion_control === 'bbr' && (
          <div className="form-group">
            <label>BBR配置 bbr-profile</label>
            <Select
              value={record.bbr_profile || 'standard'}
              style={{ width: '100%' }}
              onChange={(value) => setField('bbr_profile', value)}
              options={bbrProfileOptions}
            />
          </div>
        )}

        {(isVless || isShadowsocks) && (
          <div className="row">
            <div className="form-group col-md-12 col-xs-12">
              <label>
                加密方式{' '}
                {isVless && record.encryption && (
                  <a href="javascript:void(0);" onClick={(e) => { e.preventDefault(); openChild('encryption_settings', '编辑加密配置') }}>
                    编辑配置
                  </a>
                )}
              </label>
              {isShadowsocks ? (
                <Select
                  value={record.cipher || 'aes-128-gcm'}
                  placeholder="选择加密方式"
                  style={{ width: '100%' }}
                  onChange={(value) => setField('cipher', value)}
                  options={shadowsocksCiphers.map((cipher) => ({ value: cipher, label: cipher }))}
                />
              ) : (
                <Select
                  value={record.encryption || ''}
                  placeholder="选择加密方式"
                  style={{ width: '100%' }}
                  onChange={(value) => setField('encryption', value || null)}
                  options={[
                    { value: '', label: '无' },
                    { value: 'mlkem768x25519plus', label: 'MLKEM768X25519PLUS' }
                  ]}
                />
              )}
            </div>
          </div>
        )}

        {isVless && (
          <div className="row">
            <div className="form-group col-md-12 col-xs-12">
              <label>XTLS流控算法</label>
              <Select
                value={record.flow || ''}
                placeholder="选择XTLS流控算法"
                style={{ width: '100%' }}
                onChange={(value) => setField('flow', value || null)}
                options={[
                  { value: '', label: '无' },
                  ...(record.network === 'tcp' ? [{ value: 'xtls-rprx-vision', label: 'xtls-rprx-vision' }] : [])
                ]}
              />
            </div>
          </div>
        )}

        {!isCustom && (
          <div className="form-group">
            <label>
              父节点{' '}
              <a target="_blank" rel="noreferrer" href="https://docs.v2board.com/use/node.html#父节点与子节点关系">
                更多解答
              </a>
            </label>
            <Select
              value={record.parent_id || ''}
              style={{ width: '100%' }}
              onChange={(value) => setField('parent_id', value || null)}
              options={[{ value: '', label: '无' }, ...nodeOptions]}
            />
          </div>
        )}

        <div className="form-group">
          <label>路由组</label>
          <Select
            mode="multiple"
            value={(record.route_id || []).map(String)}
            placeholder="请选择路由组"
            style={{ width: '100%' }}
            onChange={(value) => setField('route_id', value.length ? value : null)}
            options={routes.map((route) => ({
              value: String(route.id),
              label: route.remarks || `路由组 #${route.id}`
            }))}
          />
        </div>
      </Drawer>

      <Drawer
        title={child.title}
        open={child.open}
        onClose={closeChild}
        width={500}
        footer={
          <div className="text-right">
            <Button type="primary" onClick={closeChild}>
              完成
            </Button>
          </div>
        }
      >
        {child.type === 'network_settings' && (
          <div className="form-group">
            <label>
              协议详细配置{' '}
              <a href="https://www.v2ray.com/chapter_02/05_transport.html" target="_blank" rel="noreferrer">
                参考
              </a>
              {networkPlaceholder[record.network] && (
                <>
                  {' '}
                  <a
                    href="javascript:void(0);"
                    onClick={(e) => {
                      e.preventDefault()
                      copyText(networkPlaceholder[record.network])
                    }}
                  >
                    复制示例
                  </a>
                </>
              )}
            </label>
            <TextArea
              rows={18}
              value={networkText}
              placeholder={networkPlaceholder[record.network] || ''}
              onChange={(e) => setNetworkText(e.target.value)}
            />
          </div>
        )}
        {child.type === 'tls_settings' && renderTlsSettings()}
        {child.type === 'encryption_settings' && renderEncryptionSettings()}
        {child.type === 'padding_scheme' && (
          <div className="form-group">
            <label>
              填充方案{' '}
              <a
                href="javascript:void(0);"
                onClick={(e) => {
                  e.preventDefault()
                  copyText(paddingPlaceholder)
                }}
              >
                复制示例
              </a>
            </label>
            <TextArea
              rows={18}
              value={paddingText}
              placeholder={paddingPlaceholder}
              onChange={(e) => setPaddingText(e.target.value)}
            />
          </div>
        )}
      </Drawer>
    </>
  )
}
