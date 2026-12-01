import React, { useEffect, useMemo, useState } from 'react'
import { Button, Input, Select, Space, Tag, Tooltip, message, Popconfirm } from 'antd'
import { api } from '../api/client'
import { DataTable, DrawerForm, TableBlock } from '../components/ui'
import NodeEditDrawer from '../components/NodeEditDrawer'
import { routeActionText } from '../utils'

const { TextArea } = Input

export default function ServerRoute() {
  const [rows, setRows] = useState([])
  const [nodes, setNodes] = useState([])
  const [groups, setGroups] = useState([])
  const [loading, setLoading] = useState(false)
  const [open, setOpen] = useState(false)
  const [saving, setSaving] = useState(false)
  const [record, setRecord] = useState({})
  const [nodeOpen, setNodeOpen] = useState(false)
  const [nodeRecord, setNodeRecord] = useState(null)

  const load = () => {
    setLoading(true)
    Promise.all([
      api.get('/server/route/fetch'),
      api.get('/server/manage/getNodes'),
      api.get('/server/group/fetch')
    ]).then(([routeRes, nodeRes, groupRes]) => {
      setLoading(false)
      if (routeRes.code === 200) setRows(routeRes.data || [])
      if (nodeRes.code === 200) setNodes(nodeRes.data || [])
      if (groupRes.code === 200) setGroups(groupRes.data || [])
    })
  }

  useEffect(load, [])

  const nodeRefs = useMemo(() => {
    const map = {}
    nodes.forEach((node) => {
      const routeIds = Array.isArray(node.route_id) ? node.route_id : node.route_id ? [node.route_id] : []
      routeIds.forEach((routeId) => {
        const key = String(routeId)
        if (!map[key]) map[key] = []
        map[key].push(node)
      })
    })
    return map
  }, [nodes])

  const matchText = (match) => {
    if (Array.isArray(match)) return match.join('\n')
    if (typeof match === 'string') return match
    return ''
  }

  const edit = (row) => {
    setRecord({ ...row, matchText: matchText(row.match) })
    setOpen(true)
  }

  const save = () => {
    const params = { ...record }
    params.match = (params.matchText || '')
      .split(/[\n,]/)
      .map((v) => v.trim())
      .filter(Boolean)
    delete params.matchText
    if (params.action === 'default_out') params.match = []
    if (!params.remarks) {
      message.warning('备注不能为空')
      return
    }
    setSaving(true)
    api.post('/server/route/save', params).then((res) => {
      setSaving(false)
      if (res.code === 200) {
        message.success('保存成功')
        setOpen(false)
        load()
      }
    })
  }

  const drop = (id) => {
    api.post('/server/route/drop', { id }).then((res) => {
      if (res.code === 200) {
        message.success('删除成功')
        load()
      }
    })
  }

  const columns = [
    { title: 'ID', dataIndex: 'id', key: 'id', width: 60 },
    { title: '备注', dataIndex: 'remarks', key: 'remarks', width: 230 },
    {
      title: '匹配数量',
      key: 'match',
      width: 130,
      render: (_, row) => {
        const count = Array.isArray(row.match) ? row.match.length : 0
        return count === 0 ? '无规则时默认' : `匹配 ${count} 条规则`
      }
    },
    { title: '动作', dataIndex: 'action', key: 'action', width: 190, render: (v) => routeActionText[v] || v },
    {
      title: '引用节点',
      key: 'refs',
      width: 380,
      onCell: () => ({ style: { whiteSpace: 'normal' } }),
      render: (_, row) => {
        const refs = nodeRefs[String(row.id)] || []
        if (!refs.length) return <span className="text-muted">-</span>
        return (
          <Space size={[4, 4]} wrap>
            {refs.map((node) => (
              <Tooltip key={node.id} title={node.name || `节点 #${node.id}`}>
                <Tag
                  color="blue"
                  className="v2board-node-ref-tag"
                  onClick={() => {
                    setNodeRecord(node)
                    setNodeOpen(true)
                  }}
                >
                  {node.id}
                </Tag>
              </Tooltip>
            ))}
          </Space>
        )
      }
    },
    {
      title: '操作',
      key: 'action',
      align: 'right',
      width: 110,
      fixed: 'right',
      render: (_, row) => (
        <Space>
          <a onClick={() => edit(row)}>编辑</a>
          <Popconfirm title="确定要删除该路由吗？" onConfirm={() => drop(row.id)} okText="删除" cancelText="取消">
            <a className="text-danger">删除</a>
          </Popconfirm>
        </Space>
      )
    }
  ]

  return (
    <TableBlock
      toolbar={
        <Button
          onClick={() => {
            setRecord({ remarks: '', matchText: '', action: 'block' })
            setOpen(true)
          }}
        >
          添加路由
        </Button>
      }
    >
      <DataTable dataSource={rows} columns={columns} loading={loading} pagination={false} scroll={{ x: 1100 }} />
      <DrawerForm title={record.id ? '编辑路由' : '创建路由'} open={open} onClose={() => setOpen(false)} onSubmit={save} submitting={saving}>
        <div className="form-group">
          <label>备注</label>
          <Input value={record.remarks} placeholder="请输入备注" onChange={(e) => setRecord({ ...record, remarks: e.target.value })} />
        </div>
        {record.action !== 'default_out' && (
          <div className="form-group">
            <label>
              匹配值{' '}
              <a href="https://xtls.github.io/config/routing.html#ruleobject" target="_blank" rel="noreferrer">
                填写参考
              </a>
            </label>
            <TextArea
              rows={5}
              value={record.matchText}
              placeholder={'example.com(关键字匹配)\ndomain:example.com(子域名匹配)\ngeosite:netflix(预定义域名列表)'}
              onChange={(e) => setRecord({ ...record, matchText: e.target.value })}
            />
          </div>
        )}
        <div className="form-group">
          <label>动作</label>
          <Select
            style={{ width: '100%' }}
            value={record.action}
            placeholder="请选择动作"
            onChange={(value) => setRecord({ ...record, action: value })}
            options={Object.keys(routeActionText).map((key) => ({ value: key, label: routeActionText[key] }))}
          />
        </div>
        {record.action === 'dns' && (
          <div className="form-group">
            <label>DNS服务器</label>
            <Input
              value={record.action_value}
              placeholder="请输入用于解析的DNS服务器地址"
              onChange={(e) => setRecord({ ...record, action_value: e.target.value })}
            />
          </div>
        )}
        {['route', 'route_ip', 'default_out'].includes(record.action) && (
          <div className="form-group">
            <label>
              Xray出站配置{' '}
              <a href="https://xtls.github.io/config/outbound.html" target="_blank" rel="noreferrer">
                填写参考
              </a>
            </label>
            <TextArea
              rows={8}
              value={record.action_value}
              onChange={(e) => setRecord({ ...record, action_value: e.target.value })}
            />
          </div>
        )}
      </DrawerForm>
      <NodeEditDrawer
        key={nodeRecord ? nodeRecord.id : 'node'}
        open={nodeOpen}
        node={nodeRecord}
        groups={groups}
        routes={rows}
        nodes={nodes}
        onClose={() => setNodeOpen(false)}
        onSaved={load}
      />
    </TableBlock>
  )
}
