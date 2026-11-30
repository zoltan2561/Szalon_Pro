document.querySelectorAll('[data-repeat-booking]').forEach(section => {
    const form = section.closest('form');
    const count = section.querySelector('[name=repeat_count]');
    const weeks = section.querySelector('[name=repeat_weeks]');
    const status = section.querySelector('[data-repeat-status]');
    const dates = section.querySelector('[data-repeat-dates]');
    const total = section.querySelector('[data-repeat-total]');
    const retry = section.querySelector('[data-repeat-retry]');
    const done = section.querySelector('[data-repeat-done]');
    const summary = form.querySelector('[data-repeat-summary]');
    const saveLabel = form.querySelector('[data-booking-save-label]');
    const singleLabel = saveLabel?.textContent;
    let request;
    let sequence = 0;
    const refresh = async () => {
        const current = ++sequence;
        request?.abort();
        const selected = form.querySelector('input[name=slot]:checked');
        dates.replaceChildren();
        total.textContent = '';
        retry.hidden = true;
        if (summary) { summary.hidden = count.value === '1'; summary.textContent = salonBookingText('checking_visits', {count: count.value}); }
        if (saveLabel) saveLabel.textContent = count.value === '1' ? singleLabel : salonBookingText(form.closest('.admin') ? 'save_visits' : 'confirm_visits', {count: count.value});
        weeks.disabled = count.value === '1';
        if (count.value === '1' || !selected) {
            form.dataset.repeatReady = count.value === '1' ? 'true' : 'false';
            done.disabled = !selected;
            status.textContent = count.value === '1' ? salonBookingText('single_visit') : salonBookingText('choose_an_available_time_first');
            form.dispatchEvent(new Event('booking:repeat-updated'));
            return;
        }
        form.dataset.repeatReady = 'false';
        done.disabled = true;
        status.textContent = salonBookingText('checking_upcoming_visits');
        form.dispatchEvent(new Event('booking:repeat-updated'));
        const target = new URL(section.dataset.previewUrl);
        const params = new URLSearchParams({service_id: form.querySelector('input[name=service_id]').value, slot: selected.value, repeat_count: count.value, repeat_weeks: weeks.value});
        form.querySelectorAll('input[name="extra_service_ids[]"]').forEach(input => params.append('extra_service_ids[]', input.value));
        target.search = params.toString();
        request = new AbortController();
        try {
            const response = await fetch(target, {signal: request.signal, cache: 'no-store', headers: {'Accept': 'application/json'}});
            if (!response.ok) throw new Error('preview');
            const result = await response.json();
            if (current !== sequence) return;
            result.dates.forEach(date => {
                const item = document.createElement('li');
                item.textContent = date.label + (date.available ? salonBookingText('available') : salonBookingText('unavailable'));
                item.className = date.available ? '' : 'repeat-conflict';
                dates.append(item);
            });
            total.textContent = salonBookingText('series_total', {price: result.display_price, total: result.display_total});
            if (summary) summary.textContent = salonBookingText('series_summary', {count: count.value, interval: weeks.value === '1' ? salonBookingText('week_lower') : salonBookingText('weeks_interval', {count: weeks.value}), total: result.display_total});
            status.textContent = result.available ? salonBookingText('all_listed_times_are_available_confirm_to_book_them') : salonBookingText('some_times_are_unavailable_choose_a_different_start_interval');
            form.dataset.repeatReady = result.available ? 'true' : 'false';
            done.disabled = !result.available;
        } catch (error) {
            if (current !== sequence || error.name === 'AbortError') return;
            status.textContent = salonBookingText('we_couldnt_check_the_visits_try_again_or_choose');
            retry.hidden = false;
        } finally {
            if (current === sequence) form.dispatchEvent(new Event('booking:repeat-updated'));
        }
    };
    count.addEventListener('change', refresh);
    weeks.addEventListener('change', refresh);
    retry.addEventListener('click', refresh);
    done.addEventListener('click', () => { section.open = false; form.dispatchEvent(new Event('booking:advance-guest')); });
    form.addEventListener('change', event => { if (event.target.name === 'slot') refresh(); });
    form.addEventListener('booking:updated', refresh);
    refresh();
});
