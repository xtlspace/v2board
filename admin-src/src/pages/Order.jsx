import React, { useEffect, useMemo, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { Button, Input, Modal, Select, Drawer, Space, Tooltip, message, Descriptions, Dropdown, Menu } from 'antd'
import { PlusOutlined, FilterOutlined, QuestionCircleOutlined, CaretDownOutlined } from '@ant-design/icons'
import { api } from '../api/client'
import { DataTable, TableBlock } from '../components/ui'
import { commissionStatus, money, orderStatus, periodLabels, time } from '../utils'

const filterKeys = [
  { key: 'trade_no', title: '订单号', condition: ['模糊', '='] },
  {
    key: 'status',
    title: '订单状态',
    type: 'select',
    condition: ['='],
    options: [
      { label: '未支付', value: 0 },
      { label: '已支付', value: 1 },
      { label: '已取消', value: 2 },
      { label: '已完成', value: 3 },
      { label: '已折抵', value: 4 }
    ]
  },
  {
    key: 'commission_status',
    title: '佣金状态',
    type: 'select',
    condition: ['='],
    options: [
      { label: '待确认', value: 0 },
      { label: '发放中', value: 1 },
      { label: '已发放', value: 2 },
      { label: '无效', value: 3 }
    ]
  },
  { key: 'user_id', title: '用户ID', condition: ['='] },
  { key: 'invite_user_id', title: '邀请人ID', condition: ['=', '!='] },
  { key: 'callback_no', title: '回调单号', condition: ['模糊'] },
  { key: 'commission_balance', title: '佣金金额', condition: ['>', '<', '=', '!=', '>=', '<='] }
]

const typeText = { 1: '新购', 2: '续费', 3: '变更', 4: '流量包', 9: '充值' }

export default function Order() {
  const [searchParams] = useSearchParams()
  const [rows, setRows] = useState([])
  const [plans, setPlans] = useState([])
  const [pagination, setPagination] = useState({ current: 1, pageSize: 10, total: 0 })
  const [filters, setFilters] = useState([])
  const [loading, setLoading] = useState(false)

  const [filterOpen, setFilterOpen] = useState(false)
  const [draftFilters, setDraftFilters] = useState([])

  const [addOpen, setAddOpen] = useState(false)
  const [assign, setAssign] = useState({ email: '', plan_id: undefined, period: 'month_price', total_amount: '' })

  const [detailOpen, setDetailOpen] = useState(false)
  const [detail, setDetail] = useState(null)
  const [isMobile, setIsMobile] = useState(() => window.matchMedia('(max-width: 767.98px)').matches)
  const [viewportWidth, setViewportWidth] = useState(() => window.innerWidth)

  useEffect(() => {
    const query = window.matchMedia('(max-width: 767.98px)')
    const handler = () => {
      setIsMobile(query.matches)
      setViewportWidth(window.innerWidth)
    }
    if (query.addEventListener) query.addEventListener('change', handler)
    else query.addListener(handler)
    window.addEventListener('resize', handler)
    return () => {
      if (query.removeEventListener) query.removeEventListener('change', handler)
      else query.removeListener(handler)
      window.removeEventListener('resize', handler)
    }
  }, [])

  const load = (page = pagination, activeFilters = filters) => {
    setLoading(true)
    const params = { current: page.current, pageSize: page.pageSize }
    if (activeFilters.length) params.filter = activeFilters
    api.get('/order/fetch', params).then((res) => {
      setLoading(false)
      if (res.code === 200) {
        setRows(res.data || [])
        setPagination({ ...page, total: res.total || 0 })
      }
    })
  }

  useEffect(() => {
    const presetUserId = searchParams.get('user_id')
    const initial = presetUserId
      ? [{ key: 'user_id', condition: '=', value: presetUserId }]
      : []
    setFilters(initial)
    setDraftFilters(initial)
    load({ current: 1, pageSize: 10 }, initial)
    api.get('/plan/fetch').then((res) => {
      if (res.code === 200) setPlans(res.data || [])
    })
  }, [])

  const applyFilter = () => {
    const valid = draftFilters.filter((item) => item.key && item.condition && item.value !== '')
    setFilters(valid)
    setFilterOpen(false)
    setPagination({ ...pagination, current: 1 })
    load({ ...pagination, current: 1 }, valid)
  }

  const paid = (tradeNo) => {
    api.post('/order/paid', { trade_no: tradeNo }).then((res) => {
      if (res.code === 200) {
        message.success('操作成功')
        load(pagination)
      }
    })
  }

  const cancel = (tradeNo) => {
    api.post('/order/cancel', { trade_no: tradeNo }).then((res) => {
      if (res.code === 200) {
        message.success('操作成功')
        load(pagination)
      }
    })
  }

  const updateCommission = (tradeNo, value) => {
    api.post('/order/update', { trade_no: tradeNo, commission_status: value }).then((res) => {
      if (res.code === 200) {
        message.success('操作成功')
        load(pagination)
      }
    })
  }

  const openDetail = (id) => {
    api.post('/order/detail', { id }).then((res) => {
      if (res.code === 200) {
        setDetail(res.data)
        setDetailOpen(true)
      }
    })
  }

  const submitAssign = () => {
    if (!assign.email || !assign.plan_id || !assign.total_amount) {
      message.warning('请填写完整信息')
      return
    }
    api.post('/order/assign', assign).then((res) => {
      if (res.code === 200) {
        message.success('添加成功')
        setAddOpen(false)
        load(pagination)
      }
    })
  }

  const columns = [
    {
      title: '# 订单号',
      dataIndex: 'trade_no',
      key: 'trade_no',
      width: 230,
      render: (v, row) => (
        <a
          onClick={() => openDetail(row.id)}
          className={isMobile ? 'v2board-order-no' : undefined}
          title={v}
          style={{ whiteSpace: 'nowrap', fontVariantNumeric: 'tabular-nums' }}
        >
          {v}
        </a>
      )
    },
    { title: '类型', dataIndex: 'type', key: 'type', width: 65, render: (v) => typeText[v] || v },
    { title: '订阅计划', dataIndex: 'plan_name', key: 'plan_name', width: 110, render: (v) => v || '-' },
    { title: '支付接口', dataIndex: 'payment_name', key: 'payment_name', width: 110, render: (v) => v || '-' },
    { title: '周期', dataIndex: 'period', key: 'period', width: 75, render: (v) => periodLabels[v] || v },
    { title: '支付金额', dataIndex: 'total_amount', key: 'total_amount', width: 85, align: 'right', render: (v) => (v / 100).toFixed(2) },
    {
      title: '消费用户',
      dataIndex: 'user_email',
      key: 'user_email',
      width: 190,
      render: (v, row) => (v ? `${v}(${row.user_id})` : '-')
    },
    {
      title: isMobile ? (
        '订单状态'
      ) : (
        <span>
          订单状态{' '}
          <Tooltip placement="top" title="标记为[已支付]后将会由系统进行开通后并完成">
            <QuestionCircleOutlined />
          </Tooltip>
        </span>
      ),
      dataIndex: 'status',
      key: 'status',
      width: 145,
      render: (v) => {
        const status = orderStatus[v] || { text: v }
        const statusStyles = {
          0: { background: '#fffbe6', color: '#ad6800' },
          1: { background: '#e6f4ff', color: '#0958d9' },
          2: { background: '#fff1f0', color: '#cf1322' },
          3: { background: '#f6ffed', color: '#389e0d' },
          4: { background: '#f9f0ff', color: '#722ed1' }
        }
        return (
          <span style={{
            display: 'inline-block',
            padding: '2px 8px',
            borderRadius: 4,
            lineHeight: 1.5,
            ...(statusStyles[v] || { background: '#fafafa', color: '#595959' })
          }}>
            {status.text}
          </span>
        )
      }
    },
    {
      title: '佣金金额',
      dataIndex: 'commission_balance',
      key: 'commission_balance',
      width: 110,
      align: 'right',
      render: (v, row) => {
        if (row.status === 0 || row.status === 2 || !row.commission_balance) return '-'
        const status = Number(row.commission_status)
        const statusText = (commissionStatus[status] || {}).text || '-'
        const amount = (v / 100).toFixed(2)
        const baseStyle = {
          display: 'inline-flex',
          alignItems: 'center',
          gap: 4,
          padding: '2px 8px',
          borderRadius: 4,
          lineHeight: 1.5,
          fontVariantNumeric: 'tabular-nums'
        }
        let boxStyle = { ...baseStyle }
        if (status === 0) {
          boxStyle = { ...baseStyle, background: '#fffbe6', color: '#ad6800' }
        } else if (status === 2) {
          boxStyle = { ...baseStyle, background: '#f6ffed', color: '#389e0d' }
        } else if (status === 3) {
          boxStyle = { ...baseStyle, background: '#fff1f0', color: '#cf1322' }
        }
        const amountNode = (
          <span style={boxStyle} title={`佣金状态：${statusText}`}>
            <span>{amount}</span>
          </span>
        )
        if (status === 2) return amountNode
        return (
          <Dropdown
            trigger={['click']}
            overlay={
              <Menu
                items={[
                  { key: '0', label: '待确认', disabled: status === 0, onClick: () => updateCommission(row.trade_no, 0) },
                  { key: '1', label: '发放中', disabled: status === 1, onClick: () => updateCommission(row.trade_no, 1) },
                  { key: '3', label: '无效', disabled: status === 3, onClick: () => updateCommission(row.trade_no, 3) }
                ]}
              />
            }
          >
            <a onClick={(e) => e.preventDefault()} style={{ display: 'inline-flex', alignItems: 'center', gap: 4 }}>
              {amountNode}
              <CaretDownOutlined style={{ fontSize: 12 }} />
            </a>
          </Dropdown>
        )
      }
    },
    { title: '创建时间', dataIndex: 'created_at', key: 'created_at', width: 142, align: 'right', render: (v) => time(v, 'YYYY/MM/DD HH:mm') },
    {
      title: '操作',
      key: 'action',
      width: 90,
      align: 'right',
      fixed: 'right',
      render: (_, row) => (
        <Dropdown
          trigger={['click']}
          overlay={
            <Menu
              items={[
                { key: 'detail', label: '查看详情', onClick: () => openDetail(row.id) },
                ...(row.status === 0 ? [{ key: 'paid', label: '已支付', onClick: () => paid(row.trade_no) }] : []),
                ...(row.status === 0 || row.status === 3
                  ? [{ key: 'cancel', label: '取消', onClick: () => cancel(row.trade_no) }]
                  : [])
              ]}
            />
          }
        >
          <a onClick={(e) => e.preventDefault()}>
            操作 <CaretDownOutlined />
          </a>
        </Dropdown>
      )
    }
  ]

  const mobileActionWidth = 80
  const mobileStatusWidth = 80
  const mobileOrderWidth = Math.max(150, viewportWidth - mobileActionWidth - mobileStatusWidth)

  const mobileColumns = [
    ...columns.filter((column) => column.key === 'trade_no').map((column) => ({ ...column, width: mobileOrderWidth })),
    ...columns.filter((column) => column.key === 'status').map((column) => ({ ...column, width: mobileStatusWidth })),
    ...columns
      .filter((column) => column.key !== 'trade_no' && column.key !== 'status')
      .map((column) => (column.key === 'action' ? { ...column, width: mobileActionWidth } : column))
  ]
  const mobileScrollX = mobileColumns.reduce((total, column) => total + (Number(column.width) || 0), 0)

  return (
    <TableBlock
      toolbar={
        <Space>
          <Button type={filters.length ? 'primary' : 'default'} icon={<FilterOutlined />} onClick={() => { setDraftFilters(filters.length ? filters : []); setFilterOpen(true) }}>
            过滤器
          </Button>
          <Button icon={<PlusOutlined />} onClick={() => setAddOpen(true)}>
            添加订单
          </Button>
        </Space>
      }
    >
      <DataTable
        dataSource={rows}
        columns={isMobile ? mobileColumns : columns}
        loading={loading}
        scroll={{ x: isMobile ? mobileScrollX : 1352 }}
        pagination={{
          ...pagination,
          showSizeChanger: true,
          showTotal: (total) => `共 ${total} 条`,
          onChange: (current, pageSize) => load({ current, pageSize })
        }}
      />

      <Drawer title="过滤器" open={filterOpen} onClose={() => setFilterOpen(false)} width={420}
        footer={
          <div className="text-right">
            <Space>
              <Button onClick={() => setDraftFilters([])}>清空</Button>
              <Button type="primary" onClick={applyFilter}>应用</Button>
            </Space>
          </div>
        }
      >
        {draftFilters.map((item, index) => {
          const meta = filterKeys.find((k) => k.key === item.key) || filterKeys[0]
          return (
            <div key={index} className="p-2 mb-3 border rounded">
              <Select
                style={{ width: '48%', marginRight: '4%' }}
                value={item.key}
                onChange={(value) => {
                  const meta2 = filterKeys.find((k) => k.key === value)
                  const next = draftFilters.slice()
                  next[index] = { key: value, condition: meta2.condition[0], value: '' }
                  setDraftFilters(next)
                }}
                options={filterKeys.map((k) => ({ value: k.key, label: k.title }))}
              />
              <Select
                style={{ width: '48%' }}
                value={item.condition}
                onChange={(value) => {
                  const next = draftFilters.slice()
                  next[index] = { ...item, condition: value }
                  setDraftFilters(next)
                }}
                options={meta.condition.map((c) => ({ value: c, label: c }))}
              />
              {meta.type === 'select' ? (
                <Select
                  style={{ width: '100%', marginTop: 8 }}
                  value={item.value === '' ? undefined : item.value}
                  placeholder="请选择值"
                  onChange={(value) => {
                    const next = draftFilters.slice()
                    next[index] = { ...item, value }
                    setDraftFilters(next)
                  }}
                  options={meta.options}
                />
              ) : (
                <Input
                  style={{ marginTop: 8 }}
                  value={item.value}
                  placeholder="请输入值"
                  onChange={(e) => {
                    const next = draftFilters.slice()
                    next[index] = { ...item, value: e.target.value }
                    setDraftFilters(next)
                  }}
                />
              )}
              <div className="text-right mt-2">
                <Button size="small" danger type="link" onClick={() => setDraftFilters(draftFilters.filter((_, i) => i !== index))}>
                  移除
                </Button>
              </div>
            </div>
          )
        })}
        <Button block type="dashed" onClick={() => setDraftFilters([...draftFilters, { key: 'trade_no', condition: '模糊', value: '' }])}>
          添加过滤条件
        </Button>
      </Drawer>

      <Modal title="添加订单" open={addOpen} onCancel={() => setAddOpen(false)} onOk={submitAssign} okText="提交" cancelText="取消">
        <div className="form-group">
          <label>用户邮箱</label>
          <Input value={assign.email} placeholder="请输入用户邮箱" onChange={(e) => setAssign({ ...assign, email: e.target.value })} />
        </div>
        <div className="form-group">
          <label>订阅计划</label>
          <Select
            style={{ width: '100%' }}
            value={assign.plan_id}
            placeholder="请选择订阅"
            onChange={(value) => setAssign({ ...assign, plan_id: value })}
            options={plans.map((plan) => ({ value: plan.id, label: plan.name }))}
          />
        </div>
        <div className="form-group">
          <label>周期</label>
          <Select
            style={{ width: '100%' }}
            value={assign.period}
            onChange={(value) => setAssign({ ...assign, period: value })}
            options={Object.keys(periodLabels).map((key) => ({ value: key, label: periodLabels[key] }))}
          />
        </div>
        <div className="form-group">
          <label>支付金额（分）</label>
          <Input value={assign.total_amount} onChange={(e) => setAssign({ ...assign, total_amount: e.target.value })} />
        </div>
      </Modal>

      <Modal title="订单信息" open={detailOpen} onCancel={() => setDetailOpen(false)} footer={null} width={720}>
        {detail ? (
          <Descriptions column={1} size="small" bordered>
            <Descriptions.Item label="订单号">{detail.trade_no}</Descriptions.Item>
            <Descriptions.Item label="类型">{typeText[detail.type] || detail.type}</Descriptions.Item>
            <Descriptions.Item label="订阅计划">{detail.plan_name || detail.plan_id || '-'}</Descriptions.Item>
            <Descriptions.Item label="周期">{periodLabels[detail.period] || detail.period}</Descriptions.Item>
            <Descriptions.Item label="订单状态">{orderStatus[detail.status] ? orderStatus[detail.status].text : detail.status}</Descriptions.Item>
            <Descriptions.Item label="支付金额">{money(detail.total_amount)}</Descriptions.Item>
            <Descriptions.Item label="优惠金额">{money(detail.discount_amount)}</Descriptions.Item>
            <Descriptions.Item label="退回金额">{money(detail.refund_amount)}</Descriptions.Item>
            <Descriptions.Item label="余额支付">{money(detail.balance_amount)}</Descriptions.Item>
            <Descriptions.Item label="折抵金额">{money(detail.surplus_amount)}</Descriptions.Item>
            <Descriptions.Item label="支付接口">{detail.payment_id || '-'}</Descriptions.Item>
            <Descriptions.Item label="创建时间">{time(detail.created_at)}</Descriptions.Item>
            <Descriptions.Item label="更新时间">{time(detail.updated_at)}</Descriptions.Item>
          </Descriptions>
        ) : null}
      </Modal>
    </TableBlock>
  )
}
