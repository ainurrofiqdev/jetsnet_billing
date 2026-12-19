import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';

import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';

window.Alpine = Alpine;
window.ApexCharts = ApexCharts;

window.notify = (type, title, message = '') => {
    window.dispatchEvent(
        new CustomEvent('toast', {
            detail: { type, title, message },
        })
    );
};

window.formatRupiah = (amount) => {
    const num = Number(amount) || 0;
    return 'Rp ' + num.toLocaleString('id-ID');
};

window.formatNumber = (amount) => {
    const num = Number(amount) || 0;
    return num.toLocaleString('id-ID');
};

window.apiRequest = async (url, method = 'POST', body = null) => {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const options = {
        method: method.toUpperCase(),
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': token,
        },
    };

    if (body !== null && method.toUpperCase() !== 'GET') {
        if (body instanceof FormData) {
            options.body = body;
        } else {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }
    }

    const response = await fetch(url, options);
    let data = {};
    try {
        data = await response.json();
    } catch {
        data = {};
    }

    if (!response.ok) {
        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
        const msg = firstErr || data.message || `Permintaan gagal (${response.status}).`;
        throw new Error(msg);
    }

    return data;
};

Alpine.start();

// Smooth SPA / Slide Navigation antar halaman tanpa full reload berat
(function () {
    let navController = null;

    function setProgress(percent, visible = true) {
        const bar = document.getElementById('jetsnet-nav-progress');
        if (!bar) return;
        bar.style.opacity = visible ? '1' : '0';
        bar.style.width = `${percent}%`;
    }

    function updateSidebarActive(targetUrl) {
        const targetPath = new URL(targetUrl, window.location.origin).pathname;
        document.querySelectorAll('aside a[href]').forEach((link) => {
            try {
                const linkPath = new URL(link.href, window.location.origin).pathname;
                const isMatch = linkPath === targetPath || (linkPath !== '/' && targetPath.startsWith(linkPath + '/'));
                link.classList.toggle('is-active', isMatch);
            } catch {
                // ignore invalid href
            }
        });
    }

    async function navigateTo(url, pushState = true) {
        if (navController) navController.abort();
        navController = new AbortController();

        setProgress(30, true);

        try {
            const response = await fetch(url, {
                signal: navController.signal,
                credentials: 'same-origin',
                headers: { 'X-JetsNet-Nav': '1' },
            });

            if (!response.ok || (response.redirected && new URL(response.url).pathname === '/login')) {
                window.location.href = response.url || url;
                return;
            }

            setProgress(75, true);
            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextContent = doc.getElementById('jetsnet-page-content');
            const currentContent = document.getElementById('jetsnet-page-content');

            if (!nextContent || !currentContent) {
                window.location.href = url;
                return;
            }

            document.title = doc.title || document.title;
            currentContent.classList.remove('page-slide-enter');
            currentContent.innerHTML = nextContent.innerHTML;
            void currentContent.offsetWidth;
            currentContent.classList.add('page-slide-enter');

            const nextScripts = doc.getElementById('jetsnet-page-scripts');
            const currentScripts = document.getElementById('jetsnet-page-scripts');
            if (nextScripts && currentScripts) {
                currentScripts.innerHTML = '';
                nextScripts.querySelectorAll('script').forEach((oldScript) => {
                    const s = document.createElement('script');
                    if (oldScript.src) {
                        s.src = oldScript.src;
                    } else {
                        s.textContent = oldScript.textContent;
                    }
                    currentScripts.appendChild(s);
                });
            }

            if (pushState) {
                window.history.pushState({ jetsnetUrl: url }, '', url);
            }

            updateSidebarActive(url);

            if (window.Alpine) {
                document.dispatchEvent(new Event('alpine:init'));
                window.Alpine.initTree(currentContent);
            }

            window.scrollTo({ top: 0, behavior: 'instant' });
            setProgress(100, true);
            setTimeout(() => setProgress(0, false), 180);
        } catch (err) {
            if (err.name === 'AbortError') return;
            window.location.href = url;
        }
    }

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        const link = e.target.closest('a[href]');
        if (!link) return;
        if (link.hasAttribute('download') || link.hasAttribute('data-no-spa')) return;
        if (link.target && link.target !== '_self') return;

        const href = link.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;

        const targetUrl = new URL(link.href, window.location.origin);
        if (targetUrl.origin !== window.location.origin) return;
        if (targetUrl.pathname === '/logout') return;
        if (targetUrl.href === window.location.href) return;

        e.preventDefault();
        navigateTo(targetUrl.href, true);
    });

    window.addEventListener('popstate', () => {
        navigateTo(window.location.href, false);
    });
})();
