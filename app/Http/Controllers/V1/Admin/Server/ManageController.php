<?php

namespace App\Http\Controllers\V1\Admin\Server;

use App\Http\Controllers\Controller;
use App\Models\ServerV2node;
use App\Services\ServerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManageController extends Controller
{
    public function getNodes(Request $request)
    {
        $serverService = new ServerService();
        $servers = $serverService->getAllServers();
        $accessType = $request->input('access_type');
        if ($accessType !== null && $accessType !== '') {
            $servers = array_values(array_filter($servers, function ($server) use ($accessType) {
                return (int) ($server['access_type'] ?? 0) === (int) $accessType;
            }));
        }

        $customIds = [];
        foreach ($servers as $server) {
            if ((int) ($server['access_type'] ?? 0) === 1) {
                $customIds[] = (int) $server['id'];
            }
        }
        if (!empty($customIds)) {
            $rows = DB::table('v2_server_v2node_user as nu')
                ->join('v2_user as u', 'u.id', '=', 'nu.user_id')
                ->whereIn('nu.node_id', $customIds)
                ->orderBy('u.email')
                ->get(['nu.node_id', 'u.id', 'u.email']);
            $users = [];
            foreach ($rows as $row) {
                $users[(int) $row->node_id][] = [
                    'id' => (int) $row->id,
                    'email' => $row->email,
                ];
            }
            foreach ($servers as &$server) {
                if ((int) ($server['access_type'] ?? 0) === 1) {
                    $server['users'] = $users[(int) $server['id']] ?? [];
                }
            }
            unset($server);
        }

        return response([
            'data' => $servers
        ]);
    }

    public function sort(Request $request)
    {
        ini_set('post_max_size', '5m');
        $params = $request->input('v2node');
        if ($params === null) {
            $params = $_POST['v2node'] ?? [];
        }
        if (!is_array($params)) {
            abort(500, '参数错误');
        }
        DB::beginTransaction();
        foreach ($params as $id => $sort) {
            if (!is_numeric($sort)) {
                DB::rollBack();
                abort(500, '排序值错误');
            }
            $server = ServerV2node::find($id);
            if (!$server || !$server->update(['sort' => (int) $sort])) {
                DB::rollBack();
                abort(500, '保存失败');
            }
        }
        DB::commit();
        return response([
            'data' => true
        ]);
    }
}
