<?php

require_once '../config/layout.php';
$fares = [
    'Cluster 1A' => [57.50, 46, 20],
    'Cluster 1B' => [69, 55.20, 20],
    'Cluster 2A' => [57.50, 46, 30],
    'Cluster 2B' => [57.50, 46, 30],
    'Cluster 3' => [74.75, 59.80, 40],
    'Cluster 4' => [103.50, 82.80, 50],
    'Cluster 5' => [115, 92, 60],
    'Cluster 6' => [115, 92, 70],
    'Cluster 7' => [115, 92, 80],
];
function peso($v)
{
    return floor($v) == $v ? number_format($v, 0) : number_format($v, 2);
}
$bg = [];
try {
    foreach (db()->query("SELECT cluster_id, name FROM barangays ORDER BY id")->fetchAll() as $b) $bg[$b['cluster_id']][] = $b['name'];
} catch (PDOException $x) {
}
$kinds = [
    'reg' => ['Regular', 'All other passengers'],
    'dis' => ['Discounted', 'PWD, Senior Citizen and Student'],
    'kid' => ['Children', '4 to 11 years old'],
];
$plus = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';
$minus = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/></svg>';
$chev = '<svg class="fr-go" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
page_head('Fares', 'public');
?>
<h1>Boat fares</h1>
<div class="fr" id="fr" data-k="reg">
    <div class="fr-bar">
        <div class="fr-seg" role="group" aria-label="Passenger type" style="--i:0">
            <?php foreach ($kinds as $k => [$label, $note]): ?>
                <button type="button" class="<?= $k === 'reg' ? 'on' : '' ?>" data-k="<?= $k ?>" data-note="<?= e($note) ?>" aria-pressed="<?= $k === 'reg' ? 'true' : 'false' ?>"><?= e($label) ?></button>
            <?php endforeach; ?>
        </div>
    </div>
    <p class="fr-note" id="fr-note">All other passengers</p>
    <ul class="fr-list" id="fr-list">
        <?php foreach (db()->query("SELECT * FROM clusters ORDER BY id")->fetchAll() as $c):
            $f = $fares[$c['name']] ?? null;
            if (!$f) continue;
            $names = $bg[$c['id']] ?? [];
        ?>
            <li class="fr-row" data-n="<?= e($c['name']) ?>" data-reg="<?= $f[0] ?>" data-dis="<?= $f[1] ?>" data-kid="<?= $f[2] ?>">
                <button type="button" class="fr-hit" aria-label="Fare calculator for <?= e($c['name']) ?>">
                    <span class="fr-c">
                        <b><?= e($c['name']) ?></b>
                        <?php if ($names): ?><small><?= e(implode(' · ', $names)) ?></small><?php endif; ?>
                    </span>
                    <span class="fr-p">
                        <b class="fp-reg"><i>&#8369;</i><?= peso($f[0]) ?></b>
                        <b class="fp-dis"><i>&#8369;</i><?= peso($f[1]) ?></b>
                        <b class="fp-kid"><i>&#8369;</i><?= peso($f[2]) ?></b>
                    </span>
                    <?= $chev ?>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>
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
            <button type="button" class="fs-x" data-close aria-label="Close"><?= str_replace('d="M5 12h14"', 'd="M6 6l12 12M18 6L6 18"', $minus) ?></button>
        </header>
        <div class="fs-rows">
            <?php foreach ($kinds as $k => [$label, $note]): ?>
                <div class="fs-r" data-k="<?= $k ?>">
                    <div class="fs-l"><b><?= e($label) ?></b><small data-each></small></div>
                    <div class="fs-s">
                        <button type="button" data-d="-1" aria-label="Fewer <?= strtolower($label) ?> passengers"><?= $minus ?></button>
                        <output aria-live="polite">0</output>
                        <button type="button" data-d="1" aria-label="More <?= strtolower($label) ?> passengers"><?= $plus ?></button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <footer class="fs-f">
            <div><span>Total fare</span><b id="fs-tot">&#8369;0</b></div>
            <button type="button" id="fs-reset">Reset</button>
        </footer>
    </section>
</div>
<script>
    (function() {
        var r = document.getElementById('fr');
        if (!r) return;
        var seg = r.querySelector('.fr-seg'),
            tabs = [].slice.call(seg.querySelectorAll('button')),
            note = document.getElementById('fr-note'),
            fs = document.getElementById('fs'),
            box = fs.querySelector('.fs-box'),
            tot = document.getElementById('fs-tot'),
            kinds = ['reg', 'dis', 'kid'],
            counts = {},
            cur = null,
            from = null,
            atop = document.querySelector('.atop'),
            head = document.querySelector('.main>h1');

        function place() {
            var mobile = window.matchMedia('(max-width: 999px)').matches,
                h = atop && /^(sticky|fixed)$/.test(getComputedStyle(atop).position) ? Math.round(atop.getBoundingClientRect().bottom) : 0,
                off = 0;
            if (mobile && head) off = Math.round((head.parentNode.offsetTop || 0) + (parseFloat(getComputedStyle(head.parentNode).paddingTop) || 0));
            document.documentElement.style.setProperty('--fr-stick', (mobile ? off : h) + 'px');
            document.documentElement.style.setProperty('--fr-up', (mobile ? -off : 0) + 'px')
        }

        function scrolled() {
            if (head) head.classList.toggle('stuck', window.scrollY > 6)
        }

        function money(c) {
            return '\u20B1' + (c / 100).toLocaleString('en-US', {
                minimumFractionDigits: c % 100 ? 2 : 0,
                maximumFractionDigits: 2
            })
        }

        function pick(k) {
            var at = -1;
            tabs.forEach(function(b, i) {
                var on = b.getAttribute('data-k') === k;
                if (on) {
                    at = i;
                    note.textContent = b.getAttribute('data-note')
                }
                b.classList.toggle('on', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false')
            });
            if (at < 0) return;
            r.setAttribute('data-k', k);
            seg.style.setProperty('--i', at)
        }

        function paint() {
            var t = 0;
            kinds.forEach(function(k) {
                var c = Math.round(parseFloat(cur.getAttribute('data-' + k)) * 100),
                    row = fs.querySelector('.fs-r[data-k="' + k + '"]');
                t += c * counts[k];
                row.querySelector('output').textContent = counts[k];
                row.querySelector('[data-d="-1"]').disabled = counts[k] < 1;
                row.querySelector('[data-d="1"]').disabled = counts[k] > 98;
                row.classList.toggle('has', counts[k] > 0)
            });
            tot.textContent = money(t);
            tot.classList.remove('pop');
            void tot.offsetWidth;
            tot.classList.add('pop')
        }

        function open(row) {
            cur = row;
            from = row.querySelector('.fr-hit');
            document.getElementById('fs-t').textContent = row.getAttribute('data-n');
            document.getElementById('fs-b').textContent = (row.querySelector('.fr-c small') || {
                textContent: ''
            }).textContent;
            kinds.forEach(function(k) {
                counts[k] = k === r.getAttribute('data-k') ? 1 : 0;
                fs.querySelector('.fs-r[data-k="' + k + '"] [data-each]').textContent = money(Math.round(parseFloat(row.getAttribute('data-' + k)) * 100)) + ' each'
            });
            fs.hidden = false;
            document.body.style.overflow = 'hidden';
            paint();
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
                fs.hidden = true
            }, 260);
            if (from) from.focus()
        }
        tabs.forEach(function(b) {
            b.addEventListener('click', function() {
                var k = b.getAttribute('data-k');
                pick(k);
                try {
                    localStorage.setItem('faresKind', k)
                } catch (e) {}
            })
        });
        document.getElementById('fr-list').addEventListener('click', function(e) {
            var h = e.target.closest ? e.target.closest('.fr-hit') : null;
            if (h) open(h.parentNode)
        });
        fs.addEventListener('click', function(e) {
            if (e.target.closest('[data-close]')) return close();
            var b = e.target.closest('[data-d]');
            if (b && cur) {
                var k = b.parentNode.parentNode.getAttribute('data-k');
                counts[k] = Math.max(0, Math.min(99, counts[k] + parseInt(b.getAttribute('data-d'), 10)));
                paint()
            }
        });
        document.getElementById('fs-reset').addEventListener('click', function() {
            kinds.forEach(function(k) {
                counts[k] = 0
            });
            paint()
        });
        document.addEventListener('keydown', function(e) {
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
        place();
        window.addEventListener('resize', place);
        window.addEventListener('load', place);
        window.addEventListener('scroll', scrolled, {
            passive: true
        });
        scrolled();
        try {
            var s = localStorage.getItem('faresKind');
            if (s) pick(s)
        } catch (e) {}
    })();
</script>
<?php page_foot();
