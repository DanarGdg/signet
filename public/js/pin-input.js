/**
 * SIGNET — 6-Digit PIN Input Utility
 */
function initPinInput(wrapperSelector, hiddenInputId) {
    const wrapper = typeof wrapperSelector === 'string' ? document.querySelector(wrapperSelector) : wrapperSelector;
    if (!wrapper) return;

    const cells = wrapper.querySelectorAll('input[type="password"], input[type="text"]');
    const hidden = document.getElementById(hiddenInputId);

    function updateValue() {
        let val = '';
        cells.forEach(c => val += c.value);
        if (hidden) hidden.value = val;
    }

    cells.forEach((cell, idx) => {
        cell.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length === 1 && idx < cells.length - 1) {
                cells[idx + 1].focus();
            }
            updateValue();
        });

        cell.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && this.value === '' && idx > 0) {
                cells[idx - 1].focus();
                cells[idx - 1].value = '';
                updateValue();
            }
        });

        cell.addEventListener('paste', function (e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '');
            for (let i = 0; i < cells.length; i++) {
                if (text[i]) cells[i].value = text[i];
            }
            updateValue();
        });
    });
}
