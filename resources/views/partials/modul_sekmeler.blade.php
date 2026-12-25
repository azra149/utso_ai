@foreach(config('moduller') as $modul)
    @if(collect($modul['sayfalar'])->contains(fn ($s) => request()->routeIs(...explode('|', $s[2]))))
        <nav class="modul-sekmeler d-print-none" aria-label="{{ $modul['ad'] }}">
            <span class="modul-adi">{{ $modul['ad'] }}</span>
            @foreach($modul['sayfalar'] as $s)
                @if(empty($s[3]) || auth()->user()->hasAnyRole(explode('|', $s[3])))
                    <a href="{{ route($s[1]) }}" class="{{ request()->routeIs(...explode('|', $s[2])) ? 'active' : '' }}">{{ $s[0] }}</a>
                @endif
            @endforeach
        </nav>
        @break
    @endif
@endforeach
