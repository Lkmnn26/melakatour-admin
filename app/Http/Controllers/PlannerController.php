<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlannerController extends Controller
{
    public function __construct(private FirebaseService $firebase)
    {
    }

    public function index(Request $request): View
    {
        $planners = [];
        $search = trim((string) $request->query('search'));

        foreach ($this->firebase->list('planners') as $userKey => $items) {
            if (! is_array($items)) continue;

            foreach ($items as $plannerId => $planner) {
                if (! is_array($planner)) continue;
                $planner['_userKey'] = $userKey;
                $planner['_id'] = $plannerId;
                $planners[] = $planner;
            }
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $planners = array_values(array_filter($planners, fn ($item) => str_contains(
                mb_strtolower(implode(' ', [$item['visit'] ?? '', $item['date'] ?? '', $item['_userKey']])),
                $needle
            )));
        }

        usort($planners, fn ($a, $b) => strcmp((string) ($b['createdAt'] ?? $b['date'] ?? ''), (string) ($a['createdAt'] ?? $a['date'] ?? '')));

        return view('planners.index', compact('planners', 'search'));
    }
}
