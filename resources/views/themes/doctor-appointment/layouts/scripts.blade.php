<script src="{{ asset('/js/jquery.js') }}"></script>
<script src="{{ asset('/js/bootstrap.bundle.js') }}"></script>
<script src="{{ asset('/js/react.development.js') }}"></script>
<script src="{{ asset('/js/react-dom.development.js') }}"></script>
<script src="{{ asset('/js/babel.min.js') }}"></script>
<script src="{{ asset('/js/html-react-parser.min.js') }}"></script>
<script src="{{ asset('/js/sweetalert2@11.js') }}"></script>
<script src="{{ asset('/js/axios.min.js') }}"></script>
<script src="{{ asset('/js/fontawesome.js') }}"></script>
<script src="{{ asset('/js/script.js?v=' . time()) }}"></script>
<script src="{{ asset('themes/' . active_theme() . '/js/app.js?v=' . time()) }}"></script>

@stack("scripts")