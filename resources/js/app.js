//
const formatCoordinates = (latitude, longitude) => `${latitude.toFixed(7)}, ${longitude.toFixed(7)}`;

const replaceToken = (template, token, value) => String(template ?? '').split(token).join(String(value));

const formatDurationClock = (totalSeconds) => {
    const seconds = Math.max(0, Math.floor(totalSeconds));
    const hours = String(Math.floor(seconds / 3600)).padStart(2, '0');
    const minutes = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
    const remaining = String(seconds % 60).padStart(2, '0');

    return `${hours}:${minutes}:${remaining}`;
};

const initWorkTimer = () => {
    document.querySelectorAll('[data-work-timer]').forEach((timer) => {
        const startedAt = Date.parse(timer.dataset.startedAt);

        if (Number.isNaN(startedAt)) {
            return;
        }

        let intervals = [];

        try {
            intervals = JSON.parse(timer.dataset.pauseIntervals || '[]');
        } catch {
            intervals = [];
        }

        const parsedIntervals = intervals
            .map((interval) => ({
                start: Date.parse(interval.start),
                end: interval.end ? Date.parse(interval.end) : null,
            }))
            .filter((interval) => !Number.isNaN(interval.start));

        const render = () => {
            const now = Date.now();
            let pausedMs = 0;

            parsedIntervals.forEach((interval) => {
                const end = interval.end ?? now;

                if (end > interval.start) {
                    pausedMs += Math.min(end, now) - interval.start;
                }
            });

            const workedSeconds = Math.max(0, Math.floor((now - startedAt - pausedMs) / 1000));
            timer.textContent = formatDurationClock(workedSeconds);
        };

        render();
        window.setInterval(render, 1000);
    });

    document.querySelectorAll('[data-activity-timer]').forEach((timer) => {
        const startedAt = Date.parse(timer.dataset.startedAt);

        if (Number.isNaN(startedAt)) {
            return;
        }

        const render = () => {
            const elapsedSeconds = Math.max(0, Math.floor((Date.now() - startedAt) / 1000));
            timer.textContent = formatDurationClock(elapsedSeconds);
        };

        render();
        window.setInterval(render, 1000);
    });
};

const initConfirmForms = () => {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
};

const initWorkArrivalForm = () => {
    const form = document.querySelector('[data-work-arrival-form]');

    if (!form) {
        return;
    }

    const translationsNode = document.getElementById('work-arrival-translations');
    const translations = translationsNode ? JSON.parse(translationsNode.textContent) : {};
    const tokenInput = form.querySelector('input[name="_token"]');
    const csrfToken = tokenInput ? tokenInput.value : '';

    const withInput = form.querySelector('[data-arrived-with]');
    const aloneButton = form.querySelector('[data-arrived-alone-toggle]');
    const aloneHidden = form.querySelector('[data-arrived-alone]');
    const companionSearch = form.querySelector('[data-companion-search]');
    const companionResults = form.querySelector('[data-companion-results]');
    const companionSelected = form.querySelector('[data-companion-selected]');
    const companionsField = form.querySelector('[data-companions-field]');

    const locationConfirmedInput = form.querySelector('[data-location-confirmed]');
    const locationStatus = form.querySelector('[data-location-status]');
    const locationDetails = form.querySelector('[data-location-details]');
    const detectedAddressEl = form.querySelector('[data-detected-address]');
    const locationSite = form.querySelector('[data-location-site]');
    const locationCoordinates = form.querySelector('[data-location-coordinates]');
    const locationAccuracy = form.querySelector('[data-location-accuracy]');
    const locationDistance = form.querySelector('[data-location-distance]');
    const locationActions = form.querySelector('[data-location-actions]');
    const locationAccurate = form.querySelector('[data-location-accurate]');
    const locationEdit = form.querySelector('[data-location-edit]');
    const locationRetry = form.querySelector('[data-location-retry]');
    const locationManual = form.querySelector('[data-location-manual]');
    const locationCorrection = form.querySelector('[data-location-correction]');
    const selectedAddressInput = form.querySelector('[data-selected-address]');
    const verifyAddressButton = form.querySelector('[data-verify-address]');
    const useDetectedButton = form.querySelector('[data-use-detected]');
    const addressResult = form.querySelector('[data-address-result]');
    const locationConfirmedMessage = form.querySelector('[data-location-confirmed-message]');

    const detectedLatitudeInput = form.querySelector('[data-detected-latitude]');
    const detectedLongitudeInput = form.querySelector('[data-detected-longitude]');
    const locationAccuracyInput = form.querySelector('[data-location-accuracy-input]');

    const submitButton = form.querySelector('[data-submit-arrival]');

    const show = (element) => element?.classList.remove('hidden');
    const hide = (element) => element?.classList.add('hidden');

    const setStatus = (text, tone = 'slate') => {
        if (!locationStatus) {
            return;
        }

        locationStatus.textContent = text ?? '';
        locationStatus.classList.remove('hidden', 'text-slate-600', 'text-rose-600', 'text-emerald-700');
        locationStatus.classList.add(tone === 'error' ? 'text-rose-600' : tone === 'success' ? 'text-emerald-700' : 'text-slate-600');
    };

    const setResult = (text, tone = 'slate') => {
        if (!addressResult) {
            return;
        }

        addressResult.textContent = text ?? '';
        addressResult.classList.remove('hidden', 'text-emerald-700', 'text-rose-600', 'text-slate-600');
        addressResult.classList.add(tone === 'error' ? 'text-rose-600' : tone === 'success' ? 'text-emerald-700' : 'text-slate-600');
    };

    const resetConfirmation = () => {
        if (locationConfirmedInput) {
            locationConfirmedInput.value = '0';
        }

        hide(locationConfirmedMessage);
        hide(addressResult);

        if (submitButton) {
            submitButton.disabled = true;
        }
    };

    const confirmAddress = (address) => {
        if (locationConfirmedInput) {
            locationConfirmedInput.value = '1';
        }

        if (locationConfirmedMessage) {
            locationConfirmedMessage.textContent = replaceToken(translations.confirmDetected, '__ADDRESS__', address ?? '');
            show(locationConfirmedMessage);
        }

        if (submitButton) {
            submitButton.disabled = false;
        }
    };

    resetConfirmation();

    const selectedCompanions = new Map();

    const renderSelectedCompanions = () => {
        if (!companionSelected) {
            return;
        }

        companionSelected.innerHTML = '';

        selectedCompanions.forEach((name, id) => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-800';
            chip.dataset.companionId = id;

            const label = document.createElement('span');
            label.textContent = name;
            chip.appendChild(label);

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'companions[]';
            hidden.value = id;
            chip.appendChild(hidden);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.className = 'text-indigo-500 transition hover:text-indigo-900';
            remove.setAttribute('aria-label', `${translations.removeCompanion ?? 'Remove'} ${name}`);
            remove.addEventListener('click', () => {
                selectedCompanions.delete(id);
                renderSelectedCompanions();
            });
            chip.appendChild(remove);

            companionSelected.appendChild(chip);
        });
    };

    const hideCompanionResults = () => {
        hide(companionResults);

        if (companionResults) {
            companionResults.innerHTML = '';
        }
    };

    const addCompanion = (employee) => {
        if (!employee?.id) {
            return;
        }

        setAlone(false, { clear: false });
        selectedCompanions.set(String(employee.id), employee.name ?? '');
        renderSelectedCompanions();

        if (companionSearch) {
            companionSearch.value = '';
        }

        hideCompanionResults();
    };

    const renderCompanionResults = (employees) => {
        if (!companionResults) {
            return;
        }

        companionResults.innerHTML = '';

        if (!employees || employees.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'px-3 py-2 text-xs text-slate-500';
            empty.textContent = translations.companionEmpty ?? '';
            companionResults.appendChild(empty);
            show(companionResults);
            return;
        }

        employees.forEach((employee) => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-sm text-slate-700 transition hover:bg-indigo-50';
            option.textContent = employee.email ? `${employee.name} · ${employee.email}` : employee.name;
            option.addEventListener('click', () => addCompanion(employee));
            companionResults.appendChild(option);
        });

        show(companionResults);
    };

    let companionSearchTimer = null;
    let companionSearchSequence = 0;

    const searchCompanions = (query) => {
        if (!form.dataset.companionSearchUrl) {
            return;
        }

        const sequence = ++companionSearchSequence;
        const url = new URL(form.dataset.companionSearchUrl, window.location.origin);
        url.searchParams.set('q', query);

        fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then((response) => (response.ok ? response.json() : null))
            .then((data) => {
                if (sequence !== companionSearchSequence) {
                    return;
                }

                renderCompanionResults(data?.employees ?? []);
            })
            .catch(() => {
                if (sequence === companionSearchSequence) {
                    renderCompanionResults([]);
                }
            });
    };

    const clearCompanions = () => {
        selectedCompanions.clear();
        renderSelectedCompanions();

        if (companionSearch) {
            companionSearch.value = '';
        }

        hideCompanionResults();
    };

    const setAlone = (isAlone, { clear = isAlone } = {}) => {
        if (!aloneHidden || !aloneButton) {
            return;
        }

        aloneHidden.value = isAlone ? '1' : '0';

        const activeClasses = ['border-indigo-600', 'bg-indigo-600', 'text-white'];
        const inactiveClasses = ['border-slate-300', 'bg-white', 'text-slate-700'];

        activeClasses.forEach((className) => aloneButton.classList.toggle(className, isAlone));
        inactiveClasses.forEach((className) => aloneButton.classList.toggle(className, !isAlone));

        if (companionSearch) {
            companionSearch.disabled = isAlone;
        }

        if (clear) {
            clearCompanions();
        }

        if (isAlone && withInput) {
            withInput.value = '';
        }
    };

    aloneButton?.addEventListener('click', () => {
        const isAlone = aloneHidden?.value !== '1';
        setAlone(isAlone);

        if (!isAlone) {
            companionSearch?.focus();
        }
    });

    companionSearch?.addEventListener('input', () => {
        if (aloneHidden?.value === '1') {
            setAlone(false, { clear: false });
        }

        const query = companionSearch.value.trim();
        window.clearTimeout(companionSearchTimer);

        if (query === '') {
            hideCompanionResults();
            return;
        }

        if (companionResults) {
            companionResults.innerHTML = '';
            const loading = document.createElement('p');
            loading.className = 'px-3 py-2 text-xs text-slate-500';
            loading.textContent = translations.companionSearching ?? '';
            companionResults.appendChild(loading);
            show(companionResults);
        }

        companionSearchTimer = window.setTimeout(() => searchCompanions(query), 200);
    });

    companionSearch?.addEventListener('focus', () => {
        if (companionSearch.value.trim() !== '') {
            searchCompanions(companionSearch.value.trim());
        }
    });

    document.addEventListener('click', (event) => {
        if (!companionsField || !companionResults) {
            return;
        }

        if (!companionsField.contains(event.target)) {
            hideCompanionResults();
        }
    });

    if (aloneHidden?.value === '1') {
        setAlone(true);
    } else {
        setAlone(false, { clear: false });
    }

    renderSelectedCompanions();

    let assessment = null;

    const postJson = async (url, payload) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload),
        });

        let data = null;

        try {
            data = await response.json();
        } catch {
            data = null;
        }

        return { ok: response.ok, status: response.status, data };
    };

    const showCorrection = () => {
        show(locationCorrection);

        if (selectedAddressInput && assessment?.detected_address && selectedAddressInput.value.trim() === '') {
            selectedAddressInput.value = assessment.detected_address;
        }

        selectedAddressInput?.focus();
    };

    const renderLocationDetails = (data) => {
        if (detectedAddressEl) {
            detectedAddressEl.textContent = data?.detected_address
                ? data.detected_address
                : (translations.noAddress ?? '');
        }

        if (locationSite) {
            const site = data?.work_site_name ?? data?.nearest_site_name ?? null;

            if (data?.configured && site) {
                locationSite.textContent = replaceToken(translations.siteValue ?? '__SITE__', '__SITE__', site);
                show(locationSite);
            } else {
                locationSite.textContent = '';
                hide(locationSite);
            }
        }

        if (locationCoordinates && assessmentCoordinates) {
            locationCoordinates.textContent = replaceToken(
                translations.coordinates,
                '__COORDS__',
                formatCoordinates(assessmentCoordinates.latitude, assessmentCoordinates.longitude),
            );
        }

        if (locationAccuracy && assessmentCoordinates) {
            locationAccuracy.textContent = replaceToken(
                translations.accuracy,
                '__METERS__',
                Math.round(assessmentCoordinates.accuracy || 0),
            );
        }

        if (locationDistance) {
            if (data?.configured && data.distance_meters !== null && data.distance_meters !== undefined
                && data.allowed_meters !== null && data.allowed_meters !== undefined) {
                locationDistance.textContent = replaceToken(
                    replaceToken(translations.distance, '__DISTANCE__', data.distance_meters),
                    '__ALLOWED__',
                    data.allowed_meters,
                );
            } else {
                locationDistance.textContent = '';
            }
        }

        show(locationDetails);
    };

    const showAssessment = (data) => {
        assessment = data;
        renderLocationDetails(data);

        if (data.detected_address) {
            setStatus(translations.found ?? '', 'slate');
            show(locationActions);
            hide(locationCorrection);
            hide(locationManual);
        } else {
            setStatus(translations.noAddress ?? '', 'slate');
            hide(locationActions);
            showCorrection();
            setResult(translations.noAddress ?? '', 'slate');
        }

        hide(locationRetry);
    };

    const showManualFallback = (data, message) => {
        assessment = data;
        renderLocationDetails(data);
        setStatus(message ?? '', 'error');
        hide(locationActions);
        showCorrection();
        hide(locationManual);
        show(locationRetry);
    };

    let assessmentCoordinates = null;

    const checkLocation = (latitude, longitude, accuracy) => {
        assessmentCoordinates = { latitude, longitude, accuracy };
        assessment = null;
        resetConfirmation();
        hide(locationDetails);
        hide(locationActions);
        hide(locationCorrection);
        hide(locationRetry);
        hide(locationManual);
        setStatus(translations.checking ?? translations.requesting ?? '', 'slate');

        postJson(form.dataset.checkUrl, {
            latitude,
            longitude,
            accuracy,
        })
            .then(({ ok, data }) => {
                if (!data) {
                    setStatus(translations.unavailable ?? '', 'error');
                    show(locationRetry);
                    show(locationManual);
                    return;
                }

                if (!data.configured) {
                    showManualFallback(data, translations.manualFallback ?? data.message ?? '');
                    return;
                }

                if (!data.within_radius) {
                    showManualFallback(data, data.message ?? translations.blocked ?? '');
                    return;
                }

                if (!ok) {
                    setStatus(data.message ?? translations.unavailable ?? '', 'error');
                    show(locationRetry);
                    return;
                }

                showAssessment(data);
            })
            .catch(() => {
                setStatus(translations.unavailable ?? '', 'error');
                show(locationRetry);
                show(locationManual);
            });
    };

    const requestLocation = () => {
        resetConfirmation();

        if (detectedLatitudeInput) {
            detectedLatitudeInput.value = '';
        }

        if (detectedLongitudeInput) {
            detectedLongitudeInput.value = '';
        }

        if (locationAccuracyInput) {
            locationAccuracyInput.value = '';
        }

        assessment = null;
        assessmentCoordinates = null;

        hide(locationDetails);
        hide(locationActions);
        hide(locationCorrection);
        hide(locationRetry);
        hide(locationManual);
        setStatus(translations.requesting ?? '', 'slate');

        if (!('geolocation' in navigator) || window.isSecureContext === false) {
            setStatus(translations.permissionDenied ?? translations.unavailable ?? '', 'error');
            show(locationRetry);
            show(locationManual);
            showCorrection();
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                const { latitude, longitude, accuracy } = position.coords;

                if (detectedLatitudeInput) {
                    detectedLatitudeInput.value = String(latitude);
                }

                if (detectedLongitudeInput) {
                    detectedLongitudeInput.value = String(longitude);
                }

                if (locationAccuracyInput) {
                    locationAccuracyInput.value = String(accuracy);
                }

                checkLocation(latitude, longitude, accuracy);
            },
            (error) => {
                const denied = error?.code === 1;

                setStatus(
                    denied
                        ? (translations.permissionDenied ?? translations.unavailable ?? '')
                        : (translations.unavailable ?? ''),
                    'error',
                );
                show(locationRetry);
                show(locationManual);

                if (denied) {
                    showCorrection();
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 20000,
                maximumAge: 0,
            },
        );
    };

    locationAccurate?.addEventListener('click', () => {
        if (!assessment) {
            return;
        }

        if (selectedAddressInput) {
            selectedAddressInput.value = assessment.detected_address ?? '';
        }

        hide(locationCorrection);
        confirmAddress(assessment.detected_address);
    });

    locationEdit?.addEventListener('click', () => {
        resetConfirmation();
        showCorrection();
    });

    locationManual?.addEventListener('click', () => {
        resetConfirmation();
        showCorrection();
    });

    useDetectedButton?.addEventListener('click', () => {
        if (!assessment?.detected_address) {
            return;
        }

        if (selectedAddressInput) {
            selectedAddressInput.value = assessment.detected_address;
        }

        hide(locationCorrection);
        confirmAddress(assessment.detected_address);
    });

    verifyAddressButton?.addEventListener('click', () => {
        const address = selectedAddressInput?.value.trim() ?? '';
        resetConfirmation();

        if (address === '') {
            setResult(translations.addressRequired ?? '', 'error');
            return;
        }

        setResult(translations.checkingAddress ?? '', 'slate');

        postJson(form.dataset.addressCheckUrl, {
            address,
            accuracy: locationAccuracyInput?.value ? Number(locationAccuracyInput.value) : null,
        })
            .then(({ data }) => {
                if (!data) {
                    setResult(translations.unavailable ?? '', 'error');
                    return;
                }

                if (data.verified && data.within_radius) {
                    if (selectedAddressInput && data.address) {
                        selectedAddressInput.value = data.address;
                    }

                    setResult(data.message ?? replaceToken(translations.confirmedAddress, '__ADDRESS__', data.address ?? address), 'success');
                    confirmAddress(data.address ?? address);
                    return;
                }

                if (data.verified && (data.manual_allowed || data.reason === 'no_site_configured')) {
                    if (selectedAddressInput && data.address) {
                        selectedAddressInput.value = data.address;
                    }

                    setResult(
                        data.message ?? translations.manualAddressRecorded ?? replaceToken(translations.confirmedAddress, '__ADDRESS__', data.address ?? address),
                        'slate',
                    );
                    confirmAddress(data.address ?? address);
                    return;
                }

                if (!data.verified && data.reason === 'not_configured') {
                    setResult(replaceToken(translations.confirmDetected, '__ADDRESS__', address), 'success');
                    confirmAddress(address);
                    return;
                }

                if (!data.verified && (data.reason === 'geocode_unavailable' || data.manual_allowed)) {
                    setResult(
                        data.message ?? translations.manualAddressRecorded ?? replaceToken(translations.confirmDetected, '__ADDRESS__', address),
                        'slate',
                    );
                    confirmAddress(address);
                    return;
                }

                setResult(data.message ?? translations.addressNotFound ?? '', 'error');
            })
            .catch(() => {
                setResult(translations.unavailable ?? '', 'error');
            });
    });

    locationRetry?.addEventListener('click', () => {
        requestLocation();
    });

    form.addEventListener('submit', (event) => {
        if (locationConfirmedInput?.value !== '1') {
            event.preventDefault();
            setStatus(translations.locationRequired ?? '', 'error');
        }
    });

    initPlacesAutocomplete(form, selectedAddressInput);

    selectedAddressInput?.addEventListener('input', () => {
        resetConfirmation();
        hide(addressResult);
    });

    requestLocation();
};

const initPlacesAutocomplete = (form, input) => {
    const key = form.dataset.googleKey;
    const lat = Number(form.dataset.workplaceLat);
    const lng = Number(form.dataset.workplaceLng);
    const hasCoordinates = form.dataset.workplaceLat !== ''
        && form.dataset.workplaceLng !== ''
        && Number.isFinite(lat)
        && Number.isFinite(lng);

    if (!key || !input) {
        return;
    }

    const callbackName = '__posaoInitPlaces';
    const locale = form.dataset.locale || 'en';

    window[callbackName] = () => {
        if (!window.google?.maps?.places?.Autocomplete) {
            return;
        }

        const autocomplete = new window.google.maps.places.Autocomplete(input, {
            types: ['address'],
        });

        if (hasCoordinates) {
            const bounds = new window.google.maps.LatLngBounds(
                new window.google.maps.LatLng(lat - 0.05, lng - 0.05),
                new window.google.maps.LatLng(lat + 0.05, lng + 0.05),
            );

            autocomplete.setBounds(bounds);
        }

        autocomplete.addListener('place_changed', () => {
            const place = autocomplete.getPlace();

            if (place?.formatted_address) {
                input.value = place.formatted_address;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    };

    if (window.google?.maps?.places) {
        window[callbackName]();
        return;
    }

    const script = document.createElement('script');
    script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&libraries=places&language=${encodeURIComponent(locale)}&callback=${callbackName}`;
    script.async = true;
    script.defer = true;
    document.head.appendChild(script);
};

const sha256Hex = async (value) => {
    if (window.crypto?.subtle) {
        const bytes = new TextEncoder().encode(value);
        const digest = await window.crypto.subtle.digest('SHA-256', bytes);

        return Array.from(new Uint8Array(digest))
            .map((byte) => byte.toString(16).padStart(2, '0'))
            .join('');
    }

    let h1 = 0xdeadbeef;
    let h2 = 0x41c6ce57;

    for (let index = 0; index < value.length; index += 1) {
        const code = value.charCodeAt(index);
        h1 = Math.imul(h1 ^ code, 2654435761);
        h2 = Math.imul(h2 ^ code, 1597334677);
    }

    h1 = Math.imul(h1 ^ (h1 >>> 16), 2246822507) ^ Math.imul(h2 ^ (h2 >>> 13), 3266489909);
    h2 = Math.imul(h2 ^ (h2 >>> 16), 2246822507) ^ Math.imul(h1 ^ (h1 >>> 13), 3266489909);

    return (h2 >>> 0).toString(16).padStart(8, '0') + (h1 >>> 0).toString(16).padStart(8, '0');
};

const createSalt = () => {
    if (window.crypto?.getRandomValues) {
        const values = new Uint32Array(2);
        window.crypto.getRandomValues(values);

        return Array.from(values).map((value) => value.toString(16)).join('');
    }

    return Math.random().toString(36).slice(2);
};

const pinTranslations = () => {
    const node = document.getElementById('pin-translations');

    try {
        return node ? JSON.parse(node.textContent) : {};
    } catch {
        return {};
    }
};

const PIN_PATTERN = /^\d{4,6}$/;

const readStoredPin = (userId) => {
    try {
        const raw = window.localStorage.getItem(`posao.pin.${userId}`);

        return raw ? JSON.parse(raw) : null;
    } catch {
        return null;
    }
};

const writeStoredPin = (userId, record) => {
    try {
        if (record === null) {
            window.localStorage.removeItem(`posao.pin.${userId}`);
        } else {
            window.localStorage.setItem(`posao.pin.${userId}`, JSON.stringify(record));
        }
    } catch {
        // ignore storage errors (private mode)
    }
};

const isSessionUnlocked = (userId) => {
    try {
        return window.sessionStorage.getItem(`posao.pin.unlocked.${userId}`) === '1';
    } catch {
        return false;
    }
};

const setSessionUnlocked = (userId, unlocked) => {
    try {
        if (unlocked) {
            window.sessionStorage.setItem(`posao.pin.unlocked.${userId}`, '1');
        } else {
            window.sessionStorage.removeItem(`posao.pin.unlocked.${userId}`);
        }
    } catch {
        // ignore
    }
};

const verifyPin = async (userId, pin) => {
    const stored = readStoredPin(userId);

    if (!stored?.salt || !stored?.hash) {
        return false;
    }

    const hash = await sha256Hex(`${stored.salt}:${pin}`);

    return hash === stored.hash;
};

const initPinLock = () => {
    const userId = document.body.dataset.pinUser;
    const overlay = document.querySelector('[data-pin-lock]');

    if (!userId || !overlay) {
        return;
    }

    const translations = pinTranslations();
    const protectedContent = document.querySelector('[data-pin-protected]');
    const input = overlay.querySelector('[data-pin-unlock-input]');
    const button = overlay.querySelector('[data-pin-unlock-button]');
    const error = overlay.querySelector('[data-pin-unlock-error]');

    const showLock = () => {
        overlay.classList.remove('hidden');
        overlay.removeAttribute('hidden');
        protectedContent?.classList.add('hidden');
        window.setTimeout(() => input?.focus(), 50);
    };

    const hideLock = () => {
        overlay.classList.add('hidden');
        overlay.setAttribute('hidden', 'hidden');
        protectedContent?.classList.remove('hidden');
    };

    const unlock = async () => {
        const pin = input?.value.trim() ?? '';

        if (!PIN_PATTERN.test(pin)) {
            if (error) {
                error.textContent = translations.invalid ?? '';
                error.classList.remove('hidden');
            }

            return;
        }

        if (await verifyPin(userId, pin)) {
            setSessionUnlocked(userId, true);
            if (error) {
                error.classList.add('hidden');
            }
            if (input) {
                input.value = '';
            }
            hideLock();
        } else if (error) {
            error.textContent = translations.wrong ?? '';
            error.classList.remove('hidden');
        }
    };

    button?.addEventListener('click', unlock);

    input?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            unlock();
        }
    });

    if (readStoredPin(userId) && !isSessionUnlocked(userId)) {
        showLock();
    } else {
        hideLock();
    }
};

const initPinSettings = () => {
    const container = document.querySelector('[data-pin-settings]');

    if (!container) {
        return;
    }

    const userId = container.dataset.pinSettings || document.body.dataset.pinUser;
    const translations = pinTranslations();
    const currentInput = container.querySelector('[data-pin-current]');
    const newInput = container.querySelector('[data-pin-new]');
    const confirmInput = container.querySelector('[data-pin-confirm]');
    const saveButton = container.querySelector('[data-pin-save]');
    const removeButton = container.querySelector('[data-pin-remove]');
    const status = container.querySelector('[data-pin-status]');
    const stateLabel = container.querySelector('[data-pin-state]');

    const setStatus = (text, tone = 'slate') => {
        if (!status) {
            return;
        }

        status.textContent = text ?? '';
        status.classList.remove('hidden', 'text-emerald-700', 'text-rose-600', 'text-slate-600');
        status.classList.add(tone === 'error' ? 'text-rose-600' : tone === 'success' ? 'text-emerald-700' : 'text-slate-600');
    };

    const refreshState = () => {
        const hasPin = Boolean(readStoredPin(userId));

        if (stateLabel) {
            stateLabel.textContent = hasPin ? (translations.enabled ?? '') : (translations.disabled ?? '');
        }
    };

    refreshState();

    saveButton?.addEventListener('click', async () => {
        const hasPin = Boolean(readStoredPin(userId));
        const current = currentInput?.value.trim() ?? '';
        const next = newInput?.value.trim() ?? '';
        const confirmation = confirmInput?.value.trim() ?? '';

        if (hasPin && !(await verifyPin(userId, current))) {
            setStatus(translations.wrong ?? '', 'error');
            return;
        }

        if (!PIN_PATTERN.test(next)) {
            setStatus(translations.invalid ?? '', 'error');
            return;
        }

        if (next !== confirmation) {
            setStatus(translations.mismatch ?? '', 'error');
            return;
        }

        const salt = createSalt();
        const hash = await sha256Hex(`${salt}:${next}`);

        writeStoredPin(userId, { salt, hash });
        setSessionUnlocked(userId, true);

        if (currentInput) {
            currentInput.value = '';
        }
        if (newInput) {
            newInput.value = '';
        }
        if (confirmInput) {
            confirmInput.value = '';
        }

        refreshState();
        setStatus(translations.saved ?? '', 'success');
    });

    removeButton?.addEventListener('click', async () => {
        const hasPin = Boolean(readStoredPin(userId));

        if (!hasPin) {
            refreshState();
            setStatus(translations.disabled ?? '', 'slate');
            return;
        }

        const current = currentInput?.value.trim() ?? '';

        if (!(await verifyPin(userId, current))) {
            setStatus(translations.wrong ?? '', 'error');
            return;
        }

        writeStoredPin(userId, null);
        setSessionUnlocked(userId, false);

        if (currentInput) {
            currentInput.value = '';
        }

        refreshState();
        setStatus(translations.removed ?? '', 'success');
    });
};

const initLogoutCleanup = () => {
    document.querySelectorAll('form[action$="/logout"]').forEach((form) => {
        form.addEventListener('submit', () => {
            const userId = document.body.dataset.pinUser;

            if (userId) {
                writeStoredPin(userId, null);
                setSessionUnlocked(userId, false);
            }
        });
    });
};

initWorkTimer();
initConfirmForms();
initWorkArrivalForm();
initPinLock();
initPinSettings();
initLogoutCleanup();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // PWA installability is optional; the website keeps working.
        });
    });
}
