import React, { useEffect, useMemo, useState } from 'react'
import { Button, Input, Switch, Space, message, Tag, Badge, Tooltip, Dropdown, Menu } from 'antd'
import {
  PlusOutlined,
  CaretDownOutlined,
  EditOutlined,
  CopyOutlined,
  DeleteOutlined,
  UserOutlined,
  QuestionCircleOutlined
} from '@ant-design/icons'
import { api } from '../api/client'
import { DataTable } from '../components/ui'
import { copyText } from '../utils'
import NodeEditDrawer, { protocolColor, protocolName } from '../components/NodeEditDrawer'

const statusMap = { 0: 'error', 1: 'warning', 2: 'processing' }

export default function ServerCustom() {
  const [rows, setRows] = useState([])
  const [routes, setRoutes] = useState([])
  const [groups, setGroups] = useState([])
  const [loading, setLoading] = useState(false)
  const [open, setOpen] = useState(false)
  const [editingNode, setEditingNode] = useState(null)
  const [search, setSearch] = useState('')

  const load = () => {
    setLoading(true)
    api.get('/server/manage/getNodes', { access_type: 1 }).then((res) => {
      setLoading(false)
      if (res.code === 200) setRows(res.data || [])
    })
  }

  useEffect(() => {
    load()
    Promise.all([api.get('/server/route/fetch'), api.get('/server/group/fetch')]).then(([routeRes, groupRes]) => {
      if (routeRes.code === 200) setRoutes(routeRes.data || [])
      if (groupRes.code === 200) setGroups(groupRes.data || [])
    })
  }, [])

  const displayRows = useMemo(() => {
    if (!search) return rows
    const keyword = search.toLowerCase()
    return rows.filter(
      (item) =>
        String(item.name).toLowerCase().includes(keyword) ||
        String(item.host).toLowerCase().includes(keyword) ||
        String(item.id) === keyword ||
        (item.users || []).some((user) => String(user.email).toLowerCase().includes(keyword))
    )
  }, [rows, search])

  const openCreate = () => {
    setEditingNode({ access_type: 1 })
    setOpen(true)
  }

  const openEdit = (row) => {
    setEditingNode(row)
    setOpen(true)
  }

  const drop = (id) => {
    api.post('/server/v2node/drop', { id }).then((res) => {
      if (res.code === 200) {
        message.success('删除成功')
        load()
      }
    })
  }

  const toggleShow = (row, show) => {
    api.post('/server/v2node/update', { id: row.id, show: show ? 1 : 0 }).then((res) => {
      if (res.code === 200) load()
    })
  }

  const copyNode = (id) => {
    api.post('/server/v2node/copy', { id }).then((res) => {
      if (res.code === 200) {
        message.success('复制成功')
        load()
      }
    })
  }

  const idTag = (row) => {
    const color = protocolColor(row.protocol || row.type)
    return (
      <Tag style={{ marginRight: 0, color: '#fff', backgroundColor: color, borderColor: color }}>
        {row.id}
      </Tag>
    )
  }

  const columns = [
    {
      title: '节点ID',
      dataIndex: 'id',
      key: 'id',
      width: 90,
      render: (_, row) => idTag(row)
    },
    {
      title: '显隐',
      dataIndex: 'show',
      key: 'show',
      width: 60,
      render: (v, row) => <Switch size="small" checked={!!Number(v)} onChange={(checked) => toggleShow(row, checked)} />
    },
    {
      title: (
        <Tooltip
          placement="top"
          title={
            <div>
              <Badge status="error" /> 未运行
              <br />
              <Badge status="warning" /> 无人使用或服务端上报异常
              <br />
              <Badge status="processing" /> 运行正常
            </div>
          }
        >
          节点 <QuestionCircleOutlined />
        </Tooltip>
      ),
      dataIndex: 'name',
      key: 'name',
      width: 220,
      render: (v, row) => (
        <span>
          <span className="v2board-node-status">
            <Badge status={statusMap[row.available_status]} />
          </span>
          <span>{v}</span>
        </span>
      )
    },
    {
      title: '协议',
      dataIndex: 'protocol',
      key: 'protocol',
      width: 120,
      render: (v, row) => protocolName(v || row.type)
    },
    {
      title: '地址',
      dataIndex: 'host',
      key: 'host',
      render: (v, row) => (
        <span style={{ cursor: 'pointer' }} onClick={() => copyText(`${row.host}:${row.port}`)}>
          {row.host}:{row.port}
        </span>
      )
    },
    {
      title: '授权用户',
      dataIndex: 'users',
      key: 'users',
      render: (users) => {
        if (!users || !users.length) return <span style={{ color: '#bbb' }}>未授权</span>
        return (
          <span>
            {users.map((user) => (
              <Tag key={user.id} icon={<UserOutlined />} style={{ marginBottom: 2 }}>
                {user.email}
              </Tag>
            ))}
          </span>
        )
      }
    },
    {
      title: '倍率',
      dataIndex: 'rate',
      key: 'rate',
      width: 70,
      render: (v) => `${v || 1} x`
    },
    {
      title: '操作',
      key: 'action',
      align: 'right',
      fixed: 'right',
      width: 100,
      render: (_, row) => (
        <Dropdown
          trigger={['click']}
          overlay={
            <Menu
              items={[
                {
                  key: 'edit',
                  label: (
                    <span>
                      <EditOutlined /> 编辑
                    </span>
                  ),
                  onClick: () => openEdit(row)
                },
                {
                  key: 'copy',
                  label: (
                    <span>
                      <CopyOutlined /> 复制
                    </span>
                  ),
                  onClick: () => copyNode(row.id)
                },
                {
                  key: 'delete',
                  label: (
                    <span>
                      <DeleteOutlined /> 删除
                    </span>
                  ),
                  danger: true,
                  onClick: () => drop(row.id)
                }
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

  return (
    <div className="block block-bottom">
      <div className="bg-white">
        <div style={{ padding: 15 }}>
          <Space>
            <Button icon={<PlusOutlined />} onClick={openCreate} />
            <Input
              placeholder="搜索节点名称、地址、ID 或授权用户"
              style={{ width: 260 }}
              value={search}
              onChange={(e) => setSearch(e.target.value)}
            />
          </Space>
        </div>

        <DataTable
          dataSource={displayRows}
          columns={columns}
          loading={loading}
          pagination={false}
          scroll={{ x: 1100 }}
        />
      </div>

      <NodeEditDrawer
        key={editingNode ? editingNode.id : 'create'}
        open={open}
        node={editingNode}
        groups={groups}
        routes={routes}
        nodes={rows}
        onClose={() => setOpen(false)}
        onSaved={load}
      />
    </div>
  )
}
