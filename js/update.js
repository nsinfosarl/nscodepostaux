/* Copyright (C) 2026		Nicolas Silobre					<contact@ns-info.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/* Met à jour les pays cochés, un par un, avec le résultat sur chaque ligne */
document.addEventListener('DOMContentLoaded', function () {
	'use strict';
	var zone = document.getElementById('nscp-countries');
	var button = document.getElementById('nscp-update');
	if (!zone || !button) {
		return;
	}
	var boxes = Array.prototype.slice.call(zone.querySelectorAll('.nscp-check'));
	var all = zone.querySelector('.nscp-all');
	var enable = function () {
		button.disabled = !boxes.some(function (box) { return box.checked; });
	};
	zone.addEventListener('change', function (event) {
		if (event.target === all) {
			boxes.forEach(function (box) { box.checked = all.checked; });
		}
		enable();
	});
	enable();
	button.addEventListener('click', function () {
		var list = boxes.filter(function (box) { return box.checked; });
		var failed = false;
		button.disabled = true;
		boxes.concat(all ? [all] : []).forEach(function (box) { box.disabled = true; });
		list.reduce(function (previous, box) {
			return previous.then(function () {
				var cell = document.getElementById('nscp-state-' + box.value);
				var body = new FormData();
				body.append('token', zone.dataset.token);
				body.append('country', box.value);
				cell.textContent = zone.dataset.working;
				return fetch(zone.dataset.url, {method: 'POST', body: body, credentials: 'same-origin'}).then(function (response) {
					return response.json();
				}).catch(function () {
					return {ok: false, message: zone.dataset.error};
				}).then(function (answer) {
					failed = failed || !answer.ok;
					cell.textContent = (answer.ok ? '✔ ' : '✖ ') + answer.message;
					cell.className = answer.ok ? 'nscp-ok' : 'nscp-bad';
				});
			});
		}, Promise.resolve()).then(function () {
			// Les compteurs se relisent à la fin ; une erreur reste affichée
			if (!failed) {
				window.setTimeout(function () { window.location.href = zone.dataset.back; }, 1500);
			} else {
				boxes.concat(all ? [all] : []).forEach(function (box) { box.disabled = false; });
				enable();
			}
		});
	});
});
