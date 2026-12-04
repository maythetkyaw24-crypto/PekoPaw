{{-- v2.2 real-time sync settings for public/js/realtime.js (signed-in users only). --}}
@auth
<script>
    window.PEKO_RT = {
        poll: @json(route('realtime.poll', [], false)),
        stream: @json(route('realtime.stream', [], false)),
        driver: @json(config('realtime.driver', 'poll')),
        every: {{ max(2, (int) config('realtime.poll_seconds', 4)) }},
        cursor: {{ \App\Support\Realtime::lastId() }},
        me: {{ (int) auth()->id() }},
        scope: @json(request()->is('admin', 'admin/*') ? 'admin' : 'user')
    };
</script>
@endauth
