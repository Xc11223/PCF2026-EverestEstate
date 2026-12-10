import './bootstrap';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';
import { MarkerClusterGroup } from 'leaflet.markercluster';
import 'pannellum/build/pannellum.js';
import 'pannellum/build/pannellum.css';
import { Chart, BarController, BarElement, CategoryScale, LinearScale, Tooltip, Legend } from 'chart.js';
import { gsap } from 'gsap';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip, Legend);

const loader = document.querySelector('.page-loader');
const dismissLoader = () => window.setTimeout(() => loader?.classList.add('is-hidden'), 180);
if (document.readyState === 'complete') dismissLoader();
else window.addEventListener('load', dismissLoader, { once: true });
window.setTimeout(dismissLoader, 1300);

const navToggle = document.querySelector('[data-nav-toggle]');
const navMenu = document.querySelector('[data-nav-menu]');
navToggle?.addEventListener('click', () => {
    const expanded = navToggle.getAttribute('aria-expanded') === 'true';
    navToggle.setAttribute('aria-expanded', String(!expanded));
    navMenu?.classList.toggle('is-open', !expanded);
});
navMenu?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
        navMenu.classList.remove('is-open');
        navToggle?.setAttribute('aria-expanded', 'false');
    });
});

document.querySelectorAll('[data-flash-close]').forEach((button) => {
    button.addEventListener('click', () => button.closest('.flash')?.remove());
});
document.querySelectorAll('[data-auto-submit]').forEach((select) => {
    select.addEventListener('change', () => select.form?.requestSubmit());
});

document.querySelectorAll('.dashboard-nav a[href^="#"]').forEach((link) => {
    link.addEventListener('click', () => {
        const target = document.getElementById(link.hash.slice(1));
        let collapsedSection = target?.closest('details');
        while (collapsedSection instanceof HTMLDetailsElement) {
            collapsedSection.open = true;
            collapsedSection = collapsedSection.parentElement?.closest('details');
        }
    });
});

const compareDialog = document.querySelector('[data-compare-dialog]');
if (compareDialog instanceof HTMLDialogElement) {
    const compareForm = compareDialog.querySelector('[data-compare-confirm-form]');
    const compareMessage = compareDialog.querySelector('[data-compare-confirm-message]');
    const cancelButton = compareDialog.querySelector('[data-compare-cancel]');
    document.querySelectorAll('[data-compare-confirm]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!(compareForm instanceof HTMLFormElement) || !(compareMessage instanceof HTMLElement)) return;
            compareForm.action = button.dataset.compareAction || '';
            compareMessage.textContent = button.dataset.compareMessage || '';
            compareDialog.showModal();
        });
    });
    cancelButton?.addEventListener('click', () => compareDialog.close());
}

const revealElements = document.querySelectorAll('.reveal');
if ('IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -25px 0px' });
    revealElements.forEach((element) => revealObserver.observe(element));
} else {
    revealElements.forEach((element) => element.classList.add('is-visible'));
}

document.querySelectorAll('[data-view]').forEach((button) => {
    button.addEventListener('click', () => {
        const grid = document.querySelector('[data-property-grid]');
        if (!grid) return;
        const listMode = button.dataset.view === 'list';
        const mapMode = button.dataset.view === 'map';
        const mapPanel = document.querySelector('[data-map-panel]');
        grid.classList.toggle('is-list', listMode);
        grid.hidden = mapMode;
        if (mapPanel) mapPanel.hidden = !mapMode;
        document.querySelectorAll('[data-view]').forEach((viewButton) => {
            viewButton.classList.toggle('is-selected', viewButton === button);
        });
        if (mapMode) initializePropertyMap();
    });
});

let propertyMap;
let propertyMapBounds;
let propertyMapResizeObserver;
function initializePropertyMap() {
    const element = document.querySelector('[data-leaflet-map]');
    const listings = window.eliteListings || [];
    if (!element) return;
    if (propertyMap) {
        propertyMap.invalidateSize();
        return;
    }
    if (!listings.length) return;
    const located = listings.filter((listing) => listing.latitude !== null && listing.longitude !== null
        && Number.isFinite(Number(listing.latitude)) && Number.isFinite(Number(listing.longitude))
        && Math.abs(Number(listing.latitude)) <= 90 && Math.abs(Number(listing.longitude)) <= 180);
    const count = document.querySelector('[data-visible-map-count]');
    if (!located.length) {
        if (count) count.textContent = 'No mapped properties';
        element.hidden = true;
        const empty = document.createElement('p');
        empty.className = 'map-caption';
        empty.textContent = 'No mapped locations are available for these results.';
        element.before(empty);
        return;
    }

    propertyMap = L.map(element, { scrollWheelZoom: false });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        subdomains: '',
        maxZoom: 20,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(propertyMap);
    const cluster = new MarkerClusterGroup({ maxClusterRadius: 48, showCoverageOnHover: false });
    const coordinates = [];
    located.forEach((listing) => {
        const latitude = Number(listing.latitude);
        const longitude = Number(listing.longitude);
        const coordinate = [latitude, longitude];
        const markerLabel = document.createElement('span');
        markerLabel.textContent = `${listing.currency} ${new Intl.NumberFormat(undefined, { notation: 'compact', maximumFractionDigits: 1 }).format(Number(listing.price))}`;
        const markerIcon = L.divIcon({
            className: 'elite-price-marker',
            html: markerLabel.outerHTML,
            iconSize: [92, 34],
            iconAnchor: [46, 34],
        });
        const marker = L.marker(coordinate, { icon: markerIcon });
        const popup = document.createElement('article');
        popup.className = 'elite-map-card';
        if (listing.cover_image) {
            const image = document.createElement('img');
            image.src = /^https?:\/\//i.test(listing.cover_image) ? listing.cover_image : `/storage/${listing.cover_image.replace(/^\/+/, '')}`;
            image.alt = listing.title || 'Property preview';
            image.loading = 'lazy';
            popup.append(image);
        }
        const body = document.createElement('div');
        body.className = 'elite-map-card-body';
        const type = document.createElement('span');
        type.className = 'eyebrow';
        type.textContent = listing.type || 'Residence';
        const title = document.createElement('strong');
        title.textContent = listing.title || 'Property';
        const location = document.createElement('span');
        location.textContent = [listing.address, listing.city].filter(Boolean).join(' · ');
        const meta = document.createElement('div');
        meta.className = 'elite-map-card-meta';
        const price = document.createElement('b');
        price.textContent = `${listing.currency} ${new Intl.NumberFormat().format(Number(listing.price))}`;
        const details = document.createElement('span');
        details.textContent = `${listing.bedrooms ?? 0} bed · ${listing.bathrooms ?? 0} bath`;
        meta.append(price, details);
        const link = document.createElement('a');
        link.href = `/properties/${encodeURIComponent(listing.slug)}`;
        link.textContent = 'View residence ↗';
        body.append(type, title, location, meta, link);
        popup.append(body);
        marker.bindPopup(popup, { minWidth: 270, maxWidth: 290, className: 'elite-map-popup' });
        cluster.addLayer(marker);
        coordinates.push(coordinate);
    });
    propertyMap.addLayer(cluster);
    propertyMapBounds = L.latLngBounds(coordinates);
    const focusAllResults = () => {
        const southwest = propertyMapBounds.getSouthWest();
        const northeast = propertyMapBounds.getNorthEast();
        if (southwest.equals(northeast)) {
            propertyMap.setView(propertyMapBounds.getCenter(), 12);
        } else {
            propertyMap.fitBounds(propertyMapBounds, { padding: [32, 32], maxZoom: 12 });
        }
    };
    const updateVisibleCount = () => {
        if (!count) return;
        const visibleCount = coordinates.filter((coordinate) => propertyMap.getBounds().contains(coordinate)).length;
        count.textContent = `${visibleCount} ${visibleCount === 1 ? 'property' : 'properties'} visible`;
    };
    propertyMap.on('moveend', updateVisibleCount);
    focusAllResults();
    updateVisibleCount();
    if ('ResizeObserver' in window) {
        propertyMapResizeObserver = new ResizeObserver(() => propertyMap?.invalidateSize());
        propertyMapResizeObserver.observe(element);
    }
    window.requestAnimationFrame(() => propertyMap.invalidateSize());
}

document.querySelectorAll('[data-gallery-image]').forEach((button, index) => {
    button.addEventListener('click', () => {
        const main = document.querySelector('[data-gallery-main]');
        if (!main) return;
        main.style.opacity = '0.25';
        window.setTimeout(() => {
            main.src = button.dataset.galleryImage;
            main.style.opacity = '1';
        }, 130);
        const count = document.querySelector('.gallery-count');
        if (count) count.innerHTML = `${String(Number(button.dataset.galleryIndex || index + 2)).padStart(2, '0')} <i>/</i> ${count.textContent.split('/').pop().trim()}`;
    });
});

document.querySelectorAll('[data-calc-tab]').forEach((tab) => {
    tab.addEventListener('click', () => {
        const name = tab.dataset.calcTab;
        document.querySelectorAll('[data-calc-tab]').forEach((item) => item.classList.toggle('is-active', item === tab));
        document.querySelectorAll('[data-calc-panel]').forEach((panel) => panel.classList.toggle('is-active', panel.dataset.calcPanel === name));
    });
});

const numberFrom = (selector) => Number(document.querySelector(selector)?.value || 0);
const currency = document.querySelector('[data-mortgage-price]')?.dataset.currency || 'USD';
const formatMoney = (amount) => `${currency} ${new Intl.NumberFormat(undefined, { maximumFractionDigits: 0 }).format(Math.max(0, amount))}`;
const calculateMortgage = () => {
    const price = numberFrom('[data-mortgage-price]');
    const downPercent = numberFrom('[data-down-percent]');
    const annualRate = numberFrom('[data-interest]') / 100;
    const years = numberFrom('[data-loan-term]');
    const loan = price * (1 - downPercent / 100);
    const months = years * 12;
    const monthlyRate = annualRate / 12;
    const payment = monthlyRate === 0
        ? loan / Math.max(1, months)
        : loan * monthlyRate / (1 - Math.pow(1 + monthlyRate, -months));
    const output = document.querySelector('[data-monthly-payment]');
    if (output) output.textContent = formatMoney(payment);
    const label = document.querySelector('[data-down-percent-label]');
    if (label) label.textContent = `${downPercent}%`;
};
const calculateYield = () => {
    const price = numberFrom('[data-roi-price]');
    const rent = numberFrom('[data-roi-rent]');
    const expenses = numberFrom('[data-roi-expenses]');
    const additionalCosts = numberFrom('[data-roi-costs]');
    const annualProfit = rent * 12 - expenses;
    const netYield = price > 0 ? annualProfit / price * 100 : 0;
    const roi = price + additionalCosts > 0 ? annualProfit / (price + additionalCosts) * 100 : 0;
    const output = document.querySelector('[data-net-yield]');
    if (output) output.textContent = `${netYield.toFixed(2)}% net · ${roi.toFixed(2)}% ROI`;
};
document.querySelectorAll('[data-mortgage-price], [data-down-percent], [data-interest], [data-loan-term]').forEach((input) => {
    input.addEventListener('input', calculateMortgage);
});
document.querySelectorAll('[data-roi-price], [data-roi-rent], [data-roi-expenses], [data-roi-costs]').forEach((input) => {
    input.addEventListener('input', calculateYield);
});
if (document.querySelector('[data-mortgage-price]')) calculateMortgage();
if (document.querySelector('[data-roi-price]')) calculateYield();

const displayCurrency = document.body.dataset.displayCurrency || 'USD';
const displayLocale = document.body.dataset.locale || undefined;
const formatDisplayMoney = (amount) => `${displayCurrency} ${new Intl.NumberFormat(displayLocale, { maximumFractionDigits: 0 }).format(Math.max(0, amount))}`;
const calculateInvestmentSummary = () => {
    const purchasePrice = numberFrom('[data-investment-price]');
    const initialInvestment = numberFrom('[data-investment-capital]');
    const monthlyRent = numberFrom('[data-investment-rent]');
    const annualExpenses = numberFrom('[data-investment-expenses]');
    const additionalCosts = numberFrom('[data-investment-costs]');
    const annualGross = monthlyRent * 12;
    const annualProfit = annualGross - annualExpenses;
    const grossYield = purchasePrice > 0 ? annualGross / purchasePrice * 100 : 0;
    const netYield = purchasePrice > 0 ? annualProfit / purchasePrice * 100 : 0;
    const roiBase = initialInvestment + additionalCosts;
    const roi = roiBase > 0 ? annualProfit / roiBase * 100 : 0;
    const values = {
        '[data-roi-gross]': formatDisplayMoney(annualGross),
        '[data-roi-cost-total]': formatDisplayMoney(annualExpenses),
        '[data-roi-profit]': `${annualProfit < 0 ? '−' : ''}${formatDisplayMoney(Math.abs(annualProfit))}`,
        '[data-roi-gross-yield]': `${grossYield.toFixed(2)}%`,
        '[data-roi-net-yield]': `${netYield.toFixed(2)}%`,
        '[data-roi-return]': `${roi.toFixed(2)}%`,
    };
    Object.entries(values).forEach(([selector, value]) => {
        const output = document.querySelector(selector);
        if (output) output.textContent = value;
    });
};
document.querySelectorAll('[data-investment-price], [data-investment-capital], [data-investment-rent], [data-investment-expenses], [data-investment-costs]').forEach((input) => {
    input.addEventListener('input', calculateInvestmentSummary);
});
if (document.querySelector('[data-investment-price]')) calculateInvestmentSummary();

const calculateMortgageSummary = () => {
    const price = numberFrom('[data-mortgage-hub-price]');
    const down = Math.min(price, numberFrom('[data-mortgage-down]'));
    const annualRate = numberFrom('[data-mortgage-hub-rate]') / 100;
    const months = numberFrom('[data-mortgage-hub-years]') * 12;
    const principal = Math.max(0, price - down);
    const rate = annualRate / 12;
    const payment = rate === 0 ? principal / Math.max(1, months) : principal * rate / (1 - Math.pow(1 + rate, -months));
    const total = payment * months;
    const values = {
        '[data-mortgage-hub-payment]': formatDisplayMoney(payment),
        '[data-mortgage-loan]': formatDisplayMoney(principal),
        '[data-mortgage-interest]': formatDisplayMoney(Math.max(0, total - principal)),
        '[data-mortgage-total]': formatDisplayMoney(total),
    };
    Object.entries(values).forEach(([selector, value]) => {
        const output = document.querySelector(selector);
        if (output) output.textContent = value;
    });
};
document.querySelectorAll('[data-mortgage-hub-price], [data-mortgage-down], [data-mortgage-hub-rate], [data-mortgage-hub-years]').forEach((input) => {
    input.addEventListener('input', calculateMortgageSummary);
});
if (document.querySelector('[data-mortgage-hub-price]')) calculateMortgageSummary();

const chartOptions = (formatValue) => ({
    responsive: true,
    maintainAspectRatio: false,
    animation: { duration: 900, easing: 'easeOutQuart' },
    plugins: {
        legend: { labels: { color: '#b8b6ae', boxWidth: 9, boxHeight: 9, font: { family: 'DM Sans', size: 9 } } },
        tooltip: { callbacks: { label: (context) => `${context.dataset.label}: ${formatValue(context.parsed.y)}` } },
    },
    scales: {
        x: { grid: { display: false }, ticks: { color: '#a5a39b', font: { family: 'DM Sans', size: 9 }, maxRotation: 25 } },
        y: { beginAtZero: true, grid: { color: 'rgba(245,242,236,.08)' }, ticks: { color: '#96958e', font: { family: 'DM Sans', size: 8 }, callback: formatValue } },
    },
});
const compactNumber = (value) => new Intl.NumberFormat(undefined, { notation: 'compact', maximumFractionDigits: 1 }).format(value);
document.querySelectorAll('[data-portfolio-chart], [data-market-count-chart], [data-admin-market-chart]').forEach((canvas) => {
    let data;
    try {
        data = JSON.parse(canvas.dataset.chart || '{}');
    } catch (error) {
        console.error('Unable to read chart data.', error);
        return;
    }

    const format = canvas.hasAttribute('data-portfolio-chart')
        ? (value) => compactNumber(value)
        : (value) => compactNumber(value);
    const datasets = canvas.hasAttribute('data-portfolio-chart')
        ? [
            { label: 'Purchase price', data: data.purchase, backgroundColor: '#77766f', borderWidth: 0 },
            { label: 'Current estimate', data: data.current, backgroundColor: '#c5a46d', borderWidth: 0 },
        ]
        : [{ label: 'Available residences', data: data.values, backgroundColor: '#c5a46d', borderWidth: 0 }];

    new Chart(canvas, {
        type: 'bar',
        data: { labels: data.labels, datasets },
        options: chartOptions(format),
    });
});

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const hero = document.querySelector('.hero');
    if (hero) {
        gsap.fromTo(hero.querySelectorAll('.hero-eyebrow, .hero h1, .hero-content > p, .hero-content > .button'),
            { opacity: 0, y: 22 },
            { opacity: 1, y: 0, duration: 0.9, stagger: 0.12, delay: 0.18, ease: 'power3.out' });
    }
}

const parallaxImage = document.querySelector('[data-parallax]');
if (parallaxImage && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    let ticking = false;
    window.addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(() => {
            const offset = Math.min(window.scrollY, window.innerHeight) * 0.12;
            parallaxImage.style.backgroundPosition = `center calc(53% + ${offset}px)`;
            ticking = false;
        });
    }, { passive: true });
}

document.querySelector('[data-map-locate]')?.addEventListener('click', () => {
    if (!propertyMap || !propertyMapBounds) return;
    const southwest = propertyMapBounds.getSouthWest();
    const northeast = propertyMapBounds.getNorthEast();
    if (southwest.equals(northeast)) {
        propertyMap.setView(propertyMapBounds.getCenter(), 12);
    } else {
        propertyMap.fitBounds(propertyMapBounds, { padding: [32, 32], maxZoom: 12 });
    }
});
document.querySelector('[data-map-fullscreen]')?.addEventListener('click', () => {
    const panel = document.querySelector('[data-map-panel]');
    if (!panel?.requestFullscreen) return;
    if (document.fullscreenElement === panel) document.exitFullscreen();
    else panel.requestFullscreen();
});
document.addEventListener('fullscreenchange', () => {
    const panel = document.querySelector('[data-map-panel]');
    const button = document.querySelector('[data-map-fullscreen]');
    if (button) button.textContent = document.fullscreenElement === panel ? 'Exit fullscreen' : 'Fullscreen';
    if (propertyMap) window.requestAnimationFrame(() => propertyMap.invalidateSize());
});

const tourModal = document.querySelector('[data-tour-modal]');
document.querySelectorAll('[data-open-tour]').forEach((button) => {
    button.addEventListener('click', () => {
        if (!tourModal) return;
        tourModal.hidden = false;
        document.body.classList.add('tour-is-open');
        const scenes = window.eliteTourScenes;
        const viewerElement = document.querySelector('[data-pannellum-viewer]');
        if (viewerElement && scenes) {
            const firstId = window.eliteTourInitial || Object.keys(scenes)[0];
            const ids = Object.keys(scenes);
            const config = {
                default: { firstScene: firstId, sceneFadeDuration: 700, autoLoad: true },
                scenes: {},
            };
            ids.forEach((id) => {
                const scene = scenes[id];
                config.scenes[id] = {
                    title: scene.title,
                    panorama: scene.panorama,
                    yaw: scene.yaw,
                    pitch: scene.pitch,
                    hfov: scene.hfov,
                    autoRotate: 0,
                };
            });
            window.pannellum?.viewer(viewerElement, config);
        }
    });
});
const closeTour = () => {
    if (!tourModal) return;
    tourModal.hidden = true;
    document.body.classList.remove('tour-is-open');
};
document.querySelector('[data-close-tour]')?.addEventListener('click', closeTour);
tourModal?.addEventListener('click', (event) => {
    if (event.target === tourModal) closeTour();
});

const chatbotPanel = document.querySelector('[data-chatbot-panel]');
const chatbotToggle = document.querySelector('[data-chatbot-toggle]');
const chatbotMessages = document.querySelector('[data-chatbot-messages]');
const chatbotForm = document.querySelector('[data-chatbot-form]');
const chatbotInput = chatbotForm?.querySelector('input[name="message"]');
const chatbotSend = chatbotForm?.querySelector('button[type="submit"]');
let chatbotConversationId = null;
const appendChatMessage = (role, text) => {
    if (!chatbotMessages) return;
    const message = document.createElement('div');
    message.className = `chat-message chat-message-${role}`;
    if (role !== 'assistant') {
        message.textContent = text;
    } else {
        const urls = /https?:\/\/[^\s<>"']+/g;
        let lastIndex = 0;
        for (const match of text.matchAll(urls)) {
            const rawUrl = match[0];
            const cleanUrl = rawUrl.replace(/[),.!?]+$/, '');
            let parsedUrl;
            try {
                parsedUrl = new URL(cleanUrl);
            } catch {
                continue;
            }
            if (parsedUrl.origin !== window.location.origin || !/^\/properties\/[a-z0-9-]+\/?$/i.test(parsedUrl.pathname)) continue;
            message.append(document.createTextNode(text.slice(lastIndex, match.index)));
            const link = document.createElement('a');
            link.href = parsedUrl.href;
            link.textContent = cleanUrl;
            message.append(link, document.createTextNode(rawUrl.slice(cleanUrl.length)));
            lastIndex = match.index + rawUrl.length;
        }
        message.append(document.createTextNode(text.slice(lastIndex)));
    }
    chatbotMessages.append(message);
    chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
};
const appendChatTyping = () => {
    if (!chatbotMessages) return null;
    const message = document.createElement('div');
    message.className = 'chat-message chat-message-assistant';
    message.setAttribute('role', 'status');
    message.setAttribute('aria-label', 'Élite Assistant is responding');
    const dots = document.createElement('span');
    dots.className = 'chat-typing';
    dots.setAttribute('aria-hidden', 'true');
    for (let index = 0; index < 3; index += 1) dots.append(document.createElement('i'));
    message.append(dots);
    chatbotMessages.append(message);
    chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
    return message;
};
chatbotToggle?.addEventListener('click', () => {
    if (!chatbotPanel) return;
    const open = chatbotPanel.hidden;
    chatbotPanel.hidden = !open;
    chatbotToggle.setAttribute('aria-expanded', String(open));
    if (open) chatbotInput?.focus();
});
document.querySelector('[data-chatbot-close]')?.addEventListener('click', () => {
    if (!chatbotPanel || !chatbotToggle) return;
    chatbotPanel.hidden = true;
    chatbotToggle.setAttribute('aria-expanded', 'false');
    chatbotToggle.focus();
});
document.querySelectorAll('[data-chat-suggestion]').forEach((button) => {
    button.addEventListener('click', () => {
        if (chatbotInput) {
            chatbotInput.value = button.dataset.chatSuggestion || '';
            chatbotForm?.requestSubmit();
        }
    });
});
chatbotForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const message = chatbotInput?.value.trim();
    if (!message) return;
    appendChatMessage('user', message);
    if (chatbotInput) chatbotInput.value = '';
    document.querySelector('[data-chatbot-suggestions]')?.setAttribute('hidden', '');
    if (chatbotSend) chatbotSend.disabled = true;
    chatbotMessages?.setAttribute('aria-busy', 'true');
    const typing = appendChatTyping();
    try {
        const response = await fetch('/chatbot/message', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify({
                message,
                conversation_id: chatbotConversationId,
            }),
        });
        let payload;
        try {
            payload = await response.json();
        } catch {
            throw new Error('The assistant returned an unreadable response. Please try again.');
        }
        if (!response.ok) throw new Error(payload.error || 'The assistant is temporarily unavailable.');
        if (typeof payload.message !== 'string' || !payload.message.trim()) {
            throw new Error('The assistant could not create a response. Please try again.');
        }
        chatbotConversationId = payload.conversation_id;
        typing?.remove();
        appendChatMessage('assistant', payload.message);
    } catch (error) {
        typing?.remove();
        appendChatMessage('assistant', error.message || 'The assistant is temporarily unavailable.');
    } finally {
        if (chatbotSend) chatbotSend.disabled = false;
        chatbotMessages?.setAttribute('aria-busy', 'false');
    }
});
