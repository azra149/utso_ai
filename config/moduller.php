<?php

// Menü ve sekmeler buradan üretilir. Sayfa satırı: [ad, rota, aktiflik deseni, (isteğe bağlı) roller]
return [
    'genel' => ['ad' => 'Genel Bakış', 'ikon' => 'M4 4h6v8H4zM4 16h6v4H4zM14 12h6v8h-6zM14 4h6v4h-6z', 'sayfalar' => [
        ['Pano', 'admin.dashboard', 'admin.dashboard'],
        ['Kontrol Merkezi', 'admin.tower', 'admin.tower'],
        ['Performans', 'admin.performance', 'admin.performance*'],
        ['Raporlar', 'admin.reports.index', 'admin.reports*'],
    ]],
    'cagri' => ['ad' => 'Çağrı ve Fon', 'ikon' => 'M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0-18 0M12 12m-4 0a4 4 0 1 0 8 0a4 4 0 1 0-8 0M12 12l6-6', 'sayfalar' => [
        ['Çağrı Radarı', 'admin.radar.index', 'admin.radar.*'],
        ['Eşleştirici', 'admin.matcher.index', 'admin.matcher.*'],
        ['Araştırma & Yönlendirme', 'admin.yonlendirici', 'admin.yonlendirici*'],
        ['Çağrı Ara ve Bütçe', 'cagri.liste', 'cagri.*'],
        ['Fon Havuzu', 'admin.funding_calls.index', 'admin.funding_calls.*'],
    ]],
    'gelistirme' => ['ad' => 'Proje Geliştirme', 'ikon' => 'M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.700V16h8v-1.300A7 7 0 0 0 12 2', 'sayfalar' => [
        ['İhtiyaç Havuzu', 'admin.demands.index', 'admin.demands.*'],
        ['Ön Değerlendirme', 'admin.evaluations.index', 'admin.evaluations.*'],
        ['Proje Portföyü', 'admin.projects.index', 'admin.projects.*|admin.budget.*|admin.analyses.*'],
    ]],
    'yurutme' => ['ad' => 'Proje Yürütme', 'ikon' => 'M9 11l3 3 8-8M20 12v7a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h9', 'sayfalar' => [
        ['Takip', 'admin.takip.ozet', 'admin.takip.*'],
        ['Görevler', 'admin.tasks.index', 'admin.tasks.*'],
        ['İş Paketleri', 'admin.work_packages.index', 'admin.work_packages.*'],
        ['Ortaklar', 'admin.partners.index', 'admin.partners.*|admin.project_partners.*'],
        ['Satın Alma', 'admin.procurements.index', 'admin.procurements.*'],
        ['Riskler', 'admin.risks.index', 'admin.risks.*'],
    ]],
    'bilgi' => ['ad' => 'Bilgi Merkezi', 'ikon' => 'M3 19a9 9 0 0 1 9 0a9 9 0 0 1 9 0M3 6a9 9 0 0 1 9 0a9 9 0 0 1 9 0M3 6v13M12 6v13M21 6v13', 'sayfalar' => [
        ['Kurumsal Hafıza', 'admin.knowledge.index', 'admin.knowledge.*'],
        ['Portal İçerikleri', 'admin.portal.index', 'admin.portal.*', 'super-admin|yonetici|uzman'],
        ['Sıkça Sorulan Sorular', 'sss', 'sss|admin.faqs.*'],
    ]],
    'yonetim' => ['ad' => 'Yönetim', 'ikon' => 'M12 3l8 3v6c0 5-3.500 8-8 9-4.500-1-8-4-8-9V6z', 'sayfalar' => [
        ['Kullanıcılar', 'admin.users.index', 'admin.users.*', 'super-admin|yonetici'],
        ['İşlem Geçmişi', 'admin.islem-gecmisi', 'admin.islem-gecmisi', 'super-admin|yonetici'],
    ]],
];
