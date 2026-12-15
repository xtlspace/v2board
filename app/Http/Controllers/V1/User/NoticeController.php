<?php

namespace App\Http\Controllers\V1\User;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use Illuminate\Http\Request;

class NoticeController extends Controller
{
    public function ticket()
    {
        return $this->byTag('工单');
    }

    private function byTag(string $tag)
    {
        $notices = Notice::where('show', 1)
            ->orderBy('updated_at', 'DESC')
            ->orderBy('created_at', 'DESC')
            ->get();

        $data = $notices->filter(function (Notice $notice) use ($tag) {
            $tags = $notice->tags;
            if (!is_array($tags)) {
                $tags = explode(',', (string) $tags);
            }
            $tags = array_map(function ($item) {
                return trim((string) $item);
            }, $tags);
            return in_array($tag, $tags, true);
        })->values();

        return response([
            'data' => $data
        ]);
    }

    public function fetch(Request $request)
    {
        if ($request->has('id')) {
            $id = $request->input('id');
            $notice = Notice::where('id', $id)
                ->where('show', 1)
                ->first();
    
            if (!$notice) {
                return response([
                    'message' => 'Notice not found'
                ], 404);
            }
    
            return response([
                'data' => $notice
            ]);
        }
    
        $current = $request->input('current', 1);
        $pageSize = $request->input('pageSize', 5);
    
        $pageSize = min(max($pageSize, 1), 100);
    
        $model = Notice::orderBy('updated_at', 'DESC')
            ->orderBy('created_at', 'DESC')
            ->where('show', 1);
    
        $total = $model->count();
        $res = $model->forPage($current, $pageSize)->get();
    
        return response([
            'data' => $res,
            'total' => $total
        ]);
    }

}