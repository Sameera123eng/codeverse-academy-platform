(function () {
    const themeToggle = document.getElementById('themeToggle');
    const htmlEl = document.documentElement;

    function applyTheme(theme) {
        htmlEl.setAttribute('data-theme', theme);
        try { localStorage.setItem('cv_theme', theme); } catch (_) {}
    }

    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            const current = htmlEl.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            applyTheme(current);
        });
    }

    const burgerBtn = document.getElementById('burgerBtn');
    const navMenu = document.getElementById('navMenu');
    if (burgerBtn && navMenu) {
        burgerBtn.addEventListener('click', function () {
            navMenu.classList.toggle('open');
        });
    }

    // Subtle Starfield Canvas
    const canvas = document.getElementById('starfieldCanvas');
    if (canvas && canvas.getContext) {
        const ctx = canvas.getContext('2d');
        let stars = [];
        const STAR_COUNT = 85;

        function resize() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
            stars = Array.from({ length: STAR_COUNT }, () => ({
                x: Math.random() * canvas.width,
                y: Math.random() * canvas.height,
                r: Math.random() * 1.5 + 0.4,
                alpha: Math.random() * 0.7 + 0.2,
                speed: Math.random() * 0.25 + 0.05
            }));
        }

        function draw() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            for (const s of stars) {
                s.y -= s.speed;
                if (s.y < 0) { s.y = canvas.height; s.x = Math.random() * canvas.width; }
                ctx.beginPath();
                ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(186, 230, 253, ${s.alpha})`;
                ctx.fill();
            }
            requestAnimationFrame(draw);
        }

        resize();
        draw();
        window.addEventListener('resize', resize, { passive: true });
    }

    // Live Search Dropdown
    const searchInput = document.getElementById('globalSearchInput');
    const searchResults = document.getElementById('globalSearchResults');
    const baseMeta = document.querySelector('meta[name="base-url"]');
    if (searchInput && searchResults) {
        let timer = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(timer);
            const q = searchInput.value.trim();
            if (q.length < 2) {
                searchResults.hidden = true;
                searchResults.innerHTML = '';
                return;
            }
            timer = setTimeout(async () => {
                try {
                    const base = baseMeta ? baseMeta.content : '/codeverse_academy_platform/public';
                    const resp = await fetch(`${base}/index.php/api/search?q=${encodeURIComponent(q)}`);
                    if (!resp.ok) return;
                    const data = await resp.json();
                    const items = Array.isArray(data.results) ? data.results : [];
                    if (!items.length) {
                        searchResults.innerHTML = '<div class="search-empty">No matches found</div>';
                        searchResults.hidden = false;
                        return;
                    }
                    // item.url is already a full app URL (View::url() on the
                    // server, including index.php) — use it as-is. Build DOM
                    // nodes with textContent so title/type can never inject HTML.
                    searchResults.replaceChildren(...items.slice(0, 6).map(item => {
                        const a = document.createElement('a');
                        a.href = item.url || '#';
                        a.className = 'search-item';
                        a.append(document.createTextNode((item.title || '') + ' '));
                        const small = document.createElement('small');
                        small.textContent = item.type || '';
                        a.append(small);
                        return a;
                    }));
                    searchResults.hidden = false;
                } catch (_) {}
            }, 180);
        });
        document.addEventListener('click', function (e) {
            if (!searchResults.contains(e.target) && e.target !== searchInput) {
                searchResults.hidden = true;
            }
        });
    }


    // Scroll Progress & Cinema Stage Zoom/Tilt Effect
    const stageEl = document.getElementById('cinemaStage');
    const progressEl = document.getElementById('scrollProgressBar');
    function updateScrollEffects() {
        const doc = document.documentElement;
        const maxScroll = Math.max(1, doc.scrollHeight - window.innerHeight);
        const p = Math.min(1, Math.max(0, window.scrollY / maxScroll));
        doc.style.setProperty('--scroll-p', p.toFixed(4));
        if (progressEl) {
            progressEl.style.width = (p * 100).toFixed(2) + '%';
        }
        if (stageEl) {
            stageEl.style.transform = 'none';
            stageEl.style.borderRadius = '0px';
        }
    }
    window.addEventListener('scroll', updateScrollEffects, { passive: true });
    updateScrollEffects();

    // Interactive 3D Tilt & Cursor Spotlight on Cards
    const interactiveCards = document.querySelectorAll('.course-card, .path-card, .code-preview-card');
    interactiveCards.forEach((card) => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const px = (x / rect.width) - 0.5;
            const py = (y / rect.height) - 0.5;
            card.style.setProperty('--mx', `${x}px`);
            card.style.setProperty('--my', `${y}px`);
            const rotY = (px * 9).toFixed(2);
            const rotX = (-py * 9).toFixed(2);
            card.style.transform = `translateY(-7px) perspective(900px) rotateX(${rotX}deg) rotateY(${rotY}deg)`;
        });
        card.addEventListener('mouseleave', () => {
            card.style.transform = '';
        });
    });

    // Intersection Observer Reveal on Scroll
    const revealTargets = document.querySelectorAll('.course-card, .path-card, .lesson-row, .section-head');
    revealTargets.forEach((el) => el.setAttribute('data-reveal', ''));
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        revealTargets.forEach((el) => io.observe(el));
    } else {
        revealTargets.forEach((el) => el.classList.add('is-visible'));
    }


    // Skyline Parallax Motion on Scroll
    const skylineBack = document.getElementById('skylineBack');
    const skylineFront = document.getElementById('skylineFront');
    window.addEventListener('scroll', function () {
        const y = window.scrollY || 0;
        if (skylineBack) {
            skylineBack.style.transform = `translate3d(${Math.sin(y * 0.002) * 14}px, ${Math.min(45, y * 0.04)}px, 0)`;
        }
        if (skylineFront) {
            skylineFront.style.transform = `translate3d(${Math.cos(y * 0.0025) * -22}px, ${Math.min(30, y * 0.025)}px, 0)`;
        }
    }, { passive: true });

})();
