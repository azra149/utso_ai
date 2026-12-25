<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DemandController;
use App\Http\Controllers\Admin\FundingCallController;
use App\Http\Controllers\Admin\EvaluationController;
use App\Http\Controllers\Admin\EvaluationAiController;
use App\Http\Controllers\Admin\EvaluationAutoController;
use App\Http\Controllers\Admin\EvaluationProjectController;
use App\Http\Controllers\Admin\ProjectDesignController;
use App\Http\Controllers\Admin\ProjectMemoryController;
use App\Http\Controllers\Admin\ProjectContractController;
use App\Http\Controllers\Admin\YonlendiriciController;
use App\Http\Controllers\Admin\TakipController;
use App\Http\Controllers\Admin\ProjectFileController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ProjectGateController;           
use App\Http\Controllers\Admin\ControlTowerController;
use App\Http\Controllers\Admin\PerformanceController;
use App\Http\Controllers\Admin\DemandDecisionController;
use App\Http\Controllers\Admin\BudgetController;
use App\Http\Controllers\Admin\BudgetPaymentController;
use App\Http\Controllers\Admin\DocumentAgentController;
use App\Http\Controllers\Admin\AnalysisTransferController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\TaskController;
use App\Http\Controllers\Admin\KnowledgeBaseController;
use App\Http\Controllers\Admin\RiskController;
use App\Http\Controllers\Admin\RadarController;
use App\Http\Controllers\Admin\MatcherController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\ProjectPartnerController;
use App\Http\Controllers\Admin\ProjectAiController;
use App\Http\Controllers\Admin\ProcurementController;
use App\Http\Controllers\Admin\WorkPackageController;
// Herkese açık sayfalar
Route::get('/cagrilar', [\App\Http\Controllers\CagriController::class, 'liste'])->middleware('throttle:60,1')->name('cagri.liste');
Route::get('/cagrilar/{externalCall}', [\App\Http\Controllers\CagriController::class, 'detay'])->name('cagri.detay');
Route::get('/portal/{portal}', [\App\Http\Controllers\MisafirController::class, 'detay'])->name('portal.detay');
// Asistan giriş yapmadan da kullanılır (yalnızca herkese açık bilgiler)
Route::post('/asistan', [\App\Http\Controllers\AsistanController::class, 'sor'])->middleware('throttle:10,1')->name('asistan.sor');

// Misafir ana sayfası
Route::get('/', [\App\Http\Controllers\MisafirController::class, 'index'])->name('home');

// Giriş yapmamış kullanıcılar
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.post');
});

// Giriş yapmış kullanıcılar
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::delete('/arama-gecmisi', [\App\Http\Controllers\AramaGecmisiController::class, 'temizle'])->name('arama-gecmisi.temizle');
    Route::delete('/arama-gecmisi/{id}', [\App\Http\Controllers\AramaGecmisiController::class, 'sil'])->whereNumber('id')->name('arama-gecmisi.sil');

    Route::get('/sss', [\App\Http\Controllers\SssController::class, 'index'])->name('sss');

    // Köşedeki asistan
    Route::middleware('role:super-admin|yonetici|uzman|mali-idari|birim|uye|misafir')->group(function () {
        Route::post('/asistan/takip/{externalCall}', [\App\Http\Controllers\AsistanController::class, 'takip'])->name('asistan.takip');
    });

    // Çağrı bilgisi ve Artı/Eksi değerlendirmesi
    Route::middleware('role:super-admin|yonetici|uzman')->group(function () {
        Route::put('/cagrilar/{externalCall}/bilgi', [\App\Http\Controllers\CagriController::class, 'bilgi'])->name('cagri.bilgi');
        Route::post('/cagrilar/{externalCall}/arti-eksi', [\App\Http\Controllers\CagriController::class, 'artiEksi'])->middleware('throttle:10,1')->name('cagri.arti-eksi');
        Route::resource('admin/portal', \App\Http\Controllers\Admin\PortalContentController::class)
            ->only(['index', 'store', 'update', 'destroy'])->names('admin.portal');
    });

    // SSS yönetimi
    Route::resource('admin/faqs', \App\Http\Controllers\Admin\FaqController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->names('admin.faqs')
        ->middleware('role:super-admin|yonetici|uzman');
    Route::get('/dashboard', fn () => redirect()->route(
        auth()->user()->hasAnyRole(['super-admin', 'yonetici', 'uzman', 'mali-idari', 'birim']) ? 'admin.dashboard' : 'uye.panel'
    ))->name('dashboard');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // Rolü olmayan kimse admin alanına giremez
    $tumRoller = 'super-admin|yonetici|uzman|mali-idari|birim';

    Route::prefix('admin')->middleware("role:$tumRoller")->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('radar', [RadarController::class, 'index'])->name('admin.radar.index');
        Route::post('radar/guncelle', [\App\Http\Controllers\Admin\CagriGuncelleController::class, 'baslat'])
            ->middleware(['role:super-admin|yonetici|uzman', 'throttle:3,1'])
            ->name('admin.radar.guncelle');
        Route::get('bildirimler', [\App\Http\Controllers\Admin\BildirimController::class, 'index'])->name('admin.bildirimler');
        Route::post('bildirimler/okundu', [\App\Http\Controllers\Admin\BildirimController::class, 'okundu'])->name('admin.bildirimler.okundu');
        Route::post('bildirimler/hazirla', [\App\Http\Controllers\Admin\BildirimController::class, 'hazirla'])->name('admin.bildirimler.hazirla');
        Route::post('radar/guncelle/sifirla', [\App\Http\Controllers\Admin\CagriGuncelleController::class, 'sifirla'])
            ->middleware('role:super-admin|yonetici|uzman')
            ->name('admin.radar.guncelle.sifirla');
        Route::get('islem-gecmisi', [\App\Http\Controllers\Admin\ActivityLogController::class, 'index'])
            ->middleware('role:super-admin|yonetici')
            ->name('admin.islem-gecmisi');
        Route::get('raporlar/yonetim/indir', [\App\Http\Controllers\Admin\ReportExportController::class, 'yonetim'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.reports.export.yonetim');
        Route::get('raporlar/proje/{project}/teknik/indir', [\App\Http\Controllers\Admin\ReportExportController::class, 'teknik'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.reports.export.teknik');
        Route::get('raporlar/proje/{project}/finansal/indir', [\App\Http\Controllers\Admin\ReportExportController::class, 'finansal'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.reports.export.finansal');
        Route::post('radar/{externalCall}/transfer', [RadarController::class, 'transfer'])
            ->middleware('role:super-admin|yonetici|uzman')
            ->name('admin.radar.transfer');
                    Route::get('matcher', [MatcherController::class, 'index'])->name('admin.matcher.index');
        Route::post('matcher', [MatcherController::class, 'match'])->middleware('throttle:10,1')->name('admin.matcher.match');
                Route::get('tower', [ControlTowerController::class, 'index'])->name('admin.tower');
                        Route::get('demands/{demand}/karar', [DemandDecisionController::class, 'show'])->name('admin.demands.decision');
        Route::post('demands/{demand}/karar', [DemandDecisionController::class, 'decide'])
            ->middleware('role:super-admin|yonetici')
            ->name('admin.demands.decide');
        Route::get('projects/{project}/butce', [BudgetController::class, 'index'])->name('admin.projects.budget');
        Route::middleware('role:super-admin|yonetici|uzman|mali-idari')->group(function () {
            Route::post('projects/{project}/butce', [BudgetController::class, 'store'])->name('admin.projects.budget.store');
            Route::get('butce-kalemleri/{item}/duzenle', [BudgetController::class, 'edit'])->name('admin.budget.edit');
            Route::put('butce-kalemleri/{item}', [BudgetController::class, 'update'])->name('admin.budget.update');
            Route::delete('butce-kalemleri/{item}', [BudgetController::class, 'destroy'])->name('admin.budget.destroy');
                        Route::post('projects/{project}/butce/senkronla', [BudgetController::class, 'senkronla'])->name('admin.projects.budget.sync');
            Route::post('butce-kalemleri/{item}/odemeler', [BudgetPaymentController::class, 'store'])->name('admin.budget.payment.store');
            Route::delete('butce-odemeleri/{payment}', [BudgetPaymentController::class, 'destroy'])->name('admin.budget.payment.destroy');
        });            
                        Route::get('performance', [PerformanceController::class, 'index'])->name('admin.performance');
        Route::post('performance/manuel', [PerformanceController::class, 'saveManual'])
            ->middleware('role:super-admin|yonetici|uzman')
            ->name('admin.performance.manual');
                Route::post('evaluations/{evaluation}/ai-oneri', [EvaluationAiController::class, 'oner'])
            ->middleware(['role:super-admin|yonetici|uzman', 'throttle:6,1'])
            ->name('admin.evaluations.ai');
                    Route::post('evaluations/ai-kriterler', [EvaluationAutoController::class, 'kriterler'])
            ->middleware(['role:super-admin|yonetici|uzman', 'throttle:8,1'])
            ->name('admin.evaluations.auto');
                    Route::post('evaluations/{evaluation}/proje', [EvaluationProjectController::class, 'store'])
            ->middleware(['role:super-admin|yonetici|uzman', 'throttle:10,1'])
            ->name('admin.evaluations.project');
                    Route::get('projects/{project}/tasarim', [ProjectDesignController::class, 'edit'])->name('admin.projects.design');
        Route::put('projects/{project}/tasarim', [ProjectDesignController::class, 'update'])
            ->middleware('role:super-admin|yonetici|uzman')
            ->name('admin.projects.design.update');
        Route::post('projects/{project}/tasarim/karar', [ProjectDesignController::class, 'decide'])
            ->middleware('role:super-admin|yonetici')
            ->name('admin.projects.design.decide');
                    Route::post('projects/{project}/tasarim/ai/{tur}', [ProjectAiController::class, 'oner'])
->whereIn('tur', ['gelistirme', 'kalite', 'partner', 'risk', 'izleme', 'rapor', 'butce'])
            ->middleware(['role:super-admin|yonetici|uzman', 'throttle:6,1'])
            ->name('admin.projects.design.ai');
                    Route::get('projects/{project}/kapilar', [ProjectGateController::class, 'index'])->name('admin.projects.gates');
            Route::get('projects/{project}/hafiza', [ProjectMemoryController::class, 'edit'])->name('admin.projects.memory');
        Route::put('projects/{project}/hafiza', [ProjectMemoryController::class, 'update'])
            ->middleware('role:super-admin|yonetici|uzman')
            ->name('admin.projects.memory.update');
            Route::get('projects/{project}/sozlesmeler', [ProjectContractController::class, 'index'])->name('admin.projects.contracts');
        Route::middleware('role:super-admin|yonetici|uzman|mali-idari')->group(function () {
            Route::post('projects/{project}/sozlesmeler', [ProjectContractController::class, 'store'])->name('admin.projects.contracts.store');
            Route::put('sozlesmeler/{contract}', [ProjectContractController::class, 'update'])->name('admin.contracts.update');
            Route::delete('sozlesmeler/{contract}', [ProjectContractController::class, 'destroy'])->name('admin.contracts.destroy');
        });
                    Route::get('projects/{project}/asistan', [ProjectAiController::class, 'sayfa'])
                        ->middleware('role:super-admin|yonetici|uzman')
                        ->name('admin.projects.assistant');                       
                    Route::get('projects/{project}/kapilar/{gate}', [ProjectGateController::class, 'show'])
            ->whereIn('gate', ['kalite', 'kickoff', 'kapanis', 'kurumsal'])
            ->name('admin.projects.gate');
        Route::put('projects/{project}/kapilar/{gate}', [ProjectGateController::class, 'update'])
            ->whereIn('gate', ['kalite', 'kickoff', 'kapanis', 'kurumsal'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.projects.gate.update');
        Route::post('projects/{project}/kapilar/{gate}/karar', [ProjectGateController::class, 'decide'])
            ->whereIn('gate', ['kalite', 'kickoff', 'kapanis', 'kurumsal'])
            ->middleware('role:super-admin|yonetici')
            ->name('admin.projects.gate.decide');
                    Route::get('projects/{project}/dosya', [ProjectFileController::class, 'index'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.projects.file');
        Route::post('projects/{project}/dosya', [ProjectFileController::class, 'store'])
            ->middleware(['role:super-admin|yonetici|uzman|mali-idari', 'throttle:20,1'])
            ->name('admin.projects.file.store');
        Route::delete('projects/{project}/dosya/{belge}', [ProjectFileController::class, 'destroy'])
            ->middleware('role:super-admin|yonetici|uzman')
            ->name('admin.projects.file.destroy');
                    Route::get('raporlar', [ReportController::class, 'index'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.reports.index');
        Route::get('raporlar/yonetim', [ReportController::class, 'management'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.reports.management');
        Route::get('raporlar/proje/{project}/teknik', [ReportController::class, 'technical'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.reports.technical');
        Route::get('raporlar/proje/{project}/finansal', [ReportController::class, 'financial'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.reports.financial');
                    Route::post('knowledge/{knowledge}/analiz', [DocumentAgentController::class, 'analyze'])
            ->middleware(['role:super-admin|yonetici|uzman', 'throttle:6,1'])
            ->name('admin.knowledge.analyze');
        Route::get('analyses/{analysis}', [DocumentAgentController::class, 'show'])->name('admin.analyses.show');
                Route::post('analyses/{analysis}/aktar', [AnalysisTransferController::class, 'aktar'])
            ->middleware('role:super-admin|yonetici|uzman')
            ->name('admin.analyses.transfer');
        Route::post('analyses/{analysis}/reddet', [AnalysisTransferController::class, 'reddet'])
            ->middleware('role:super-admin|yonetici|uzman')
            ->name('admin.analyses.reject');

        // adres => [controller, rota adı, DEĞİŞTİREBİLEN roller]
        $moduller = [
            'demands'       => [DemandController::class,        'admin.demands',        'super-admin|yonetici|uzman|birim'],
            'funding-calls' => [FundingCallController::class,   'admin.funding_calls',  'super-admin|yonetici|uzman'],
            'evaluations'   => [EvaluationController::class,    'admin.evaluations',    'super-admin|yonetici|uzman'],
            'projects'      => [ProjectController::class,       'admin.projects',       'super-admin|yonetici|uzman|mali-idari'],
            'tasks'         => [TaskController::class,          'admin.tasks',          'super-admin|yonetici|uzman|mali-idari'],
            'knowledge'     => [KnowledgeBaseController::class, 'admin.knowledge',      'super-admin|yonetici|uzman|mali-idari'],
            'risks'         => [RiskController::class,          'admin.risks',          'super-admin|yonetici|uzman|mali-idari'],
            'partners'      => [PartnerController::class,       'admin.partners',       'super-admin|yonetici|uzman'],
            'procurements'  => [ProcurementController::class,   'admin.procurements',   'super-admin|yonetici|uzman|mali-idari'],
            'work-packages' => [WorkPackageController::class,   'admin.work_packages',  'super-admin|yonetici|uzman'],
                        ];

        foreach ($moduller as $adres => [$controller, $isim, $yazanlar]) {
            // Görmek: tüm roller
            Route::resource($adres, $controller)->only(['index'])->names($isim);

            // Eklemek, düzenlemek, silmek: sadece yetkili roller
            Route::middleware("role:$yazanlar")->group(function () use ($adres, $controller, $isim) {
                Route::resource($adres, $controller)
                    ->except(['index', 'create', 'show'])->names($isim);
            });
        }
        Route::middleware('role:super-admin|yonetici|uzman')->group(function () {
            Route::resource('project-partners', ProjectPartnerController::class)
                ->only(['store', 'edit', 'update', 'destroy'])
                ->names('admin.project_partners');
        });
        Route::get('projects/export/csv', [ProjectController::class, 'exportCsv'])
            ->name('admin.projects.export.csv');
    });

    // Üye paneli: hesap açan herkes (onay gerekmez); yalnızca kendi bildirimleri ve çağrı eşleştirici
    Route::prefix('uye')->middleware(['role:uye|misafir', \App\Http\Middleware\UyeSemaOnar::class])->name('uye.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Uye\PanelController::class, 'index'])->name('panel');
        Route::resource('ihtiyac', \App\Http\Controllers\Uye\IhtiyacController::class)
            ->parameters(['ihtiyac' => 'demand'])
            ->except(['show'])
            ->middleware('role:uye');
        Route::get('eslestirici', [\App\Http\Controllers\Admin\MatcherController::class, 'index'])->name('eslestirici.index');
        Route::get('arastirma', [\App\Http\Controllers\Admin\YonlendiriciController::class, 'index'])->name('arastirma');
        Route::post('eslestirici', [\App\Http\Controllers\Admin\MatcherController::class, 'match'])
            ->middleware('throttle:10,1')
            ->name('eslestirici.match');
    });

    // Kullanıcı yönetimi: sadece yönetici ve süper yönetici
    Route::prefix('admin/users')->middleware('role:super-admin|yonetici')->name('admin.users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('{user}', [UserController::class, 'update'])->name('update');
        Route::delete('{user}', [UserController::class, 'destroy'])->name('destroy');
    });

        // Yönetim tarafı sayfaları: yalnızca personel rolleri (üye rolü giremez)
        Route::middleware("role:$tumRoller")->group(function () {
            Route::get('arastirma', [YonlendiriciController::class, 'index'])->name('admin.yonlendirici');
            Route::get('takip', [TakipController::class, 'ozet'])->name('admin.takip.ozet');
            Route::get('takip/birim', [TakipController::class, 'birim'])->name('admin.takip.birim');
            Route::put('takip/gorev/{task}', [TakipController::class, 'gorevGuncelle'])->name('admin.takip.gorev');
            Route::put('takip/proje/{project}', [TakipController::class, 'projeGuncelle'])->name('admin.takip.proje');
            Route::get('arastirma/kacirilanlar', [YonlendiriciController::class, 'kacirilanlar'])
                ->middleware('role:super-admin|yonetici|uzman')
                ->name('admin.yonlendirici.kacirilanlar');
        });
});

require __DIR__.'/auth.php';