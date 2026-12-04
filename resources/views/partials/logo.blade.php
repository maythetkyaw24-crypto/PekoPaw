{{-- Peko Paw logo (public/images/logo.jpg). @include('partials.logo', ['href' => url, 'class' => 'logo-lg']) --}}
<a class="logo logo-img {{ $class ?? '' }}" href="{{ $href ?? route('home') }}" aria-label="Peko Paw – home">
    <img src="{{ asset('images/logo-sm.jpg') }}" srcset="{{ asset('images/logo-sm.jpg') }} 1x, {{ asset('images/logo.jpg') }} 3x" alt="Peko Paw – Pet Care &amp; Pet Hotel" width="420" height="280">
</a>
