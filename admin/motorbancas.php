<?php
require_once '../config/layout.php';
need('admin');
mb_schema();
$errs = [];
$formErr = '';
$created = null;
$keep = [];
$clusters = db()->query("SELECT * FROM clusters ORDER BY id")->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keep = $_POST;
    $rest = trim(preg_replace('#^\s*M\s*/\s*B\s*[-.:]?\s*#i', '', trim($_POST['name'] ?? '')));
    $name = 'M/B ' . $rest;
    $owner = trim($_POST['owner'] ?? '');
    $addr = trim($_POST['address'] ?? '');
    $con = trim($_POST['contact'] ?? '');
    $cap = (int)($_POST['capacity'] ?? 0);
    $cid = (int)($_POST['cluster'] ?? 0);
    $ok = db()->prepare("SELECT 1 FROM clusters WHERE id=?");
    $ok->execute([$cid]);
    if ($rest === '') $errs['name'] = 'Enter a name';
    elseif (strlen($rest) > 45) $errs['name'] = 'Use 45 characters or fewer';
    if ($owner === '') $errs['owner'] = 'Enter the owner';
    elseif (strlen($owner) > 100) $errs['owner'] = 'Use 100 characters or fewer';
    if (strlen($addr) < 2 || strlen($addr) > 160) $errs['address'] = 'Enter an address up to 160 characters';
    if (!preg_match('/^[0-9+\-\s()]{7,25}$/', $con)) $errs['contact'] = 'Enter a valid contact number';
    if ($cap < 1 || $cap > 500) $errs['capacity'] = 'Capacity must be 1 to 500';
    if (!$ok->fetch()) $errs['cluster'] = 'Choose a cluster';
    if (!$errs) {
        try {
            $base = preg_replace('/[^A-Z0-9]/', '', strtoupper($rest)) ?: 'MB';
            $user = strtolower($base);
            $pass = $base . '@' . random_int(1000, 9999);
            db()->beginTransaction();
            db()->prepare("INSERT INTO motorbancas(motorbanca_name,owner_name,address,contact,capacity,cluster_id) VALUES(?,?,?,?,?,?)")
                ->execute([$name, $owner, $addr, $con, $cap, $cid]);
            $id = db()->lastInsertId();
            db()->prepare("INSERT INTO users(username,password,temp_password,role,motorbanca_id) VALUES(?,?,?,'operator',?)")
                ->execute([$user, password_hash($pass, PASSWORD_DEFAULT), $pass, $id]);
            db()->commit();
            $created = ['name' => $name, 'user' => $user, 'pass' => $pass];
            $keep = [];
        } catch (PDOException $x) {
            if (db()->inTransaction()) db()->rollBack();
            if ($x->getCode() == 23000) $errs['name'] = 'That name is already registered';
            else $formErr = 'Could not save. Try again';
        }
    }
}
$list = db()->query("SELECT m.*, c.name cluster, u.username, u.temp_password FROM motorbancas m
    JOIN clusters c ON c.id=m.cluster_id LEFT JOIN users u ON u.motorbanca_id=m.id AND u.role='operator'
    ORDER BY m.id DESC")->fetchAll();
$total = count($list);
$state = $created ? 'ok' : (($errs || $formErr) ? 'error' : '');
$stl = [
    'Not Queued' => ['Not queued', 'n'],
    'Inspection' => ['Inspection', 'w'],
    'Queued' => ['Queued', 'g'],
    'Boarding' => ['Boarding', 'g'],
    'Departed' => ['Departed', 'd'],
    'Arrived' => ['Arrived', 'd'],
    'Completed' => ['Completed', 'd'],
];
$ico = fn($p, $c = '') => '<svg class="rg-i ' . $c . '" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
$P = [
    'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4-4"/>',
    'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 012-2h9"/>',
    'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'slash' => '<path d="M4 4l16 16"/>',
    'edit' => '<path d="M4 20l4-1 11-11a2 2 0 00-3-3L5 16l-1 4z"/><path d="M14 7l3 3"/>',
    'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
];
$copyBtn = fn($v, $label) => '<button type="button" class="rg-ib rg-cp" data-v="' . e($v) . '" aria-label="' . $label . '">' . $ico($P['copy'], 'i-c') . $ico($P['check'], 'i-ok') . '</button>';
$eyeBtn = '<button type="button" class="rg-ib rg-eye" aria-pressed="false" aria-label="Show password">' . $ico($P['eye'], 'i-eye') . $ico($P['eye'] . $P['slash'], 'i-eyeoff') . '</button>';
$val = fn($k) => e($keep[$k] ?? '');
$err = fn($k) => e($errs[$k] ?? '');
$inv = fn($k) => isset($errs[$k]) ? 'true' : 'false';
page_head('Register', 'admin');
?>
<h1 class="rg-title">Motorbancas</h1>
<div class="rg">
    <p class="rg-sub" id="rg-count"><?= $total ?> <?= $total === 1 ? 'motorbanca' : 'motorbancas' ?></p>
    <div class="rg-bar">
        <div class="rg-search">
            <?= $ico($P['search']) ?>
            <input id="rg-q" type="search" placeholder="Search" aria-label="Search motorbancas" autocomplete="off">
            <kbd>/</kbd>
        </div>
        <select id="rg-c" class="rg-sel" aria-label="Filter by cluster">
            <option value="">All clusters</option>
            <?php foreach ($clusters as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <button type="button" class="rg-pri rg-open"><?= $ico($P['plus']) ?>Register motorbanca</button>
    </div>
    <?php if (!$list): ?>
        <div class="rg-empty">
            <p>No motorbancas yet</p>
            <button type="button" class="rg-sec rg-open">Register motorbanca</button>
        </div>
    <?php else: ?>
        <div class="rg-wrap" id="rg-wrap">
            <table class="rg-t">
                <colgroup>
                    <col class="c1"><col class="c2"><col class="c3"><col class="c4"><col class="c5"><col class="c6">
                </colgroup>
                <thead>
                    <tr>
                        <th>Motorbanca</th>
                        <th>Owner</th>
                        <th class="rg-n">Seats</th>
                        <th>Status</th>
                        <th>Operator login</th>
                        <th><span class="rg-sr">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $m):
                        $nm = preg_replace('#^M/B\s*#', '', $m['motorbanca_name']);
                        $ad = $m['address'] ?? '';
                        $ct = $m['contact'] ?? '';
                        $ow = $m['owner_name'] === 'Not set' ? '' : $m['owner_name'];
                        $sl = $stl[$m['status']] ?? [$m['status'], 'n'];
                        $q = mb_strtolower(implode(' ', [$m['motorbanca_name'], $ow, $ad, $ct, $m['cluster'], $m['username'], $sl[0]])); ?>
                        <tr class="rg-row" data-q="<?= e($q) ?>" data-id="<?= (int)$m['id'] ?>" data-name="<?= e($nm) ?>" data-owner="<?= e($ow) ?>" data-address="<?= e($ad) ?>" data-contact="<?= e($ct) ?>" data-cap="<?= (int)$m['capacity'] ?>" data-cluster="<?= (int)$m['cluster_id'] ?>" data-status="<?= e($m['status']) ?>" data-user="<?= e($m['username']) ?>" data-pass="<?= e($m['temp_password']) ?>">
                            <td class="rg-nm"><b><?= e($m['motorbanca_name']) ?></b><small><?= e($m['cluster']) ?></small></td>
                            <td class="rg-ow"><b><?= $ow === '' ? 'Not set' : e($ow) ?></b><small><?= e(implode(' · ', array_filter([$ad, $ct]))) ?: 'No address or contact' ?></small></td>
                            <td class="rg-n rg-sc"><?= (int)$m['capacity'] ?></td>
                            <td class="rg-st"><i class="rg-dot rg-s-<?= $sl[1] ?>"></i><?= e($sl[0]) ?></td>
                            <td class="rg-lg">
                                <div><code><?= e($m['username']) ?></code><?= $copyBtn($m['username'], 'Copy username') ?></div>
                                <div><code class="rg-pw" data-pw="<?= e($m['temp_password']) ?>">••••••••</code><?= $eyeBtn ?><?= $copyBtn($m['temp_password'], 'Copy password') ?></div>
                            </td>
                            <td class="rg-ac"><button type="button" class="rg-ib rg-ed" aria-label="Edit <?= e($m['motorbanca_name']) ?>"><?= $ico($P['edit']) ?></button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="rg-empty" id="rg-none" hidden>
            <p id="rg-nonet">No motorbancas match</p>
            <button type="button" class="rg-sec" id="rg-clear">Clear search</button>
        </div>
    <?php endif; ?>
</div>
<div class="rg-ov" id="rg-ov" hidden></div>
<aside class="rg-dr" id="rg-dr" role="dialog" aria-modal="true" aria-labelledby="rg-dt" aria-hidden="true" data-state="<?= $state ?>" data-url="update_motorbanca.php">
    <header class="rg-dh">
        <h2 id="rg-dt">Register motorbanca</h2>
        <button type="button" class="rg-ib rg-close" aria-label="Close"><?= $ico($P['x']) ?></button>
    </header>
    <form method="post" id="rg-f" class="rg-df" novalidate <?= $created ? 'hidden' : '' ?>>
        <input type="hidden" name="mid" value="" disabled>
        <div class="rg-db">
            <p class="rg-ferr" id="e-form" role="alert"><?= e($formErr) ?></p>
            <section class="rg-sec-g">
                <h3>Boat</h3>
                <div class="rg-fld">
                    <label for="f-name">Name</label>
                    <div class="rg-pfx"><span>M/B</span><input id="f-name" name="name" maxlength="45" autocomplete="off" aria-describedby="e-name" aria-invalid="<?= $inv('name') ?>" value="<?= $val('name') ?>"></div>
                    <p class="rg-err" id="e-name"><?= $err('name') ?></p>
                </div>
                <div class="rg-two">
                    <div class="rg-fld">
                        <label for="f-capacity">Seats</label>
                        <input id="f-capacity" name="capacity" type="number" inputmode="numeric" min="1" max="500" aria-describedby="e-capacity" aria-invalid="<?= $inv('capacity') ?>" value="<?= $val('capacity') ?>">
                        <p class="rg-err" id="e-capacity"><?= $err('capacity') ?></p>
                    </div>
                    <div class="rg-fld">
                        <label for="f-cluster">Cluster</label>
                        <select id="f-cluster" name="cluster" class="rg-sel" aria-describedby="e-cluster" aria-invalid="<?= $inv('cluster') ?>">
                            <option value="">Choose</option>
                            <?php foreach ($clusters as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ($keep['cluster'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                        </select>
                        <p class="rg-err" id="e-cluster"><?= $err('cluster') ?></p>
                    </div>
                </div>
                <p class="rg-hint" id="f-lock" hidden>The cluster cannot be changed while this boat is on the queue</p>
            </section>
            <section class="rg-sec-g">
                <h3>Owner</h3>
                <div class="rg-fld">
                    <label for="f-owner">Name</label>
                    <input id="f-owner" name="owner" maxlength="100" autocomplete="off" aria-describedby="e-owner" aria-invalid="<?= $inv('owner') ?>" value="<?= $val('owner') ?>">
                    <p class="rg-err" id="e-owner"><?= $err('owner') ?></p>
                </div>
                <div class="rg-fld">
                    <label for="f-address">Address</label>
                    <input id="f-address" name="address" maxlength="160" autocomplete="off" aria-describedby="e-address" aria-invalid="<?= $inv('address') ?>" value="<?= $val('address') ?>">
                    <p class="rg-err" id="e-address"><?= $err('address') ?></p>
                </div>
                <div class="rg-fld">
                    <label for="f-contact">Contact number</label>
                    <input id="f-contact" name="contact" type="tel" inputmode="tel" maxlength="25" autocomplete="off" aria-describedby="e-contact" aria-invalid="<?= $inv('contact') ?>" value="<?= $val('contact') ?>">
                    <p class="rg-err" id="e-contact"><?= $err('contact') ?></p>
                </div>
            </section>
            <section class="rg-sec-g">
                <h3>Operator access</h3>
                <p class="rg-note" id="d-new">A username and password are created when you register</p>
                <div class="rg-cred" id="d-cur" hidden>
                    <div class="rg-crow"><span>Username</span><code id="d-user"></code><?= $copyBtn('', 'Copy username') ?></div>
                    <div class="rg-crow"><span>Password</span><code id="d-pass" class="rg-pw">••••••••</code><?= $eyeBtn ?><?= $copyBtn('', 'Copy password') ?></div>
                </div>
            </section>
        </div>
        <footer class="rg-dfoot">
            <button type="button" class="rg-sec rg-close">Cancel</button>
            <button class="rg-pri" id="f-go">Register motorbanca</button>
        </footer>
    </form>
    <div class="rg-okv" id="rg-ok" <?= $created ? '' : 'hidden' ?>>
        <div class="rg-db">
            <h3 class="rg-okt">Motorbanca registered</h3>
            <p class="rg-note"><b id="ok-name"><?= e($created['name'] ?? '') ?></b> is on the list. Share this login with the operator</p>
            <div class="rg-cred">
                <div class="rg-crow"><span>Username</span><code><?= e($created['user'] ?? '') ?></code><?= $copyBtn($created['user'] ?? '', 'Copy username') ?></div>
                <div class="rg-crow"><span>Password</span><code><?= e($created['pass'] ?? '') ?></code><?= $copyBtn($created['pass'] ?? '', 'Copy password') ?></div>
            </div>
        </div>
        <footer class="rg-dfoot">
            <button type="button" class="rg-sec" id="rg-another">Register another</button>
            <button type="button" class="rg-pri rg-close">Done</button>
        </footer>
    </div>
</aside>
<script>
    (function() {
        var $ = function(s, r) {
                return (r || document).querySelector(s)
            },
            $$ = function(s, r) {
                return [].slice.call((r || document).querySelectorAll(s))
            },
            rows = $$('.rg-row'),
            q = $('#rg-q'),
            sel = $('#rg-c'),
            cnt = $('#rg-count'),
            none = $('#rg-none'),
            wrap = $('#rg-wrap'),
            total = rows.length,
            dr = $('#rg-dr'),
            ov = $('#rg-ov'),
            f = $('#rg-f'),
            okv = $('#rg-ok'),
            dt = $('#rg-dt'),
            go = $('#f-go'),
            mid = f.elements.mid,
            mode = 'new',
            opener = null,
            busy = false,
            fields = ['name', 'owner', 'address', 'contact', 'capacity', 'cluster'],
            atop = $('.atop');

        function plural(n) {
            return n + (n === 1 ? ' motorbanca' : ' motorbancas')
        }

        function place() {
            var h = atop && getComputedStyle(atop).position === 'sticky' ? Math.round(atop.getBoundingClientRect().bottom) : 0;
            document.documentElement.style.setProperty('--rg-top', h + 'px')
        }

        function run() {
            var t = q.value.trim().toLowerCase(),
                c = sel.value,
                k = 0;
            rows.forEach(function(r) {
                var ok = (!c || r.dataset.cluster === c) && (!t || r.dataset.q.indexOf(t) > -1);
                r.hidden = !ok;
                if (ok) k++
            });
            sel.classList.toggle('on', !!c);
            cnt.textContent = (t || c) ? k + ' of ' + plural(total) : plural(total);
            if (none) {
                none.hidden = k > 0;
                wrap.hidden = k === 0;
                $('#rg-nonet').textContent = t ? 'No motorbancas match \u201c' + q.value.trim() + '\u201d' : 'No motorbancas in this cluster'
            }
        }

        function setErr(n, m) {
            var p = $('#e-' + n),
                i = f.elements[n];
            if (p) p.textContent = m || '';
            if (i) i.setAttribute('aria-invalid', m ? 'true' : 'false')
        }

        function clearErr() {
            fields.forEach(function(n) {
                setErr(n, '')
            });
            $('#e-form').textContent = ''
        }

        function mask(box) {
            $$('.rg-pw', box).forEach(function(p) {
                p.textContent = '\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022'
            });
            $$('.rg-eye', box).forEach(function(b) {
                b.setAttribute('aria-pressed', 'false');
                b.setAttribute('aria-label', 'Show password')
            })
        }

        function focusables() {
            return $$('button, input, select, textarea, [href]', dr).filter(function(x) {
                return !x.disabled && x.type !== 'hidden' && x.offsetParent !== null
            })
        }

        function show(from) {
            opener = from || document.activeElement;
            ov.hidden = false;
            void ov.offsetWidth;
            ov.classList.add('on');
            dr.classList.add('open');
            dr.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden'
        }

        function openNew(from, keep) {
            mode = 'new';
            okv.hidden = true;
            f.hidden = false;
            dt.textContent = 'Register motorbanca';
            go.textContent = 'Register motorbanca';
            go.disabled = false;
            mid.disabled = true;
            f.elements.cluster.disabled = false;
            $('#f-lock').hidden = true;
            $('#d-new').hidden = false;
            $('#d-cur').hidden = true;
            if (!keep) {
                f.reset();
                fields.forEach(function(n) {
                    f.elements[n].value = ''
                });
                clearErr()
            }
            show(from);
            setTimeout(function() {
                f.elements.name.focus()
            }, 40)
        }

        function openEdit(r, from) {
            var d = r.dataset,
                locked = d.status !== 'Not Queued';
            mode = 'edit';
            okv.hidden = true;
            f.hidden = false;
            dt.textContent = 'Edit motorbanca';
            go.textContent = 'Save changes';
            go.disabled = false;
            busy = false;
            clearErr();
            mid.disabled = false;
            mid.value = d.id;
            f.elements.name.value = d.name;
            f.elements.owner.value = d.owner;
            f.elements.address.value = d.address;
            f.elements.contact.value = d.contact;
            f.elements.capacity.value = d.cap;
            f.elements.cluster.value = d.cluster;
            f.elements.cluster.disabled = locked;
            $('#f-lock').hidden = !locked;
            $('#d-new').hidden = true;
            $('#d-cur').hidden = false;
            $('#d-user').textContent = d.user;
            $('#d-pass').dataset.pw = d.pass;
            $$('.rg-cp', $('#d-cur')).forEach(function(b, i) {
                b.dataset.v = i === 0 ? d.user : d.pass
            });
            mask($('#d-cur'));
            show(from);
            setTimeout(function() {
                f.elements.name.focus()
            }, 40)
        }

        function close() {
            dr.classList.remove('open');
            ov.classList.remove('on');
            dr.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            setTimeout(function() {
                ov.hidden = true
            }, 200);
            if (opener && opener.focus) opener.focus()
        }

        function copy(b) {
            var v = b.dataset.v,
                done = function() {
                    b.classList.add('ok');
                    b.setAttribute('aria-label', 'Copied');
                    setTimeout(function() {
                        b.classList.remove('ok');
                        b.setAttribute('aria-label', b.dataset.label || 'Copy')
                    }, 1400)
                };
            b.dataset.label = b.dataset.label || b.getAttribute('aria-label');
            if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(v).then(done, done);
            else {
                var t = document.createElement('textarea');
                t.value = v;
                document.body.appendChild(t);
                t.select();
                try {
                    document.execCommand('copy')
                } catch (x) {}
                document.body.removeChild(t);
                done()
            }
        }

        document.addEventListener('click', function(e) {
            var t = e.target;
            if (t.closest('.rg-open')) {
                openNew(t.closest('.rg-open'));
                return
            }
            if (t.closest('.rg-close') || t === ov) {
                close();
                return
            }
            var cp = t.closest('.rg-cp');
            if (cp) {
                copy(cp);
                return
            }
            var ey = t.closest('.rg-eye');
            if (ey) {
                var on = ey.getAttribute('aria-pressed') !== 'true',
                    pw = ey.parentNode.querySelector('.rg-pw');
                ey.setAttribute('aria-pressed', on ? 'true' : 'false');
                ey.setAttribute('aria-label', on ? 'Hide password' : 'Show password');
                pw.textContent = on ? pw.dataset.pw : '\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022';
                return
            }
            var ed = t.closest('.rg-ed');
            if (ed) {
                openEdit(ed.closest('.rg-row'), ed);
                return
            }
            var row = t.closest('.rg-row');
            if (row && window.matchMedia('(hover: none)').matches) openEdit(row, row)
        });
        document.addEventListener('dblclick', function(e) {
            var r = e.target.closest('.rg-row');
            if (!r || e.target.closest('button')) return;
            if (window.getSelection) window.getSelection().removeAllRanges();
            openEdit(r, r)
        });
        document.addEventListener('keydown', function(e) {
            var open = dr.classList.contains('open'),
                tag = (document.activeElement && document.activeElement.tagName) || '';
            if (e.key === 'Escape') {
                if (open) close();
                else if (document.activeElement === q) {
                    if (q.value) {
                        q.value = '';
                        run()
                    } else q.blur()
                }
                return
            }
            if (e.key === '/' && !open && !/INPUT|TEXTAREA|SELECT/.test(tag)) {
                e.preventDefault();
                q.focus();
                return
            }
            if (e.key === 'Tab' && open) {
                var el = focusables();
                if (!el.length) return;
                var a = el[0],
                    z = el[el.length - 1];
                if (e.shiftKey && document.activeElement === a) {
                    e.preventDefault();
                    z.focus()
                } else if (!e.shiftKey && document.activeElement === z) {
                    e.preventDefault();
                    a.focus()
                }
            }
        });
        $('#rg-another').addEventListener('click', function() {
            openNew(opener, false)
        });
        f.addEventListener('submit', function(e) {
            if (busy) {
                e.preventDefault();
                return
            }
            go.disabled = true;
            go.textContent = 'Saving';
            if (mode !== 'edit') return;
            e.preventDefault();
            busy = true;
            clearErr();
            var d = new FormData(f);
            if (f.elements.cluster.disabled) d.set('cluster', f.elements.cluster.value);
            fetch(dr.dataset.url, {
                    method: 'POST',
                    body: d,
                    credentials: 'same-origin'
                })
                .then(function(x) {
                    return x.json()
                })
                .then(function(j) {
                    if (j.ok) {
                        location.reload();
                        return
                    }
                    busy = false;
                    go.disabled = false;
                    go.textContent = 'Save changes';
                    if (j.field) setErr(j.field, j.error);
                    else $('#e-form').textContent = j.error || 'Could not save'
                })
                .catch(function() {
                    busy = false;
                    go.disabled = false;
                    go.textContent = 'Save changes';
                    $('#e-form').textContent = 'Could not save. Check your connection'
                })
        });
        if (q) {
            q.addEventListener('input', run);
            sel.addEventListener('change', run);
            $('#rg-clear') && $('#rg-clear').addEventListener('click', function() {
                q.value = '';
                sel.value = '';
                run();
                q.focus()
            })
        }
        place();
        window.addEventListener('resize', place);
        if (dr.dataset.state === 'error') openNew(null, true);
        if (dr.dataset.state === 'ok') {
            dt.textContent = 'Registered';
            show(null)
        }
    })();
</script>
<?php page_foot('admin');