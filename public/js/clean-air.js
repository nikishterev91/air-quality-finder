'use strict';

(() => {
    const app = document.querySelector('.air-app');
    if (!app) return;

    const $ = id => document.getElementById(id);
    const form = $('search-form');
    const from = $('from-date');
    const to = $('to-date');
    const button = $('find-button');
    const error = $('form-error');
    const empty = $('empty-state');
    const result = $('result');
    const panel = $('results-panel');
    const categories = new Map([
        ['good', 'Good'], ['fair', 'Fair'], ['moderate', 'Moderate'],
        ['poor', 'Poor'], ['very-poor', 'Very Poor'], ['extremely-poor', 'Extremely Poor'],
    ]);
    const numberFormat = new Intl.NumberFormat('en', { maximumFractionDigits: 2 });
    let pending = false;

    function localDate(date) {
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    }

    const now = new Date();
    const today = localDate(now);

    const maximumLookUpDate = new Date(now);
    maximumLookUpDate.setMonth(maximumLookUpDate.getMonth() - 35);

    const earliestAllowedDate = localDate(maximumLookUpDate);

    from.value ||= earliestAllowedDate;
    to.value ||= today;

    from.min = earliestAllowedDate;
    to.max = today;

    function updateConstraints() {
        to.min = from.value || earliestAllowedDate;
        from.max = to.value && to.value < today ? to.value : today;
    }
    function showError(message = '') {
        error.textContent = message;
        error.hidden = !message;
    }

    function showEmpty(title, description) {
        $('empty-title').textContent = title;
        $('empty-description').textContent = description;
        result.hidden = true;
        empty.hidden = false;
    }

    function resetResult() {
        showEmpty('Search for a period', 'Select a date range to find which Bulgarian city has the cleanest air.');
    }

    for (const field of [from, to]) {
        field.addEventListener('change', () => {
            updateConstraints();
            showError();
            resetResult();
        });
    }
    updateConstraints();

    function setLoading(loading) {
        pending = loading;
        button.disabled = loading;
        from.disabled = loading;
        to.disabled = loading;
        button.querySelector('.search-icon').hidden = loading;
        button.querySelector('.spinner').hidden = !loading;
        $('button-label').textContent = loading ? 'Finding…' : 'Find';
        panel.setAttribute('aria-busy', String(loading));
    }

    function renderResult(data) {
        const category = String(data?.category ?? '').trim().toLowerCase().replace(/\s+/g, '-');
        const pollutant = data?.dominantPollutant;
        if (typeof data?.city !== 'string' || !data.city.trim() ||
            !Number.isFinite(data.averageAqi) || data.averageAqi < 1 || data.averageAqi > 6 ||
            !categories.has(category) || !pollutant || typeof pollutant.name !== 'string' ||
            !pollutant.name.trim() || !Number.isFinite(pollutant.value) || pollutant.value < 0 ||
            typeof pollutant.unit !== 'string' || !pollutant.unit.trim()) {
            throw new Error('Invalid response from the search endpoint.');
        }

        $('city-name').textContent = data.city;
        $('aqi-category').textContent = categories.get(category);
        $('aqi-value').textContent = `(AQI ${numberFormat.format(data.averageAqi)} / 6)`;
        $('aqi-badge').dataset.category = category;
        $('pollutant-name').textContent = `${pollutant.name}`;
        $('pollutant-value').textContent = `(${numberFormat.format(pollutant.value)} ${pollutant.unit})`;
        empty.hidden = true;
        result.hidden = false;
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (pending) return;
        showError();
        if (
            !from.value ||
            !to.value ||
            from.value < earliestAllowedDate ||
            from.value > to.value ||
            to.value > today
        ) {
            showError('Please select a valid date range within the last 35 months.');
            return;
        }
        if (!form.reportValidity()) return;

        const startDate = from.value;
        const endDate = to.value;
        setLoading(true);
        showEmpty('Finding the cleanest city…', 'Analysing air quality for your selected period.');
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);
        try {
            const url = new URL(app.dataset.searchUrl, document.baseURI);
            url.searchParams.set('from_date', startDate);
            url.searchParams.set('to_date', endDate);
            const response = await fetch(url, {
                method: 'GET', headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (response.status === 204) {
                showEmpty('No data found', 'Try selecting a different date range.');
                return;
            }
            if (!response.ok) throw new Error(`Search failed (${response.status}).`);
            const data = await response.json();
            if (data === null) {
                showEmpty('No data found', 'Try selecting a different date range.');
                return;
            }
            renderResult(data);
        } catch (exception) {
            showEmpty('Search unavailable', 'We could not retrieve air quality data. Please try again.');
            showError(exception.name === 'AbortError' ? 'The search timed out. Please try again.' : 'Unable to complete the search.');
        } finally {
            clearTimeout(timeout);
            setLoading(false);
        }
    });

    const info = app.querySelector('.info');
    const infoButton = info.querySelector('.info-button');
    function closeTooltip() {
        info.classList.remove('is-open');
        info.classList.add('is-dismissed');
        infoButton.setAttribute('aria-expanded', 'false');
    }
    infoButton.addEventListener('click', () => {
        if (info.classList.contains('is-open')) {
            closeTooltip();
        } else {
            info.classList.remove('is-dismissed');
            info.classList.add('is-open');
            infoButton.setAttribute('aria-expanded', 'true');
        }
    });
    info.addEventListener('pointerenter', () => info.classList.remove('is-dismissed'));
    infoButton.addEventListener('focus', () => info.classList.remove('is-dismissed'));
    info.addEventListener('focusout', event => { if (!info.contains(event.relatedTarget)) closeTooltip(); });
    document.addEventListener('pointerdown', event => { if (!info.contains(event.target)) closeTooltip(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closeTooltip(); });
})();
