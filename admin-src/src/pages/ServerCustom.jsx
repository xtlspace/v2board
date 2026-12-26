import React, { useEffect, useMemo, useState } from 'react'
import { Button, Input, Switch, Space, message, Tag, Badge, Tooltip, Dropdown, Menu } from 'antd'
import {
  PlusOutlined,
  CaretDownOutlined,
  EditOutlined,
  CopyOutlined,
  DeleteOutlined,
  MenuOutlined,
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
  const [sortMode, setSortMode] = useState(false)
  const [sortRows, setSortRows] = useState([])
  const [dragIndex, setDragIndex] = useState(null)
  const [dropTarget, setDropTarget] = useState(null)
  const [sortSaving, setSortSaving] = useState(false)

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

  const sorted = useMemo(() => {
    return rows.slice().sort((a, b) => {
      const sortCompare = Number(a.sort || 0) - Number(b.sort || 0)
      return sortCompare !== 0 ? sortCompare : Number(a.id || 0) - Number(b.id || 0)
    })
  }, [rows])

  const displayRows = useMemo(() => {
    if (!search) return sorted
    const keyword = search.toLowerCase()
    return sorted.filter(
      (item) =>
        String(item.name).toLowerCase().includes(keyword) ||
        String(item.host).toLowerCase().includes(keyword) ||
        String(item.id) === keyword ||
        (item.users || []).some((user) => String(user.email).toLowerCase().includes(keyword))
    )
  }, [sorted, search])

  const openCreate = () => {
    const nextSort = rows.reduce((max, item) => Math.max(max, Number(item.sort || 0)), -1) + 1
    setEditingNode({ access_type: 1, sort: nextSort })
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

  const enterSort = () => {
    setSortRows(sorted.map((item) => ({ ...item })))
    setSearch('')
    setSortMode(true)
  }

  const saveSort = () => {
    const payload = {}
    sortRows.forEach((item, index) => {
      payload[item.id] = index
    })
    setSortSaving(true)
    api.post('/server/manage/sort', { v2node: payload }).then((res) => {
      setSortSaving(false)
      if (res.code === 200) {
        message.success('排序已保存')
        setSortMode(false)
        load()
      }
    })
  }

  const onDragStart = (index, event) => {
    setDragIndex(index)
    setDropTarget(null)
    const row = event.currentTarget.closest('tr')
    if (row && event.dataTransfer) {
      event.dataTransfer.effectAllowed = 'move'
      event.dataTransfer.setDragImage(row, 20, 20)
    }
  }

  const onDragOver = (event, index) => {
    event.preventDefault()
    if (dragIndex === null) return
    const rect = event.currentTarget.getBoundingClientRect()
    const position = event.clientY < rect.top + rect.height / 2 ? 'before' : 'after'
    setDropTarget((prev) =>
      prev && prev.index === index && prev.position === position ? prev : { index, position }
    )
  }

  const onDrop = (event, index) => {
    event.preventDefault()
    if (dragIndex === null) {
      setDropTarget(null)
      return
    }
    let position = dropTarget && dropTarget.index === index ? dropTarget.position : 'before'
    const rect = event.currentTarget.getBoundingClientRect()
    if (!dropTarget || dropTarget.index !== index) {
      position = event.clientY < rect.top + rect.height / 2 ? 'before' : 'after'
    }
    let target = index + (position === 'after' ? 1 : 0)
    if (dragIndex < target) target -= 1
    if (target !== dragIndex) {
      const next = sortRows.slice()
      const [moved] = next.splice(dragIndex, 1)
      next.splice(target, 0, moved)
      setSortRows(next)
    }
    setDragIndex(null)
    setDropTarget(null)
  }

  const onDragEnd = () => {
    setDragIndex(null)
    setDropTarget(null)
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

  const sortColumns = [
    {
      title: '排序',
      key: 'sort_handle',
      width: 100,
      render: (_, row, index) => (
        <span
          className="v2board-drag-handle"
          draggable
          onDragStart={(event) => {
            event.stopPropagation()
            onDragStart(index, event)
          }}
          onDragEnd={onDragEnd}
        >
          <MenuOutlined style={{ fontSize: 16 }} />
        </span>
      )
    },
    {
      title: '节点ID',
      dataIndex: 'id',
      key: 'id',
      width: 100,
      render: (_, row) => idTag(row)
    },
    {
      title: '节点',
      dataIndex: 'name',
      key: 'name'
    },
    {
      title: '协议',
      dataIndex: 'protocol',
      key: 'protocol',
      width: 120,
      render: (v, row) => protocolName(v || row.type)
    }
  ]

  return (
    <div className="block block-bottom">
      <div className="bg-white">
        <div style={{ padding: 15 }}>
          <Space>
            <Button icon={<PlusOutlined />} onClick={openCreate} disabled={sortMode} />
            <Input
              placeholder="搜索节点名称、地址、ID 或授权用户"
              style={{ width: 260 }}
              value={search}
              disabled={sortMode}
              onChange={(e) => setSearch(e.target.value)}
            />
          </Space>
          <Button
            style={{ float: 'right' }}
            type="primary"
            loading={sortMode ? sortSaving : false}
            onClick={sortMode ? saveSort : enterSort}
          >
            {sortMode ? '保存排序' : '编辑排序'}
          </Button>
        </div>

        <DataTable
          dataSource={sortMode ? sortRows : displayRows}
          columns={sortMode ? sortColumns : columns}
          loading={loading}
          pagination={false}
          scroll={{ x: 1200 }}
          rowClassName={(row, index) => {
            if (!sortMode) return ''
            let className = 'v2board-sort-row'
            if (dragIndex === index) className += ' v2board-sort-dragging'
            if (dropTarget && dropTarget.index === index) {
              className += dropTarget.position === 'before' ? ' v2board-drop-before' : ' v2board-drop-after'
            }
            return className
          }}
          onRow={
            sortMode
              ? (record, index) => ({
                  onDragOver: (event) => onDragOver(event, index),
                  onDrop: (event) => onDrop(event, index)
                })
              : undefined
          }
        />
      </div>

      <NodeEditDrawer
        key={editingNode ? editingNode.id : 'create'}
        open={open}
        node={editingNode}
        groups={groups}
        routes={routes}
        nodes={sorted}
        onClose={() => setOpen(false)}
        onSaved={load}
      />
    </div>
  )
}
