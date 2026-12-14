import './bootstrap';

import Alpine from 'alpinejs';
import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.min.css';

window.Alpine = Alpine;

Alpine.start();

// Jis date box pe data-datepicker ho: dd/mm/yyyy dikhega,
// server ko yyyy-mm-dd hi jayega (original input hidden rehta hai).
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[data-datepicker]').forEach((el) => {
        flatpickr(el, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            altInputClass: el.className,
            allowInput: true,
            disableMobile: true,
        });
    });
});