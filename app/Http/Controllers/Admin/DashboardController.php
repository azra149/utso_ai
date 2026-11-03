<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demand; // Talep modeli tekrar eklendi
use App\Models\FundingCall;
use App\Models\Evaluation;
use App\Models\Project;
use App\Models\Task;
use App\Models\KnowledgeBase;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. İstatistik Kartları Verileri
        $totalDemands = class_exists(Demand::class) ? Demand::count() : 0; // Güvenli kontrol
        $totalFundingCalls = FundingCall::count();
        $totalEvaluations = Evaluation::count();
        $totalProjects = Project::count();
                $totalBudget = Project::where('currency', 'TRY')->sum('budget');
        $totalTasks = Task::count();
        $completedTasks = Task::where('status', 'Tamamlandı')->count();
        $totalKnowledge = KnowledgeBase::count();

        // 2. Grafik Verileri
        $stageData = Project::select('stage', DB::raw('count(*) as total'))
            ->groupBy('stage')
            ->pluck('total', 'stage');

        $taskStatusData = Task::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        // 3. Tablo Özetleri
        $recentProjects = Project::latest()->take(5)->get();
        $recentTasks = Task::with('project')->latest()->take(5)->get();
        $recentKnowledge = KnowledgeBase::latest()->take(4)->get();

        return view('admin.dashboard', compact(
            'totalDemands',
            'totalFundingCalls',
            'totalEvaluations',
            'totalProjects',
            'totalBudget',
            'totalTasks',
            'completedTasks',
            'totalKnowledge',
            'recentProjects',
            'recentTasks',
            'recentKnowledge',
            'stageData',
            'taskStatusData'
        ));
    }
}