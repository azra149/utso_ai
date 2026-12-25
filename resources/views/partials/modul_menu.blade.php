<ul class="navbar-nav pt-lg-2">
    @foreach(config('moduller') as $modul)
        @php
            $sayfalar = collect($modul['sayfalar'])->filter(fn ($s) => empty($s[3]) || auth()->user()->hasAnyRole(explode('|', $s[3])));
            $aktif = $sayfalar->contains(fn ($s) => request()->routeIs(...explode('|', $s[2])));
        @endphp
        @continue($sayfalar->isEmpty())
        <li class="nav-item">
            <a class="nav-link {{ $aktif ? 'active' : '' }}" href="{{ route($sayfalar->first()[1]) }}">
                <span class="nav-link-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $modul['ikon'] }}"/></svg></span>
                <span class="nav-link-title">{{ $modul['ad'] }}</span>
            </a>
        </li>
    @endforeach
</ul>
