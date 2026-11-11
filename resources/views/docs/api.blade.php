<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gezegen API docs</title>
    {{-- Everything is local: no CDN, no internet. The page is drawn by public/js/api-docs.js from docs/openapi.json --}}
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <style>
        body { background: #f5f6f8; }
        .doc-wrap { max-width: 1000px; }
        .doc-head { background: #fff; border: 1px solid #dee2e6; border-radius: .5rem; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; }
        .doc-head h1 { font-size: 1.6rem; margin-bottom: .75rem; }
        .doc-head h1 small { font-size: .9rem; color: #6c757d; }
        .doc-tag h2 { font-size: 1.2rem; margin: 1.75rem 0 .25rem; border-bottom: 1px solid #dee2e6; padding-bottom: .4rem; }
        .doc-op { background: #fff; border: 1px solid; border-radius: .4rem; margin: .6rem 0; }
        .doc-op > summary { display: flex; align-items: center; gap: .75rem; padding: .5rem .75rem; cursor: pointer; list-style: none; flex-wrap: wrap; }
        .doc-op > summary::-webkit-details-marker { display: none; }
        .doc-method { min-width: 4.5rem; text-align: center; color: #fff; font-weight: 700; font-size: .8rem; padding: .3rem .5rem; border-radius: .3rem; }
        .doc-path { color: #212529; font-size: .95rem; background: none; }
        .doc-summary { color: #555; flex: 1 1 12rem; font-size: .9rem; }
        .doc-lock { font-size: .75rem; padding: .15rem .5rem; border-radius: 1rem; white-space: nowrap; }
        .doc-lock.is-locked { background: #fff3cd; color: #664d03; }
        .doc-lock.is-open { background: #d1e7dd; color: #0a3622; }
        .doc-get    { border-color: #61affe; background: #f2f9ff; } .doc-get    .doc-method { background: #61affe; }
        .doc-post   { border-color: #49cc90; background: #f1fbf6; } .doc-post   .doc-method { background: #49cc90; }
        .doc-put    { border-color: #fca130; background: #fff8ef; } .doc-put    .doc-method { background: #fca130; }
        .doc-delete { border-color: #f93e3e; background: #fff3f3; } .doc-delete .doc-method { background: #f93e3e; }
        .doc-body { background: #fff; border-top: 1px solid #dee2e6; padding: .75rem 1rem 1rem; }
        .doc-h { margin-top: 1rem; font-weight: 700; }
        .doc-code { background: #1e2228; color: #e6e6e6; padding: .75rem 1rem; border-radius: .35rem; font-size: .8rem; max-height: 22rem; overflow: auto; margin-bottom: .5rem; }
        .doc-response { margin-bottom: .75rem; }
        .doc-table { font-size: .85rem; background: #fff; }
        #docs-filter { max-width: 26rem; }
    </style>
</head>
<body>
    <div class="container doc-wrap py-4">
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <input id="docs-filter" type="search" class="form-control" placeholder="Filter: hotels, POST, token, review...">
            <button id="docs-open" type="button" class="btn btn-outline-secondary btn-sm">Expand all</button>
            <button id="docs-close" type="button" class="btn btn-outline-secondary btn-sm">Collapse all</button>
            <a class="btn btn-outline-primary btn-sm" href="{{ route('docs.spec') }}" download="openapi.json">Download openapi.json (Bruno)</a>
            <a class="btn btn-outline-dark btn-sm" href="{{ route('admin.dashboard') }}">Admin panel</a>
        </div>

        <div id="docs-root"><p class="text-muted">Loading...</p></div>
    </div>

    <script src="{{ asset('js/api-docs.js') }}"></script>
    <script>
        fetch(@json(route('docs.spec')), { headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (spec) {
                document.getElementById('docs-root').innerHTML = ApiDocs.render(spec);
            })
            .catch(function (error) {
                document.getElementById('docs-root').innerHTML = '<div class="alert alert-danger">Could not load the spec: ' + String(error) + '</div>';
            });

        function allOps() { return document.querySelectorAll('.doc-op'); }

        document.getElementById('docs-open').onclick = function () { allOps().forEach(function (d) { d.open = true; }); };
        document.getElementById('docs-close').onclick = function () { allOps().forEach(function (d) { d.open = false; }); };

        document.getElementById('docs-filter').oninput = function () {
            var words = this.value.toLowerCase().split(/\s+/).filter(Boolean);
            allOps().forEach(function (d) {
                var text = d.getAttribute('data-search') + (d.querySelector('.doc-lock').textContent.toLowerCase());
                d.style.display = words.every(function (w) { return text.indexOf(w) !== -1; }) ? '' : 'none';
            });
            document.querySelectorAll('.doc-tag').forEach(function (tag) {
                var any = Array.prototype.some.call(tag.querySelectorAll('.doc-op'), function (d) { return d.style.display !== 'none'; });
                tag.style.display = any ? '' : 'none';
            });
        };
    </script>
</body>
</html>
