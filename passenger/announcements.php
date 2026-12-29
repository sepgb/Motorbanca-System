<?php
require_once '../config/layout.php';
require_once '../config/announcements.php';
ann_seen_mark();
$rows = ann_all();
$all = isset($_GET['all']);
$more = count($rows) > 10;
$shown = ($more && !$all) ? array_slice($rows, 0, 10) : $rows;
try {
    $today = (string)db()->query('SELECT CURDATE()')->fetchColumn();
} catch (PDOException $x) {
    $today = date('Y-m-d');
}
$yest = date('Y-m-d', strtotime($today . ' -1 day'));
$now = time();
function nf_ago($s)
{
    $m = intdiv(max(0, $s), 60);
    if ($m < 60) return max(1, $m) . ' mins ago';
    $h = intdiv($m, 60);
    if ($h < 24) return $h . 'h ago';
    $d = intdiv($h, 24);
    return $d < 7 ? $d . 'd ago' : intdiv($d, 7) . 'w ago';
}
$grp = ['Today' => [], 'Yesterday' => [], 'Earlier' => []];
foreach ($shown as $a) {
    $d = substr($a['created_at'], 0, 10);
    $grp[$d === $today ? 'Today' : ($d === $yest ? 'Yesterday' : 'Earlier')][] = $a;
}
$close = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
page_head('Notifications', 'public');
?>
<h1>Notifications</h1>
<?php if (!$rows): ?>
    <p class="nf-empty">No notifications yet</p>
<?php else: ?>
    <div class="fr nf" id="nf" data-now="<?= $now ?>">
            <button type="button" class="nf-dots" id="nf-dots" aria-label="Filter notifications" aria-haspopup="menu" aria-expanded="false"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.9"/><circle cx="12" cy="12" r="1.9"/><circle cx="19" cy="12" r="1.9"/></svg></button>
            <div class="nf-menu" id="nf-menu" role="menu" hidden>
                <button type="button" class="nf-opt on" role="menuitemradio" aria-checked="true" data-m="all"><span>All</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></button>
                <button type="button" class="nf-opt" role="menuitemradio" aria-checked="false" data-m="unread"><span>Unread<span id="nf-cnt"></span></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></button>
            </div>
        <?php foreach ($grp as $label => $list): if (!$list) continue; ?>
            <section class="nf-g">
                <h2 class="nf-sec"><?= $label ?></h2>
                <ul class="nf-list">
                    <?php foreach ($list as $a):
                        $k = isset(ANN_KINDS[$a['kind']]) ? $a['kind'] : 'info';
                        $ts = strtotime($a['created_at']);
                    ?>
                        <li class="nf-i unread" data-id="<?= (int)$a['id'] ?>" data-k="<?= e(ANN_KINDS[$k]) ?>" data-ts="<?= $ts ?>" data-t="<?= e($a['title']) ?>">
                            <button type="button" class="nf-hit">
                                <span class="nf-tl"><b class="nf-t"><?= e($a['title']) ?></b><time class="nf-ago"><?= nf_ago($now - $ts) ?></time><em class="nf-new">New</em></span>
                                <span class="nf-x"><?= e($a['body']) ?></span>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>
        <p class="nf-empty" id="nf-none" hidden>You are all caught up</p>
        <?php if ($more): ?>
            <p class="nf-more"><?= $all ? '<a href="announcements.php">Show latest 10 only</a>' : '<a href="announcements.php?all=1">See all previous notifications</a>' ?></p>
        <?php endif; ?>
    </div>
    <div class="fs" id="fs" hidden>
        <div class="fs-bd" data-close></div>
        <section class="fs-box" role="dialog" aria-modal="true" aria-labelledby="fs-t">
            <span class="fs-grab" aria-hidden="true"></span>
            <header class="fs-h">
                <div>
                    <h2 id="fs-t"></h2>
                    <p id="fs-b"></p>
                </div>
                <button type="button" class="fs-x" data-close aria-label="Close"><?= $close ?></button>
            </header>
            <div class="nf-body" id="nf-body"></div>
        </section>
    </div>
    <script>
        (function() {
            var r = document.getElementById('nf');
            if (!r) return;
            var K = 'ann_read_v1',
                R = [],
                dots = document.getElementById('nf-dots'),
                menu = document.getElementById('nf-menu'),
                opts = [].slice.call(menu.querySelectorAll('.nf-opt')),
                items = [].slice.call(r.querySelectorAll('.nf-i')),
                groups = [].slice.call(r.querySelectorAll('.nf-g')),
                none = document.getElementById('nf-none'),
                cnt = document.getElementById('nf-cnt'),
                fs = document.getElementById('fs'),
                box = fs.querySelector('.fs-box'),
                mode = 'all',
                skew = parseInt(r.getAttribute('data-now'), 10) * 1000 - Date.now(),
                from = null;
            try {
                R = JSON.parse(localStorage.getItem(K)) || []
            } catch (e) {}
            if (!Array.isArray(R)) R = [];

            function sync() {
                var n = 0,
                    seen = 0;
                items.forEach(function(it) {
                    var un = R.indexOf(it.getAttribute('data-id')) < 0;
                    it.classList.toggle('unread', un);
                    if (un) n++;
                    it.hidden = mode === 'unread' && !un;
                    if (!it.hidden) seen++
                });
                groups.forEach(function(g) {
                    g.hidden = !g.querySelector('.nf-i:not([hidden])')
                });
                cnt.textContent = n ? ' (' + n + ')' : '';
                none.hidden = seen > 0
            }

            function ago(s) {
                var m = Math.floor(Math.max(0, s) / 60);
                if (m < 60) return Math.max(1, m) + ' mins ago';
                var h = Math.floor(m / 60);
                if (h < 24) return h + 'h ago';
                var d = Math.floor(h / 24);
                return d < 7 ? d + 'd ago' : Math.floor(d / 7) + 'w ago'
            }

            function tick() {
                var now = (Date.now() + skew) / 1000;
                items.forEach(function(it) {
                    it.querySelector('.nf-ago').textContent = ago(now - parseInt(it.getAttribute('data-ts'), 10))
                })
            }

            function shut() {
                menu.hidden = true;
                dots.setAttribute('aria-expanded', 'false')
            }

            function pick(m) {
                opts.forEach(function(b) {
                    var on = b.getAttribute('data-m') === m;
                    b.classList.toggle('on', on);
                    b.setAttribute('aria-checked', on ? 'true' : 'false')
                });
                mode = m;
                sync();
                shut()
            }

            function open(it) {
                var id = it.getAttribute('data-id');
                from = it.querySelector('.nf-hit');
                document.getElementById('fs-t').textContent = it.getAttribute('data-t');
                document.getElementById('fs-b').textContent = it.getAttribute('data-k') + ' \u00B7 ' + it.querySelector('.nf-ago').textContent;
                document.getElementById('nf-body').textContent = it.querySelector('.nf-x').textContent;
                if (R.indexOf(id) < 0) {
                    R.push(id);
                    if (R.length > 300) R = R.slice(-300);
                    try {
                        localStorage.setItem(K, JSON.stringify(R))
                    } catch (e) {}
                }
                it.classList.remove('unread');
                fs.hidden = false;
                document.body.style.overflow = 'hidden';
                requestAnimationFrame(function() {
                    fs.classList.add('on');
                    fs.querySelector('.fs-x').focus()
                })
            }

            function close() {
                if (fs.hidden) return;
                fs.classList.remove('on');
                document.body.style.overflow = '';
                setTimeout(function() {
                    fs.hidden = true;
                    sync()
                }, 260);
                if (from) from.focus()
            }
            dots.addEventListener('click', function(e) {
                e.stopPropagation();
                var show = menu.hidden;
                menu.hidden = !show;
                dots.setAttribute('aria-expanded', show ? 'true' : 'false')
            });
            opts.forEach(function(b) {
                b.addEventListener('click', function() {
                    pick(b.getAttribute('data-m'))
                })
            });
            document.addEventListener('click', function(e) {
                if (!menu.hidden && !e.target.closest('#nf-menu')) shut()
            });
            r.addEventListener('click', function(e) {
                var h = e.target.closest ? e.target.closest('.nf-hit') : null;
                if (h) open(h.parentNode)
            });
            fs.addEventListener('click', function(e) {
                if (e.target.closest('[data-close]')) close()
            });
            document.addEventListener('keydown', function(e) {
                if (!menu.hidden && e.key === 'Escape') {
                    shut();
                    dots.focus();
                    return
                }
                if (fs.hidden) return;
                if (e.key === 'Escape') return close();
                if (e.key !== 'Tab') return;
                var f = [].slice.call(box.querySelectorAll('button:not([disabled])'));
                if (!f.length) return;
                var a = f[0],
                    z = f[f.length - 1];
                if (e.shiftKey && document.activeElement === a) {
                    e.preventDefault();
                    z.focus()
                } else if (!e.shiftKey && document.activeElement === z) {
                    e.preventDefault();
                    a.focus()
                }
            });
            sync();
            tick();
            setInterval(tick, 30000)
        })();
    </script>
<?php endif; ?>
<?php page_foot('public'); ?>