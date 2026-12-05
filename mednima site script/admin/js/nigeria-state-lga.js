(function () {
	'use strict';

	var stateFields = document.querySelectorAll('[data-nigeria-state]');
	if (!stateFields.length) {
		return;
	}

	function addOption(select, value, label, selected) {
		var option = document.createElement('option');
		option.value = value;
		option.textContent = label;
		option.selected = selected;
		select.appendChild(option);
	}

	function clearOptions(select) {
		while (select.firstChild) {
			select.removeChild(select.firstChild);
		}
	}

	function normalize(value) {
		return String(value || '').toLowerCase().replace(/[^a-z0-9]/g, '');
	}

	function findState(stateValue, locations) {
		var normalized = normalize(stateValue);
		if (!normalized) {
			return '';
		}

		if (normalized === 'abuja' || normalized === 'federalcapitalterritory') {
			return 'FCT';
		}

		for (var index = 0; index < locations.states.length; index += 1) {
			var state = locations.states[index];
			var normalizedState = normalize(state);
			if (normalizedState === normalized || normalize(state + ' State') === normalized) {
				return state;
			}
		}
		return '';
	}

	function fillLgas(lgaField, stateKey, currentLga, locations) {
		var lgas = stateKey ? locations.lgas[stateKey] : [];
		clearOptions(lgaField);
		addOption(lgaField, '', 'Select Local Government Area', !currentLga);

		if (Array.isArray(lgas)) {
			for (var index = 0; index < lgas.length; index += 1) {
				addOption(lgaField, lgas[index], lgas[index], lgas[index] === currentLga);
			}
		}

		if (currentLga && (!Array.isArray(lgas) || lgas.indexOf(currentLga) === -1)) {
			addOption(lgaField, currentLga, currentLga + ' (saved value)', true);
		}
	}

	function populateFields(locations) {
		Array.prototype.forEach.call(stateFields, function (stateField) {
			var form = stateField.form;
			var lgaField = form && form.querySelector('[data-nigeria-lga]');
			if (!lgaField) {
				return;
			}

			var status = form.querySelector('[data-nigeria-location-status]');
			var savedState = stateField.value;
			var savedLga = lgaField.value;
			var stateKey = findState(savedState, locations);

			clearOptions(stateField);
			addOption(stateField, '', 'Select State', !savedState);
			if (savedState && !locations.states.some(function (state) { return state === savedState; })) {
				addOption(stateField, savedState, savedState + ' (saved value)', true);
			}
			locations.states.forEach(function (state) {
				addOption(stateField, state, state, state === savedState);
			});
			stateField.value = savedState || '';

			fillLgas(lgaField, stateKey, savedLga, locations);
			if (status) {
				status.textContent = '';
			}

			stateField.addEventListener('change', function () {
				var selectedState = findState(stateField.value, locations);
				fillLgas(lgaField, selectedState, '', locations);
				if (status) {
					status.textContent = '';
				}
			});
		});
	}

	function showLoadError() {
		Array.prototype.forEach.call(stateFields, function (stateField) {
			var status = stateField.form && stateField.form.querySelector('[data-nigeria-location-status]');
			if (status) {
				status.textContent = 'Could not load the state and LGA list. Please try again.';
			}
		});
	}

	var apiUrl = stateFields[0].getAttribute('data-location-api');
	if (!apiUrl) {
		showLoadError();
		return;
	}

	var request = new XMLHttpRequest();
	request.open('GET', apiUrl, true);
	request.timeout = 10000;
	request.onreadystatechange = function () {
		if (request.readyState !== 4) {
			return;
		}
		if (request.status < 200 || request.status >= 300) {
			showLoadError();
			return;
		}

		try {
			var locations = JSON.parse(request.responseText);
			if (!locations || !Array.isArray(locations.states) || locations.states.length !== 37 || !locations.lgas) {
				showLoadError();
				return;
			}
			populateFields(locations);
		} catch (error) {
			showLoadError();
		}
	};
	request.onerror = showLoadError;
	request.ontimeout = showLoadError;
	request.send();
}());
