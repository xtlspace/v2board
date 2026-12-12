<?php

namespace App\Http\Controllers\V1\Guest;

use App\Http\Controllers\Controller;
use App\Models\Notice;

class NoticeController extends Controller
{
    public function purchase()
    {
        return $this->byTag('购买');
    }

    public function home()
    {
        return $this->byTag('首页');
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
}
