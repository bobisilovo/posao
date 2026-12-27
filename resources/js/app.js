//
const formatCoordinates = (latitude, longitude) => `${latitude.toFixed(7)}, ${longitude.toFixed(7)}`;

const replaceToken = (template, token, value) => String(template).split(token).join(String(value));

const initWorkTimer = () => {
    document.querySelectorAll('[data-work-timer]').forEach((timer) => {
        const startedAt = new Date(timer.dataset.startedAt).getTime();

        if (Number.isNaN(startedAt)) {
            return;
        }

        const render = () => {
            const elapsed = Math.max(0, Math.floor((Date.now() - startedAt) / 1000));
            const hours = String(Math.floor(elapsed / 3600)).padStart(2, '0');
            const minutes = String(Math.floor((elapsed % 3600) / 60)).padStart(2, '0');
            const seconds = String(elapsed % 60).padStart(2, '0');

            timer.textContent = `${hours}:${minutes}:${seconds}`;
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

    const metersPerStreet = Number(form.dataset.metersPerStreet) || 80;
    const metersPerNumber = Number(form.dataset.metersPerNumber) || 8;

    const withInput = form.querySelector('[data-arrived-with]');
    const aloneButton = form.querySelector('[data-arrived-alone-toggle]');
    const aloneHidden = form.querySelector('[data-arrived-alone]');

    const locationModeInput = form.querySelector('[data-location-mode]');
    const locationConfirmedInput = form.querySelector('[data-location-confirmed]');
    const locationStatus = form.querySelector('[data-location-status]');
    const locationDetails = form.querySelector('[data-location-details]');
    const locationCoordinates = form.querySelector('[data-location-coordinates]');
    const locationAccuracy = form.querySelector('[data-location-accuracy]');
    const locationActions = form.querySelector('[data-location-actions]');
    const locationEdit = form.querySelector('[data-location-edit]');
    const locationAccurate = form.querySelector('[data-location-accurate]');
    const locationRetry = form.querySelector('[data-location-retry]');
    const locationAdjust = form.querySelector('[data-location-adjust]');
    const locationConfirm = form.querySelector('[data-location-confirm]');
    const locationConfirmedMessage = form.querySelector('[data-location-confirmed-message]');
    const locationPreview = form.querySelector('[data-adjusted-preview]');
    const locationManualToggle = form.querySelector('[data-location-manual-toggle]');
    const locationManual = form.querySelector('[data-location-manual]');
    const locationManualCancel = form.querySelector('[data-location-manual-cancel]');
    const manualStreetInput = form.querySelector('[data-manual-street]');
    const manualHouseNumberInput = form.querySelector('[data-manual-house-number]');

    const streetSelect = form.querySelector('[data-street-offset]');
    const numberSelect = form.querySelector('[data-number-offset]');

    const detectedLatitudeInput = form.querySelector('[data-detected-latitude]');
    const detectedLongitudeInput = form.querySelector('[data-detected-longitude]');
    const locationAccuracyInput = form.querySelector('[data-location-accuracy-input]');

    const submitButton = form.querySelector('[data-submit-arrival]');

    const show = (element) => element?.classList.remove('hidden');
    const hide = (element) => element?.classList.add('hidden');

    const resetLocationConfirmation = () => {
        if (locationConfirmedInput) {
            locationConfirmedInput.value = '0';
        }

        hide(locationConfirmedMessage);

        if (submitButton) {
            submitButton.disabled = true;
        }
    };

    if (submitButton) {
        submitButton.disabled = true;
    }

    const setAlone = (isAlone) => {
        if (!aloneHidden || !withInput || !aloneButton) {
            return;
        }

        aloneHidden.value = isAlone ? '1' : '0';

        const activeClasses = ['border-indigo-600', 'bg-indigo-600', 'text-white'];
        const inactiveClasses = ['border-slate-300', 'bg-white', 'text-slate-700'];

        activeClasses.forEach((className) => aloneButton.classList.toggle(className, isAlone));
        inactiveClasses.forEach((className) => aloneButton.classList.toggle(className, !isAlone));

        if (isAlone) {
            withInput.value = '';
            withInput.disabled = true;
        } else {
            withInput.disabled = false;
        }
    };

    if (aloneButton) {
        aloneButton.addEventListener('click', () => {
            const isAlone = aloneHidden?.value !== '1';
            setAlone(isAlone);

            if (!isAlone) {
                withInput?.focus();
            }
        });
    }

    withInput?.addEventListener('input', () => {
        if (withInput.value.trim() !== '') {
            setAlone(false);
        }
    });

    if (aloneHidden?.value === '1') {
        setAlone(true);
    }

    let baseLocation = null;

    const getAdjustedLocation = () => {
        const streetOffset = Number(streetSelect?.value ?? 0);
        const numberOffset = Number(numberSelect?.value ?? 0);
        const latitudeScale = Math.max(Math.cos((baseLocation.latitude * Math.PI) / 180), 0.000001);

        return {
            latitude: baseLocation.latitude + (streetOffset * metersPerStreet) / 111320,
            longitude: baseLocation.longitude + (numberOffset * metersPerNumber) / (111320 * latitudeScale),
        };
    };

    const updateAdjustedPreview = () => {
        if (!baseLocation || !locationPreview) {
            return;
        }

        const adjusted = getAdjustedLocation();

        locationPreview.textContent = replaceToken(
            translations.adjustedPreview,
            '__COORDS__',
            formatCoordinates(adjusted.latitude, adjusted.longitude),
        );
    };

    const confirmLocation = (isAdjusted) => {
        if (!baseLocation) {
            return;
        }

        const finalLocation = isAdjusted
            ? getAdjustedLocation()
            : { latitude: baseLocation.latitude, longitude: baseLocation.longitude };

        if (locationConfirmedInput) {
            locationConfirmedInput.value = '1';
        }

        if (locationConfirmedMessage) {
            const template = isAdjusted ? translations.confirmedAdjusted : translations.confirmed;
            locationConfirmedMessage.textContent = replaceToken(
                template,
                '__COORDS__',
                formatCoordinates(finalLocation.latitude, finalLocation.longitude),
            );
            show(locationConfirmedMessage);
        }

        if (submitButton) {
            submitButton.disabled = false;
        }
    };

    const setManualInputsRequired = (required) => {
        [manualStreetInput, manualHouseNumberInput].forEach((input) => {
            if (input) {
                input.required = required;
            }
        });
    };

    const enterManualLocation = ({ focus = true } = {}) => {
        if (locationModeInput) {
            locationModeInput.value = 'manual';
        }

        baseLocation = null;

        if (detectedLatitudeInput) {
            detectedLatitudeInput.value = '';
        }

        if (detectedLongitudeInput) {
            detectedLongitudeInput.value = '';
        }

        if (locationAccuracyInput) {
            locationAccuracyInput.value = '';
        }

        if (locationConfirmedInput) {
            locationConfirmedInput.value = '1';
        }

        hide(locationStatus);
        hide(locationDetails);
        hide(locationActions);
        hide(locationAdjust);
        hide(locationRetry);
        hide(locationConfirmedMessage);
        hide(locationManualToggle);
        show(locationManual);
        setManualInputsRequired(true);

        if (submitButton) {
            submitButton.disabled = false;
        }

        if (focus) {
            manualStreetInput?.focus();
        }
    };

    const requestLocation = () => {
        resetLocationConfirmation();

        if (locationModeInput) {
            locationModeInput.value = 'gps';
        }

        setManualInputsRequired(false);
        hide(locationManual);
        show(locationManualToggle);

        baseLocation = null;

        if (detectedLatitudeInput) {
            detectedLatitudeInput.value = '';
        }

        if (detectedLongitudeInput) {
            detectedLongitudeInput.value = '';
        }

        if (locationAccuracyInput) {
            locationAccuracyInput.value = '';
        }

        if (locationStatus) {
            locationStatus.textContent = translations.requesting ?? '';
            locationStatus.classList.remove('hidden', 'text-rose-600');
            locationStatus.classList.add('text-slate-600');
        }

        hide(locationDetails);
        hide(locationActions);
        hide(locationAdjust);
        hide(locationRetry);
        resetLocationConfirmation();

        if (!('geolocation' in navigator)) {
            if (locationStatus) {
                locationStatus.textContent = translations.unavailable ?? '';
                locationStatus.classList.remove('text-slate-600');
                locationStatus.classList.add('text-rose-600');
            }

            show(locationRetry);
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                baseLocation = {
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    accuracy: position.coords.accuracy,
                };

                if (detectedLatitudeInput) {
                    detectedLatitudeInput.value = String(baseLocation.latitude);
                }

                if (detectedLongitudeInput) {
                    detectedLongitudeInput.value = String(baseLocation.longitude);
                }

                if (locationAccuracyInput) {
                    locationAccuracyInput.value = String(baseLocation.accuracy);
                }

                if (locationStatus) {
                    locationStatus.textContent = translations.found ?? '';
                    locationStatus.classList.remove('text-rose-600');
                    locationStatus.classList.add('text-slate-600');
                }

                if (locationCoordinates) {
                    locationCoordinates.textContent = replaceToken(
                        translations.coordinates,
                        '__COORDS__',
                        formatCoordinates(baseLocation.latitude, baseLocation.longitude),
                    );
                }

                if (locationAccuracy) {
                    locationAccuracy.textContent = replaceToken(
                        translations.accuracy,
                        '__METERS__',
                        Math.round(baseLocation.accuracy),
                    );
                }

                show(locationDetails);
                show(locationActions);
                hide(locationRetry);
                updateAdjustedPreview();
            },
            () => {
                if (locationStatus) {
                    locationStatus.textContent = translations.unavailable ?? '';
                    locationStatus.classList.remove('text-slate-600');
                    locationStatus.classList.add('text-rose-600');
                }

                show(locationRetry);
            },
            {
                enableHighAccuracy: true,
                timeout: 20000,
                maximumAge: 0,
            },
        );
    };

    locationAccurate?.addEventListener('click', () => {
        if (streetSelect) {
            streetSelect.value = '0';
        }

        if (numberSelect) {
            numberSelect.value = '0';
        }

        hide(locationAdjust);
        confirmLocation(false);
    });

    locationEdit?.addEventListener('click', () => {
        resetLocationConfirmation();
        updateAdjustedPreview();
        show(locationAdjust);
    });

    locationConfirm?.addEventListener('click', () => {
        confirmLocation(true);
    });

    locationRetry?.addEventListener('click', () => {
        requestLocation();
    });

    locationManualToggle?.addEventListener('click', () => {
        enterManualLocation();
    });

    locationManualCancel?.addEventListener('click', () => {
        if (manualStreetInput) {
            manualStreetInput.value = '';
        }

        if (manualHouseNumberInput) {
            manualHouseNumberInput.value = '';
        }

        requestLocation();
    });

    const handleOffsetChange = () => {
        resetLocationConfirmation();
        updateAdjustedPreview();
    };

    streetSelect?.addEventListener('change', handleOffsetChange);
    numberSelect?.addEventListener('change', handleOffsetChange);

    form.addEventListener('submit', (event) => {
        if (locationModeInput?.value !== 'manual' && locationConfirmedInput?.value !== '1') {
            event.preventDefault();

            if (locationStatus) {
                locationStatus.textContent = translations.locationRequired ?? '';
                locationStatus.classList.remove('hidden', 'text-slate-600');
                locationStatus.classList.add('text-rose-600');
            }
        }
    });

    if (locationModeInput?.value === 'manual') {
        enterManualLocation({ focus: false });
    } else {
        requestLocation();
    }
};

initWorkTimer();
initConfirmForms();
initWorkArrivalForm();
