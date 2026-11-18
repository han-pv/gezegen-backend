/*
 * Gezegen API docs renderer. No libraries, no internet.
 * Reads the OpenAPI JSON (docs/openapi.json) and returns HTML as a string.
 * Used by resources/views/docs/api.blade.php. Can also run in Node: require('./api-docs.js').render(spec)
 */
(function (root) {
    'use strict';

    function esc(value) {
        return String(value === undefined || value === null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    // Tiny markdown: `code`, **bold**, new lines. Everything is escaped first.
    function md(text) {
        return esc(text)
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
            .replace(/\n\n/g, '<br><br>').replace(/\n/g, '<br>');
    }

    function makeResolver(spec) {
        return function resolve(node) {
            var guard = 0;
            while (node && node.$ref && guard++ < 10) {
                var parts = node.$ref.replace(/^#\//, '').split('/');
                var target = spec;
                for (var i = 0; i < parts.length; i++) {
                    target = target ? target[parts[i]] : undefined;
                }
                node = target;
            }
            return node || {};
        };
    }

    // Resolve a $ref and merge "allOf" (properties of all parts). "oneOf": use the first choice.
    function flatten(schema, resolve) {
        schema = resolve(schema);

        if (schema.allOf) {
            var merged = { type: 'object', properties: {}, required: [] };
            schema.allOf.forEach(function (part) {
                part = flatten(part, resolve);
                Object.keys(part.properties || {}).forEach(function (key) { merged.properties[key] = part.properties[key]; });
                merged.required = merged.required.concat(part.required || []);
            });
            ['nullable', 'description', 'example'].forEach(function (key) {
                if (schema[key] !== undefined) { merged[key] = schema[key]; }
            });
            return merged;
        }

        if (schema.oneOf && schema.oneOf.length) {
            return flatten(schema.oneOf[0], resolve);
        }

        return schema;
    }

    function typeOf(schema, resolve) {
        schema = flatten(schema, resolve);
        if (schema.type === 'array') {
            return 'array of ' + typeOf(schema.items || {}, resolve);
        }
        var t = schema.type || 'object';
        if (schema.format) { t += ' (' + schema.format + ')'; }
        if (schema.enum) { t += ' [' + schema.enum.join(' | ') + ']'; }
        return t;
    }

    // Build an example value from a schema. "example" wins. Depth limit stops recursive schemas (Review.replies).
    function example(schema, resolve, depth) {
        schema = flatten(schema, resolve);
        depth = depth || 0;
        if (schema.example !== undefined) { return schema.example; }
        if (schema.default !== undefined) { return schema.default; }
        if (schema.enum) { return schema.enum[0]; }

        if (schema.type === 'array') {
            return depth > 3 ? [] : [example(schema.items || {}, resolve, depth + 1)];
        }
        if (schema.type === 'integer') { return 1; }
        if (schema.type === 'number') { return 1.5; }
        if (schema.type === 'boolean') { return true; }
        if (schema.type === 'string') {
            if (schema.format === 'date-time') { return '2026-11-11T10:00:00.000000Z'; }
            if (schema.format === 'binary') { return '(file)'; }
            return 'string';
        }

        var out = {};
        if (schema.properties) {
            if (depth > 3) { return out; }
            Object.keys(schema.properties).forEach(function (name) {
                out[name] = example(schema.properties[name], resolve, depth + 1);
            });
        }
        return out;
    }

    // Flat list of fields: {name, type, required, description}. Goes into nested objects/arrays (max 2 levels).
    function fields(schema, resolve, prefix, depth, out) {
        schema = flatten(schema, resolve);
        out = out || [];
        prefix = prefix || '';
        depth = depth || 0;

        if (schema.type === 'array' && schema.items) {
            var item = flatten(schema.items, resolve);
            if (item.properties && depth < 2) { fields(item, resolve, prefix + '[]', depth + 1, out); }
            return out;
        }

        var required = schema.required || [];
        Object.keys(schema.properties || {}).forEach(function (name) {
            var prop = schema.properties[name];
            var real = flatten(prop, resolve);
            var nullable = real.nullable ? ', nullable' : '';
            out.push({
                name: prefix ? prefix + '.' + name : name,
                type: typeOf(prop, resolve) + nullable,
                required: required.indexOf(name) !== -1,
                description: real.description || ''
            });
            var inner = real.type === 'array' ? flatten(real.items || {}, resolve) : real;
            if ((real.type === 'object' || inner.properties) && inner.properties && depth < 1) {
                fields(real.type === 'array' ? real.items : real, resolve, prefix ? prefix + '.' + name : name, depth + 1, out);
            }
        });
        return out;
    }

    function fieldsTable(list) {
        if (!list.length) { return ''; }
        var html = '<table class="table table-sm table-bordered align-middle mb-2 doc-table"><thead><tr>' +
            '<th>Field</th><th>Type</th><th>Required</th><th>Description</th></tr></thead><tbody>';
        list.forEach(function (f) {
            html += '<tr><td><code>' + esc(f.name) + '</code></td><td>' + esc(f.type) + '</td><td>' +
                (f.required ? '<span class="badge text-bg-danger">required</span>' : '<span class="text-muted">optional</span>') +
                '</td><td>' + md(f.description) + '</td></tr>';
        });
        return html + '</tbody></table>';
    }

    function json(value) {
        return '<pre class="doc-code">' + esc(JSON.stringify(value, null, 2)) + '</pre>';
    }

    // One example, or several named ones ("examples": {name: {summary, value}}), or one made from the schema.
    function samples(media, resolve) {
        if (media.examples) {
            return Object.keys(media.examples).map(function (name) {
                var item = media.examples[name];
                return '<div class="small text-muted mt-1">' + esc(item.summary || name) + '</div>' + json(item.value);
            }).join('');
        }

        return json(media.example !== undefined ? media.example : example(media.schema || {}, resolve));
    }

    function parametersTable(params, resolve) {
        if (!params.length) { return ''; }
        var html = '<h6 class="doc-h">Parameters</h6><table class="table table-sm table-bordered align-middle doc-table"><thead><tr>' +
            '<th>Name</th><th>In</th><th>Type</th><th>Required</th><th>Description</th></tr></thead><tbody>';
        params.forEach(function (p) {
            p = resolve(p);
            var desc = p.description || '';
            if (p.example !== undefined) { desc += (desc ? '\n' : '') + 'Example: `' + p.example + '`'; }
            if (p.schema && p.schema.default !== undefined) { desc += (desc ? '\n' : '') + 'Default: `' + p.schema.default + '`'; }
            html += '<tr><td><code>' + esc(p.name) + '</code></td><td>' + esc(p.in) + '</td><td>' +
                esc(typeOf(p.schema || {}, resolve)) + '</td><td>' +
                (p.required ? '<span class="badge text-bg-danger">required</span>' : '<span class="text-muted">optional</span>') +
                '</td><td>' + md(desc) + '</td></tr>';
        });
        return html + '</tbody></table>';
    }

    function requestBody(body, resolve) {
        if (!body) { return ''; }
        body = resolve(body);
        var html = '<h6 class="doc-h">Request body' + (body.required ? ' <span class="badge text-bg-danger">required</span>' : '') + '</h6>';
        Object.keys(body.content || {}).forEach(function (type) {
            var media = body.content[type];
            html += '<div class="mb-1"><span class="badge text-bg-secondary">' + esc(type) + '</span></div>';
            html += fieldsTable(fields(media.schema || {}, resolve));
            html += samples(media, resolve);
        });
        return html;
    }

    function responses(map, resolve) {
        var html = '<h6 class="doc-h">Responses</h6>';
        Object.keys(map || {}).forEach(function (code) {
            var res = resolve(map[code]);
            var cls = code.charAt(0) === '2' ? 'text-bg-success' : (code.charAt(0) === '4' ? 'text-bg-warning' : 'text-bg-secondary');
            html += '<div class="doc-response"><div><span class="badge ' + cls + '">' + esc(code) + '</span> ' + md(res.description) + '</div>';
            Object.keys(res.content || {}).forEach(function (type) {
                var media = res.content[type];
                var list = fields(media.schema || {}, resolve);
                if (list.length) {
                    html += '<details class="mt-1"><summary class="small text-muted">Fields</summary>' + fieldsTable(list) + '</details>';
                }
                html += samples(media, resolve);
            });
            html += '</div>';
        });
        return html;
    }

    function operation(path, method, op, resolve, pathParams) {
        var locked = !!(op.security && op.security.length);
        var params = (pathParams || []).concat(op.parameters || []);
        var search = (method + ' ' + path + ' ' + (op.summary || '') + ' ' + (op.description || '')).toLowerCase();

        var html = '<details class="doc-op doc-' + esc(method) + '" data-search="' + esc(search) + '"><summary>' +
            '<span class="doc-method">' + esc(method.toUpperCase()) + '</span>' +
            '<code class="doc-path">' + esc(path) + '</code>' +
            '<span class="doc-summary">' + esc(op.summary || '') + '</span>' +
            '<span class="doc-lock ' + (locked ? 'is-locked' : 'is-open') + '">' + (locked ? '&#128274; token' : '&#128275; open') + '</span>' +
            '</summary><div class="doc-body">';

        if (op.description) { html += '<p>' + md(op.description) + '</p>'; }
        html += '<p class="small">Auth: ' + (locked
            ? '<strong>Token required.</strong> Send <code>Authorization: Bearer &lt;token&gt;</code>.'
            : '<strong>Open.</strong> No token needed.') + '</p>';
        html += parametersTable(params, resolve);
        html += requestBody(op.requestBody, resolve);
        html += responses(op.responses, resolve);
        return html + '</div></details>';
    }

    function render(spec) {
        var resolve = makeResolver(spec);
        var info = spec.info || {};
        var server = (spec.servers && spec.servers[0]) || null;
        var base = server ? server.url : '';
        if (server && server.variables) {
            Object.keys(server.variables).forEach(function (key) {
                base = base.replace('{' + key + '}', server.variables[key].default);
            });
        }

        var html = '<header class="doc-head"><h1>' + esc(info.title) + ' <small>v' + esc(info.version) + '</small></h1>' +
            '<p>' + md(info.description) + '</p>' +
            (base ? '<p class="small mb-0">Base URL: <code>' + esc(base) + '</code></p>' : '') + '</header>';

        var tags = (spec.tags || []).map(function (t) { return t; });
        var byTag = {};
        Object.keys(spec.paths || {}).forEach(function (path) {
            var item = spec.paths[path];
            Object.keys(item).forEach(function (method) {
                if (method === 'parameters') { return; }
                var op = item[method];
                var tag = (op.tags && op.tags[0]) || 'Other';
                if (!byTag[tag]) {
                    byTag[tag] = [];
                    if (!tags.some(function (t) { return t.name === tag; })) { tags.push({ name: tag }); }
                }
                byTag[tag].push(operation(path, method, op, resolve, item.parameters));
            });
        });

        tags.forEach(function (tag) {
            if (!byTag[tag.name]) { return; }
            html += '<section class="doc-tag"><h2>' + esc(tag.name) + '</h2>' +
                (tag.description ? '<p class="text-muted">' + md(tag.description) + '</p>' : '') +
                byTag[tag.name].join('') + '</section>';
        });

        return html;
    }

    var api = { render: render, example: example, fields: fields, makeResolver: makeResolver };
    if (typeof module !== 'undefined' && module.exports) { module.exports = api; }
    root.ApiDocs = api;
})(typeof window !== 'undefined' ? window : globalThis);
